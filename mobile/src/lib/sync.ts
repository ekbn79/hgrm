import NetInfo from '@react-native-community/netinfo';
import { api, tokenStore } from './api';
import { apiUrl } from './config';
import { caseStore, kv, outbox } from './db';
import { isDemo } from './demo';
import { storeFeed } from './alerts';
import type { GrmCase, Lookups } from './types';

type SyncState = { syncing: boolean; online: boolean; lastSync: string | null; pending: number; failed: number; error: string | null };
type Listener = (s: SyncState) => void;

let state: SyncState = { syncing: false, online: true, lastSync: null, pending: 0, failed: 0, error: null };
const listeners = new Set<Listener>();
const emit = (patch: Partial<SyncState>) => {
  state = { ...state, ...patch };
  listeners.forEach((l) => l(state));
};

export const syncState = () => state;
export const subscribeSync = (l: Listener) => {
  listeners.add(l);
  l(state);
  return () => listeners.delete(l);
};

export async function refreshCounts() {
  const items = await outbox.list();
  emit({ pending: items.filter((i) => i.status === 'pending').length, failed: items.filter((i) => i.status !== 'pending').length });
}

/**
 * Two-phase sync (FRQ029, FRQ036): push queued operations (each idempotent by client_uuid), then pull
 * everything changed since the last sync. Rejected operations stay in the outbox for manual resolution.
 */
export async function syncNow(): Promise<void> {
  if (state.syncing) return;
  const net = await NetInfo.fetch();
  emit({ online: !!net.isConnected });
  if (!net.isConnected) return;
  emit({ syncing: true, error: null });
  try {
    const pending = await outbox.list('pending');
    for (let i = 0; i < pending.length; i += 50) {
      const batch = pending.slice(i, i + 50);
      const res = await api<{ results: { client_uuid: string; status: string; reference?: string; errors?: Record<string, string[]>; message?: string }[] }>(
        '/sync/push',
        { body: { operations: batch.map((b) => ({ op: b.op, client_uuid: b.client_uuid, data: { ...b.data, _attachments: undefined } })) }, timeoutMs: 60000 },
      );
      for (const r of res.results) {
        if (r.status === 'ok') {
          const item = batch.find((b) => b.client_uuid === r.client_uuid);
          const files = (item?.data._attachments as string[] | undefined) ?? [];
          if (r.reference && files.length) await uploadAttachments(r.reference, files);
          await outbox.remove(r.client_uuid);
          await caseStore.remove(`LOCAL-${r.client_uuid.slice(0, 8).toUpperCase()}`);
        } else {
          const msg = r.errors ? Object.values(r.errors).flat().join(' ') : r.message ?? 'Rejected by server';
          await outbox.mark(r.client_uuid, r.status === 'rejected' ? 'rejected' : 'error', msg);
        }
      }
    }

    const since = await kv.get<string>('lastPull');
    let hasMore = true;
    let cursor = since;
    while (hasMore) {
      const res = await api<{ cases: GrmCase[]; server_time: string; has_more: boolean }>(`/sync/pull${cursor ? `?since=${encodeURIComponent(cursor)}` : ''}`, { timeoutMs: 60000 });
      await caseStore.upsertMany(res.cases);
      cursor = res.cases.length ? res.cases[res.cases.length - 1].updated_at : res.server_time;
      hasMore = res.has_more;
      if (!hasMore) await kv.set('lastPull', res.server_time);
    }

    const lookups = await api<Lookups>('/lookups');
    await kv.set('lookups', lookups);
    try {
      await kv.set('dashboard', await api('/dashboard'));
    } catch {
      /* role without dashboard permission */
    }
    try {
      await storeFeed(await api('/notifications'));
    } catch {
      /* ignore */
    }
    const now = new Date().toISOString();
    await kv.set('lastSync', now);
    emit({ lastSync: now });
  } catch (e: any) {
    emit({ error: e?.message ?? 'Sync failed' });
  } finally {
    emit({ syncing: false });
    await refreshCounts();
  }
}

/** Photos captured offline are uploaded once their case exists on the server (FRQ040). */
async function uploadAttachments(reference: string, uris: string[]) {
  if (isDemo()) return;
  const token = await tokenStore.get();
  for (const uri of uris) {
    const form = new FormData();
    form.append('file', { uri, name: uri.split('/').pop() ?? 'photo.jpg', type: 'image/jpeg' } as any);
    try {
      await fetch(`${apiUrl()}/api/v1/cases/${reference}/attachments`, { method: 'POST', headers: { Accept: 'application/json', Authorization: `Bearer ${token}` }, body: form });
    } catch {
      /* the case is saved; a failed photo upload should not block sync */
    }
  }
}

let started = false;
/** Auto-sync when connectivity returns and every 5 minutes while the app is open. */
export function startAutoSync() {
  if (started) return;
  started = true;
  kv.get<string>('lastSync').then((v) => emit({ lastSync: v }));
  refreshCounts();
  NetInfo.addEventListener((s) => {
    const online = !!s.isConnected;
    const cameBack = online && !state.online;
    emit({ online });
    if (cameBack) syncNow();
  });
  setInterval(() => syncNow(), 5 * 60 * 1000);
}
