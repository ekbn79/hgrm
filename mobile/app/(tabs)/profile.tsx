import { Ionicons } from '@expo/vector-icons';
import { LinearGradient } from 'expo-linear-gradient';
import React, { useMemo } from 'react';
import { Alert, ScrollView, Text, View } from 'react-native';
import { Button, Card, Screen, Title, s } from '../../src/components/ui';
import { useAuth } from '../../src/lib/auth';
import { outbox } from '../../src/lib/db';
import { useCases, useLocal, useSync } from '../../src/lib/hooks';
import { refreshCounts, syncNow } from '../../src/lib/sync';
import type { OutboxItem } from '../../src/lib/types';
import { colors, gradients } from '../../src/theme';

export default function Profile() {
  const { user, signOut, offline } = useAuth();
  const sync = useSync();
  const [cases] = useCases();
  const [problems, reload] = useLocal<OutboxItem[]>(async () => (await outbox.list()).filter((i) => i.status !== 'pending'), []);

  // Monthly progress report for the app user (FRQ044)
  const month = useMemo(() => {
    const start = new Date();
    start.setDate(1);
    start.setHours(0, 0, 0, 0);
    const mine = cases.filter((c) => c.presented_by?.id === user?.id && new Date(c.created_at) >= start);
    const closed = mine.filter((c) => ['feedback_given', 'closed'].includes(c.status)).length;
    return { total: mine.length, closed, open: mine.length - closed };
  }, [cases, user]);

  const retry = async (item: OutboxItem) => {
    await outbox.update(item.client_uuid, item.data);
    await refreshCounts();
    reload();
    syncNow();
  };
  const discard = (item: OutboxItem) =>
    Alert.alert('Discard this record?', 'It was rejected by the server and will be deleted from this phone.', [
      { text: 'Cancel', style: 'cancel' },
      { text: 'Discard', style: 'destructive', onPress: async () => { await outbox.remove(item.client_uuid); await refreshCounts(); reload(); } },
    ]);

  const logout = async () => {
    const res = await signOut();
    if (res && 'blocked' in res) {
      Alert.alert('Unsynced records', `${res.blocked} record(s) have not reached the server. Sync first, or sign out and lose them.`, [
        { text: 'Sync now', onPress: () => syncNow() },
        { text: 'Sign out anyway', style: 'destructive', onPress: () => signOut(true) },
        { text: 'Cancel', style: 'cancel' },
      ]);
    }
  };

  return (
    <Screen>
      <ScrollView contentContainerStyle={{ padding: 20, paddingBottom: 120 }}>
        <Title>Profile</Title>
        <LinearGradient colors={gradients.brand} start={{ x: 0, y: 0 }} end={{ x: 1, y: 1 }} style={{ borderRadius: 24, padding: 20, marginBottom: 16 }}>
          <View style={{ flexDirection: 'row', alignItems: 'center', gap: 14 }}>
            <View style={{ width: 54, height: 54, borderRadius: 18, backgroundColor: 'rgba(255,255,255,0.2)', alignItems: 'center', justifyContent: 'center' }}>
              <Text style={{ color: '#fff', fontSize: 22, fontWeight: '900' }}>{user?.name?.[0]}</Text>
            </View>
            <View style={{ flex: 1 }}>
              <Text style={{ color: '#fff', fontSize: 18, fontWeight: '800' }}>{user?.name}</Text>
              <Text style={{ color: 'rgba(255,255,255,0.8)' }}>{user?.role?.name}</Text>
              <Text style={{ color: 'rgba(255,255,255,0.8)', fontSize: 12 }}>{user?.district?.name ?? user?.programme?.name ?? 'National'}</Text>
            </View>
          </View>
        </LinearGradient>

        <Card style={{ marginBottom: 16 }}>
          <Text style={[s.h2, { marginBottom: 12 }]}>This month</Text>
          <View style={{ flexDirection: 'row' }}>
            {[['Uploaded', month.total, colors.text], ['Still open', month.open, colors.amber], ['Closed', month.closed, colors.brandHi]].map(([l, v, c]) => (
              <View key={l as string} style={{ flex: 1 }}>
                <Text style={{ color: c as string, fontSize: 24, fontWeight: '800' }}>{v as number}</Text>
                <Text style={s.muted}>{l as string}</Text>
              </View>
            ))}
          </View>
        </Card>

        <Card style={{ marginBottom: 16 }}>
          <View style={{ flexDirection: 'row', alignItems: 'center', marginBottom: 8 }}>
            <Ionicons name={sync.online && !offline ? 'cloud-done' : 'cloud-offline'} size={20} color={sync.online && !offline ? colors.brand : colors.amber} />
            <Text style={[s.h2, { marginLeft: 8, flex: 1 }]}>Sync</Text>
            <Text style={s.muted}>{sync.lastSync ? new Date(sync.lastSync).toLocaleString() : 'Never'}</Text>
          </View>
          <Text style={s.muted}>{sync.pending} waiting to upload · {sync.failed} need attention</Text>
          {offline ? <Text style={{ color: colors.amber, marginTop: 6, fontSize: 12 }}>Signed in offline. Sign out and in again when connected to refresh your session.</Text> : null}
          <Button title="Sync now" icon="sync" onPress={syncNow} loading={sync.syncing} style={{ marginTop: 12 }} variant="ghost" />
        </Card>

        {problems.length ? (
          <Card style={{ marginBottom: 16, borderColor: colors.rose + '55' }}>
            <Text style={[s.h2, { marginBottom: 8 }]}>Needs attention</Text>
            {problems.map((p) => (
              <View key={p.client_uuid} style={{ paddingVertical: 10, borderTopWidth: 1, borderTopColor: colors.border }}>
                <Text style={{ color: colors.text, fontWeight: '600' }}>{p.op === 'create_case' ? 'New case' : 'Case action'} · {new Date(p.created_at).toLocaleDateString()}</Text>
                <Text style={{ color: colors.muted, fontSize: 13 }} numberOfLines={2}>{String(p.data.description ?? '')}</Text>
                <Text style={{ color: colors.rose, fontSize: 12, marginTop: 4 }}>{p.error}</Text>
                <View style={{ flexDirection: 'row', gap: 8, marginTop: 8 }}>
                  <Button title="Retry" variant="ghost" onPress={() => retry(p)} style={{ flex: 1 }} />
                  <Button title="Discard" variant="danger" onPress={() => discard(p)} style={{ flex: 1 }} />
                </View>
              </View>
            ))}
          </Card>
        ) : null}

        <Button title="Sign out" icon="log-out" variant="ghost" onPress={logout} />
        <Text style={{ color: colors.faint, fontSize: 11, textAlign: 'center', marginTop: 16 }}>Data on this phone is encrypted. HGRM Field v2.0</Text>
      </ScrollView>
    </Screen>
  );
}
