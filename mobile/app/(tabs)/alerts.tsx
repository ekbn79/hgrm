import { Ionicons } from '@expo/vector-icons';
import { router } from 'expo-router';
import React from 'react';
import { FlatList, Pressable, RefreshControl, Text, View } from 'react-native';
import { Empty, Screen, Title } from '../../src/components/ui';
import { api } from '../../src/lib/api';
import { kv } from '../../src/lib/db';
import { useKv, useSync } from '../../src/lib/hooks';
import { syncNow } from '../../src/lib/sync';
import { colors } from '../../src/theme';

type Note = { id: string; read: boolean; message: string; event: string; case_reference: string; created_at: string };

const eventStyle: Record<string, [keyof typeof Ionicons.glyphMap, string]> = {
  referred: ['arrow-redo', colors.accentHi], escalated: ['trending-up', colors.amber], high_priority: ['warning', colors.rose],
  resolved: ['checkmark-circle', colors.brand], reminder: ['alarm', colors.amber], duplicate: ['copy', colors.amber], new_case: ['add-circle', colors.sky],
};

export default function Alerts() {
  const [data, reload] = useKv<{ data: Note[]; unread: number }>('notifications');
  const sync = useSync();

  const open = async (n: Note) => {
    if (!n.read) {
      api('/notifications/read', { body: { ids: [n.id] } }).catch(() => undefined);
      if (data) await kv.set('notifications', { ...data, data: data.data.map((x) => (x.id === n.id ? { ...x, read: true } : x)) });
      reload();
    }
    router.push({ pathname: '/case/[ref]', params: { ref: n.case_reference } });
  };

  return (
    <Screen>
      <FlatList
        data={data?.data ?? []}
        keyExtractor={(n) => n.id}
        contentContainerStyle={{ padding: 20, paddingBottom: 120 }}
        ListHeaderComponent={<Title sub={data?.unread ? `${data.unread} unread` : 'All caught up'}>Alerts</Title>}
        refreshControl={<RefreshControl refreshing={sync.syncing} onRefresh={syncNow} tintColor={colors.brand} />}
        renderItem={({ item }) => {
          const [icon, tint] = eventStyle[item.event] ?? ['notifications', colors.sky];
          return (
            <Pressable onPress={() => open(item)} style={{ flexDirection: 'row', gap: 12, paddingVertical: 12, alignItems: 'center' }}>
              <View style={{ width: 40, height: 40, borderRadius: 14, backgroundColor: tint + '22', alignItems: 'center', justifyContent: 'center' }}>
                <Ionicons name={icon} size={20} color={tint} />
              </View>
              <View style={{ flex: 1 }}>
                <Text style={{ color: colors.text, fontWeight: item.read ? '400' : '700' }}>{item.message}</Text>
                <Text style={{ color: colors.faint, fontSize: 12, marginTop: 2 }}>{new Date(item.created_at).toLocaleString()}</Text>
              </View>
              {!item.read ? <View style={{ width: 8, height: 8, borderRadius: 9, backgroundColor: colors.brand }} /> : null}
            </Pressable>
          );
        }}
        ListEmptyComponent={<Empty icon="notifications-off-outline" text="No alerts yet." />}
      />
    </Screen>
  );
}
