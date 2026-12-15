import { Ionicons } from '@expo/vector-icons';
import { LinearGradient } from 'expo-linear-gradient';
import { router } from 'expo-router';
import React, { useMemo } from 'react';
import { Pressable, RefreshControl, ScrollView, Text, useWindowDimensions, View } from 'react-native';
import { BellButton } from '../../src/components/BellButton';
import { CaseRow } from '../../src/components/CaseRow';
import { Sparkline } from '../../src/components/Sparkline';
import { Card, Screen, s } from '../../src/components/ui';
import { useAuth } from '../../src/lib/auth';
import { alertStyle } from '../../src/components/alertStyle';
import { ACTION_EVENTS } from '../../src/lib/alerts';
import { useAlerts, useCases, useKv, useSync } from '../../src/lib/hooks';
import { syncNow } from '../../src/lib/sync';
import type { Dashboard } from '../../src/lib/types';
import { colors, gradients } from '../../src/theme';

const OPEN = ['registered', 'classified', 'referred', 'under_investigation', 'resolved'];

function QuickAction({ icon, label, onPress, tint }: { icon: keyof typeof Ionicons.glyphMap; label: string; onPress: () => void; tint: string }) {
  return (
    <Pressable onPress={onPress} style={({ pressed }) => ({ alignItems: 'center', gap: 8, flex: 1, opacity: pressed ? 0.7 : 1 })}>
      <View style={{ width: 54, height: 54, borderRadius: 18, backgroundColor: tint + '22', borderWidth: 1, borderColor: tint + '44', alignItems: 'center', justifyContent: 'center' }}>
        <Ionicons name={icon} size={22} color={tint} />
      </View>
      <Text style={{ color: colors.muted, fontSize: 12, fontWeight: '600' }}>{label}</Text>
    </Pressable>
  );
}

