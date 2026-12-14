import type { GrmCase, OutboxItem } from './types';

/**
 * Web/PWA build of the local store (preview and desktop browsers). Native builds use the SQLCipher-encrypted
 * database in db.ts; the browser build keeps the same API on top of localStorage.
 */
const read = <T,>(key: string, fallback: T): T => {
  try {
    const raw = globalThis.localStorage?.getItem(`hgrm.${key}`);
    return raw ? (JSON.parse(raw) as T) : fallback;
  } catch {
    return fallback;
  }
};
const write = (key: string, value: unknown) => globalThis.localStorage?.setItem(`hgrm.${key}`, JSON.stringify(value));
const uuid = () => (globalThis.crypto?.randomUUID ? globalThis.crypto.randomUUID() : `${Date.now()}-${Math.random().toString(16).slice(2)}`);

export const kv = {
  async get<T>(key: string): Promise<T | null> {
    return read<Record<string, unknown>>('kv', {})[key] as T ?? null;
  },
  async set(key: string, value: unknown) {
    write('kv', { ...read<Record<string, unknown>>('kv', {}), [key]: value });
  },
};

export const caseStore = {
  async upsertMany(cases: GrmCase[]) {
    const all = read<Record<string, GrmCase>>('cases', {});
    cases.forEach((c) => (all[c.reference] = c));
    write('cases', all);
  },
  async all(): Promise<GrmCase[]> {
    return Object.values(read<Record<string, GrmCase>>('cases', {})).sort((a, b) => b.updated_at.localeCompare(a.updated_at));
  },
  async get(reference: string): Promise<GrmCase | null> {
    return read<Record<string, GrmCase>>('cases', {})[reference] ?? null;
  },
  async remove(reference: string) {
    const all = read<Record<string, GrmCase>>('cases', {});
    delete all[reference];
    write('cases', all);
  },
};

export const outbox = {
  async add(op: OutboxItem['op'], data: Record<string, unknown>): Promise<string> {
    const id = uuid();
    write('outbox', [...read<OutboxItem[]>('outbox', []), { client_uuid: id, op, data, status: 'pending', error: null, created_at: new Date().toISOString() }]);
    return id;
  },
  async list(status?: OutboxItem['status']): Promise<OutboxItem[]> {
    return read<OutboxItem[]>('outbox', []).filter((i) => !status || i.status === status);
  },
  async mark(id: string, status: OutboxItem['status'], error: string | null) {
    write('outbox', read<OutboxItem[]>('outbox', []).map((i) => (i.client_uuid === id ? { ...i, status, error } : i)));
  },
  async update(id: string, data: Record<string, unknown>) {
    write('outbox', read<OutboxItem[]>('outbox', []).map((i) => (i.client_uuid === id ? { ...i, data, status: 'pending' as const, error: null } : i)));
  },
  async remove(id: string) {
    write('outbox', read<OutboxItem[]>('outbox', []).filter((i) => i.client_uuid !== id));
  },
};

export async function wipeLocalData() {
  ['kv', 'cases', 'outbox'].forEach((k) => globalThis.localStorage?.removeItem(`hgrm.${k}`));
}
