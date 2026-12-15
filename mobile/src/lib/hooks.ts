import { useFocusEffect } from 'expo-router';
import { useCallback, useEffect, useState } from 'react';
import { caseStore, kv } from './db';
import { subscribeSync, syncState } from './sync';
import type { AlertFeed } from './alerts';
import type { GrmCase } from './types';

export function useSync() {
  const [s, setS] = useState(syncState());
  useEffect(() => {
    const unsub = subscribeSync(setS);
    return () => {
      unsub();
    };
  }, []);
  return s;
}

/** Re-reads local data whenever the screen is focused or a sync finishes. */
export function useLocal<T>(loader: () => Promise<T>, initial: T) {
  const [data, setData] = useState<T>(initial);
  const sync = useSync();
  const load = useCallback(() => {
    loader().then(setData).catch(() => undefined);
    // eslint-disable-next-line react-hooks/exhaustive-deps
  }, []);
  useFocusEffect(load);
  useEffect(load, [sync.lastSync, sync.pending, load]);
  return [data, load] as const;
}

export const useCases = () => useLocal<GrmCase[]>(() => caseStore.all(), []);
export const useKv = <T,>(key: string) => useLocal<T | null>(() => kv.get<T>(key), null);

export function useAlerts() {
  const [feed, reload] = useKv<AlertFeed>('notifications');
  const data = feed?.data ?? [];
  return { alerts: data, unread: data.filter((a) => !a.read).length, reload };
}