export default function Home() {
  const { user, can, offline } = useAuth();
  const [cases] = useCases();
  const [dash] = useKv<Dashboard>('dashboard');
  const sync = useSync();
  const { alerts } = useAlerts();
  const attention = alerts.filter((a) => !a.read && ACTION_EVENTS.includes(a.event)).slice(0, 2);
  const { width } = useWindowDimensions();

  // Figures come from the server dashboard when available, else from the locally cached cases (FRQ038)
  const local = useMemo(() => {
    const open = cases.filter((c) => OPEN.includes(c.status) && !c.pending);
    return {
      open: open.length,
      overdue: open.filter((c) => c.is_overdue).length,
      investigating: cases.filter((c) => ['referred', 'under_investigation'].includes(c.status)).length,
      resolved: cases.filter((c) => ['resolved', 'feedback_given', 'closed'].includes(c.status)).length,
    };
  }, [cases]);
  const k = dash?.kpis;
  const open = k?.open ?? local.open;
  const trend = dash?.monthly?.map((m) => m.received) ?? [];
  const mine = cases.slice(0, 6);
  const hour = new Date().getHours();

  return (
    <Screen>
      <ScrollView contentContainerStyle={{ padding: 20, paddingBottom: 120 }} refreshControl={<RefreshControl refreshing={sync.syncing} onRefresh={syncNow} tintColor={colors.brand} />}>
        <View style={{ flexDirection: 'row', alignItems: 'center', marginBottom: 20 }}>
          <View style={{ flex: 1 }}>
            <Text style={s.muted}>{hour < 12 ? 'Good morning' : hour < 17 ? 'Good afternoon' : 'Good evening'}</Text>
            <Text style={{ color: colors.text, fontSize: 22, fontWeight: '800' }}>{user?.name?.split(' ')[0]}</Text>
          </View>
          <View style={{ flexDirection: 'row', alignItems: 'center', gap: 10 }}>
            <View style={{ flexDirection: 'row', alignItems: 'center', gap: 6, paddingHorizontal: 12, paddingVertical: 6, borderRadius: 99, backgroundColor: (sync.online && !offline ? colors.brand : colors.amber) + '22' }}>
              <View style={{ width: 7, height: 7, borderRadius: 9, backgroundColor: sync.online && !offline ? colors.brand : colors.amber }} />
              <Text style={{ color: sync.online && !offline ? colors.brandHi : colors.amber, fontSize: 12, fontWeight: '700' }}>{sync.syncing ? 'Syncing…' : sync.online && !offline ? 'Online' : 'Offline'}</Text>
            </View>
            <BellButton />
          </View>
        </View>

        <LinearGradient colors={gradients.hero} start={{ x: 0, y: 0 }} end={{ x: 1, y: 1 }} style={{ borderRadius: 28, padding: 22, borderWidth: 1, borderColor: 'rgba(255,255,255,0.08)', overflow: 'hidden' }}>
          <View style={{ position: 'absolute', right: -40, top: -40, width: 160, height: 160, borderRadius: 99, backgroundColor: 'rgba(111,92,246,0.35)' }} />
          <View style={{ position: 'absolute', left: -30, bottom: -60, width: 160, height: 160, borderRadius: 99, backgroundColor: 'rgba(20,184,138,0.25)' }} />
          <Text style={{ color: colors.muted, fontSize: 12, fontWeight: '700', letterSpacing: 1.2 }}>OPEN CASES · {user?.district?.name ?? user?.programme?.code ?? 'NATIONAL'}</Text>
          <Text style={{ color: '#fff', fontSize: 52, fontWeight: '900', letterSpacing: -1.5, marginTop: 4 }}>{open.toLocaleString()}</Text>
          <View style={{ flexDirection: 'row', gap: 8, marginTop: 4 }}>
            <Text style={{ color: colors.brandHi, fontWeight: '700' }}>▲ {k?.resolution_rate ?? 0}% resolved</Text>
            <Text style={{ color: colors.muted }}>· avg {k?.avg_resolution_days ?? '–'} days</Text>
          </View>
          <View style={{ marginTop: 14 }}>
            <Sparkline data={trend} width={width - 84} height={60} />
          </View>
          <Text style={{ color: colors.faint, fontSize: 11, marginTop: 6 }}>Cases received, last 12 months</Text>
        </LinearGradient>

        <View style={{ flexDirection: 'row', marginVertical: 22 }}>
          {can('cases.create') ? <QuickAction icon="add-circle" label="New case" tint={colors.brandHi} onPress={() => router.push('/new-case')} /> : null}
          <QuickAction icon="time" label="Overdue" tint={colors.rose} onPress={() => router.push({ pathname: '/cases', params: { filter: 'overdue' } })} />
          <QuickAction icon="search" label="Investigate" tint={colors.amber} onPress={() => router.push({ pathname: '/cases', params: { filter: 'investigating' } })} />
          <QuickAction icon="sync" label={sync.pending ? `Sync (${sync.pending})` : 'Sync'} tint={colors.accentHi} onPress={syncNow} />
        </View>

        {attention.length ? (
          <View style={{ marginBottom: 22 }}>
            <Text style={[s.h2, { marginBottom: 10 }]}>Needs your attention</Text>
            {attention.map((a) => {
              const [icon, tint] = alertStyle(a.event);
              return (
                <Pressable key={a.id} onPress={() => router.push({ pathname: '/case/[ref]', params: { ref: a.case_reference } })} style={{ flexDirection: 'row', alignItems: 'center', gap: 12, padding: 14, marginBottom: 8, borderRadius: 20, backgroundColor: tint + '14', borderWidth: 1, borderColor: tint + '40' }}>
                  <Ionicons name={icon} size={20} color={tint} />
                  <Text style={{ flex: 1, color: colors.text, fontWeight: '600' }} numberOfLines={2}>{a.message}</Text>
                  <Ionicons name="chevron-forward" size={16} color={colors.faint} />
                </Pressable>
              );
            })}
          </View>
        ) : null}

        <View style={{ flexDirection: 'row', gap: 12, marginBottom: 22 }}>
          {[
            ['Overdue', k?.overdue ?? local.overdue, colors.rose],
            ['Investigating', k?.under_investigation ?? local.investigating, colors.amber],
            ['To feed back', k?.awaiting_feedback ?? 0, colors.sky],
          ].map(([label, value, tint]) => (
            <Card key={label as string} style={{ flex: 1, padding: 14 }}>
              <Text style={{ color: tint as string, fontSize: 22, fontWeight: '800' }}>{value as number}</Text>
              <Text style={{ color: colors.muted, fontSize: 12, marginTop: 2 }}>{label as string}</Text>
            </Card>
          ))}
        </View>

        <View style={{ flexDirection: 'row', alignItems: 'center', marginBottom: 6 }}>
          <Text style={[s.h2, { flex: 1 }]}>Recent activity</Text>
          <Pressable onPress={() => router.push('/cases')}><Text style={{ color: colors.brandHi, fontWeight: '700' }}>See all</Text></Pressable>
        </View>
        <Card style={{ paddingVertical: 4 }}>
          {mine.length ? mine.map((c) => <CaseRow key={c.reference} c={c} />) : <Text style={[s.muted, { padding: 16 }]}>No cases on this phone yet. Pull down to sync.</Text>}
        </Card>
        {sync.error ? <Text style={{ color: colors.amber, marginTop: 12, fontSize: 12 }}>Last sync problem: {sync.error}</Text> : null}
      </ScrollView>
    </Screen>
  );
}
