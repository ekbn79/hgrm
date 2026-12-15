import * as Notifications from 'expo-notifications';
import { Platform } from 'react-native';
import { api } from './api';
import { kv } from './db';

export type Alert = { id: string; read: boolean; message: string; event: string; case_reference: string; created_at: string };
export type AlertFeed = { data: Alert[]; unread: number };

type Listener = (alerts: Alert[]) => void;
const listeners = new Set<Listener>();

/** In-app banner subscription: called with alerts that arrived in the latest sync. */
export const onNewAlerts = (l: Listener) => {
  listeners.add(l);
  return () => {
    listeners.delete(l);
  };
};

/** Stores the latest feed and announces unread alerts that were not there before (banner + phone notification). */
export async function storeFeed(next: AlertFeed) {
  const prev = await kv.get<AlertFeed>('notifications');
  await kv.set('notifications', next);
  if (!prev) return; // first sync on this phone: don't replay the whole history
  const known = new Set(prev.data.map((a) => a.id));
  const fresh = next.data.filter((a) => !a.read && !known.has(a.id));
  if (!fresh.length) return;
  listeners.forEach((l) => l(fresh));
  if (Platform.OS !== 'web') {
    for (const a of fresh.slice(0, 3)) {
      Notifications.scheduleNotificationAsync({
        content: { title: TITLES[a.event] ?? 'HGRM alert', body: a.message, data: { ref: a.case_reference } },
        trigger: null,
      }).catch(() => undefined);
    }
  }
}

export async function markRead(ids?: string[]) {
  const feed = await kv.get<AlertFeed>('notifications');
  if (feed) {
    const data = feed.data.map((a) => (!ids || ids.includes(a.id) ? { ...a, read: true } : a));
    await kv.set('notifications', { data, unread: data.filter((a) => !a.read).length });
  }
  api('/notifications/read', { body: ids ? { ids } : {} }).catch(() => undefined);
}

export const TITLES: Record<string, string> = {
  referred: 'Case referred to you', escalated: 'Case escalated', high_priority: 'High-priority case', resolved: 'Case resolved',
  reminder: 'Due soon', overdue: 'Overdue case', duplicate: 'Possible repeat case', new_case: 'New case', feedback_given: 'Feedback given', reopened: 'Case re-opened', complainant_message: 'Message from complainant',
};

/** Alerts that ask the officer to act, as opposed to updates for information. */
export const ACTION_EVENTS = ['referred', 'high_priority', 'reminder', 'overdue', 'escalated', 'reopened', 'complainant_message'];
