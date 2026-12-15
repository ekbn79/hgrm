import { Ionicons } from '@expo/vector-icons';
import { router } from 'expo-router';
import React, { useMemo, useState } from 'react';
import { Pressable, RefreshControl, SectionList, Text, View } from 'react-native';
import { alertStyle } from '../../src/components/alertStyle';
import { Chip, Empty, Screen } from '../../src/components/ui';
import { ACTION_EVENTS, type Alert, TITLES, markRead } from '../../src/lib/alerts';
import { useAlerts, useSync } from '../../src/lib/hooks';
import { syncNow } from '../../src/lib/sync';
import { colors } from '../../src/theme';

const FILTERS = [['all', 'All'], ['unread', 'Unread'], ['action', 'Action needed'], ['updates', 'Updates']] as const;

function ago(iso: string) {
  const m = Math.max(0, Math.round((Date.now() - new Date(iso).getTime()) / 60000));
  if (m < 1) return 'now';
  if (m < 60) return `${m}m ago`;
  if (m < 60 * 24) return `${Math.round(m / 60)}h ago`;
  return new Date(iso).toLocaleDateString(undefined, { day: 'numeric', month: 'short' });
}

export default function Alerts() {
  const { alerts, unread, reload } = useAlerts();
  const sync = useSync();
  const [filter, setFilter] = useState<(typeof FILTERS)[number][0]>('all');

  const sections = useMemo(() => {
    const list = alerts.filter((a) =>
      filter === 'unread' ? !a.read : filter === 'action' ? ACTION_EVENTS.includes(a.event) : filter === 'updates' ? !ACTION_EVENTS.includes(a.event) : true,
    );
    const today = new Date().toDateString();
    const groups: { title: string; data: Alert[] }[] = [
      { title: 'Today', data: list.filter((a) => new Date(a.created_at).toDateString() === today) },
      { title: 'Earlier', data: list.filter((a) => new Date(a.created_at).toDateString() !== today) },
    ];
    return groups.filter((g) => g.data.length);
  }, [alerts, filter]);

  const open = async (a: Alert) => {
    if (!a.read) {
      await markRead([a.id]);
      reload();
    }
    router.push({ pathname: '/case/[ref]', params: { ref: a.case_reference } });
  };

  return (
    <Screen>
      <SectionList
        sections={sections}
        keyExtractor={(a) => a.id}
        stickySectionHeadersEnabled={false}
        contentContainerStyle={{ padding: 20, paddingBottom: 120 }}
        refreshControl={<RefreshControl refreshing={sync.syncing} onRefresh={syncNow} tintColor={colors.brand} />}
        ListHeaderComponent={
          <View style={{ marginBottom: 8 }}>
            <View style={{ flexDirection: 'row', alignItems: 'flex-end', marginBottom: 16 }}>
              <View style={{ flex: 1 }}>
                <Text style={{ color: colors.text, fontSize: 28, fontWeight: '800' }}>Alerts</Text>
                <Text style={{ color: unread ? colors.brandHi : colors.muted, marginTop: 2, fontWeight: '600' }}>{unread ? `${unread} unread` : 'All caught up'}</Text>
              </View>
              {unread ? (
                <Pressable onPress={async () => { await markRead(); reload(); }} style={{ flexDirection: 'row', alignItems: 'center', gap: 6, paddingHorizontal: 12, paddingVertical: 8, borderRadius: 12, backgroundColor: colors.card, borderWidth: 1, borderColor: colors.border }}>
                  <Ionicons name="checkmark-done" size={16} color={colors.brandHi} />
                  <Text style={{ color: colors.brandHi, fontWeight: '700', fontSize: 13 }}>Mark all read</Text>
                </Pressable>
              ) : null}
            </View>
            <View style={{ flexDirection: 'row', flexWrap: 'wrap', gap: 8 }}>
              {FILTERS.map(([k, l]) => <Chip key={k} label={k === 'unread' && unread ? `${l} · ${unread}` : l} active={filter === k} onPress={() => setFilter(k)} />)}
            </View>
          </View>
        }
        renderSectionHeader={({ section }) => <Text style={{ color: colors.faint, fontSize: 12, fontWeight: '800', letterSpacing: 1, marginTop: 18, marginBottom: 8 }}>{section.title.toUpperCase()}</Text>}
        renderItem={({ item }) => {
          const [icon, tint] = alertStyle(item.event);
          return (
            <Pressable onPress={() => open(item)} style={({ pressed }) => ({ flexDirection: 'row', gap: 12, padding: 14, marginBottom: 10, borderRadius: 20, alignItems: 'center', backgroundColor: item.read ? colors.bg2 : colors.card, borderWidth: 1, borderColor: item.read ? colors.border : tint + '44', opacity: pressed ? 0.8 : 1 })}>
              <View style={{ width: 44, height: 44, borderRadius: 15, backgroundColor: tint + '22', alignItems: 'center', justifyContent: 'center' }}>
                <Ionicons name={icon} size={21} color={tint} />
              </View>
              <View style={{ flex: 1 }}>
                <View style={{ flexDirection: 'row', alignItems: 'center' }}>
                  <Text style={{ flex: 1, color: item.read ? colors.muted : tint, fontSize: 12, fontWeight: '800' }}>{TITLES[item.event] ?? 'Alert'}</Text>
                  <Text style={{ color: colors.faint, fontSize: 11 }}>{ago(item.created_at)}</Text>
                </View>
                <Text style={{ color: item.read ? colors.muted : colors.text, fontWeight: item.read ? '400' : '600', marginTop: 3 }}>{item.message}</Text>
                <Text style={{ color: colors.faint, fontSize: 12, marginTop: 4 }}>{item.case_reference}</Text>
              </View>
              {!item.read ? <View style={{ width: 9, height: 9, borderRadius: 9, backgroundColor: tint }} /> : null}
            </Pressable>
          );
        }}
        ListEmptyComponent={<Empty icon="notifications-off-outline" text={filter === 'all' ? 'No alerts yet. Pull down to sync.' : 'Nothing here.'} />}
      />
    </Screen>
  );
}
