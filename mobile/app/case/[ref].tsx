import { Ionicons } from '@expo/vector-icons';
import { router, useLocalSearchParams } from 'expo-router';
import React, { useCallback, useEffect, useState } from 'react';
import { Alert, Pressable, ScrollView, Text, View } from 'react-native';
import { Button, Card, Chip, Field, GlassCard, Screen, StatusPill, s } from '../../src/components/ui';
import { api } from '../../src/lib/api';
import { useAuth } from '../../src/lib/auth';
import { caseStore, outbox } from '../../src/lib/db';
import { useKv, useSync } from '../../src/lib/hooks';
import { refreshCounts, syncNow } from '../../src/lib/sync';
import type { GrmCase, Lookups } from '../../src/lib/types';
import { colors, priorityColor } from '../../src/theme';

export default function CaseDetail() {
  const { ref } = useLocalSearchParams<{ ref: string }>();
  const { can } = useAuth();
  const sync = useSync();
  const [lookups] = useKv<Lookups>('lookups');
  const [c, setC] = useState<GrmCase | null>(null);
  const [actionType, setActionType] = useState('visit');
  const [note, setNote] = useState('');
  const [outcome, setOutcome] = useState('');
  const [busy, setBusy] = useState(false);

  const load = useCallback(async () => {
    setC(await caseStore.get(ref));
    if (sync.online) {
      try {
        const res = await api<{ data: GrmCase }>(`/cases/${ref}`);
        await caseStore.upsertMany([res.data]);
        setC(res.data);
      } catch {
        /* keep cached copy */
      }
    }
  }, [ref, sync.online]);
  useEffect(() => {
    load();
  }, [load]);

  if (!c) return <Screen><Text style={[s.muted, { padding: 20 }]}>Loading…</Text></Screen>;

  // Actions work offline: queued and synced later (FRQ031, FRQ035)
  const recordAction = async () => {
    if (note.trim().length < 3) return;
    await outbox.add('add_action', { reference: c.reference, type: actionType, description: note.trim(), action_date: new Date().toISOString().slice(0, 10) });
    const optimistic = { ...c, actions: [{ id: -Date.now(), type: actionType, description: note.trim(), action_date: new Date().toISOString().slice(0, 10), user: 'You (not yet synced)', created_at: new Date().toISOString() }, ...(c.actions ?? [])] };
    await caseStore.upsertMany([optimistic]);
    setC(optimistic);
    setNote('');
    await refreshCounts();
    syncNow();
  };

  // Status changes need the server (they notify other people), so they are online-only
  const transition = async (action: string, body: Record<string, unknown> = {}) => {
    if (!sync.online) return Alert.alert('You are offline', 'Status changes are sent when you are connected. Record your actions now; they will sync.');
    setBusy(true);
    try {
      const res = await api<{ data: GrmCase }>(`/cases/${c.reference}/${action}`, { body });
      await caseStore.upsertMany([res.data]);
      setC(res.data);
      setOutcome('');
    } catch (e: any) {
      Alert.alert('Could not update', e?.message ?? 'Try again');
    } finally {
      setBusy(false);
    }
  };

  const meta: [string, string | null | undefined][] = [
    ['Programme', c.programme?.name], ['District', c.district?.name], ['Village', c.village], ['ML / form no.', c.beneficiary_ref],
    ['Channel', c.channel.replace(/_/g, ' ')], ['Level', c.assigned_level.replace(/_/g, ' ')], ['Due', c.due_at ? new Date(c.due_at).toLocaleDateString() : null],
    ['Complainant', c.complainant?.name], ['Phone', c.complainant?.phone],
  ];

  return (
    <Screen>
      <View style={{ flexDirection: 'row', alignItems: 'center', paddingHorizontal: 20, paddingVertical: 10 }}>
        <Pressable onPress={() => router.back()} hitSlop={12}><Ionicons name="chevron-back" size={26} color={colors.text} /></Pressable>
        <Text style={[s.h2, { flex: 1, textAlign: 'center' }]}>{c.reference}</Text>
        <View style={{ width: 26 }} />
      </View>
      <ScrollView contentContainerStyle={{ padding: 20, paddingTop: 4, paddingBottom: 60 }}>
        <GlassCard style={{ marginBottom: 16 }}>
          <View style={{ flexDirection: 'row', gap: 8, marginBottom: 12, flexWrap: 'wrap' }}>
            <StatusPill status={c.status} label={c.status_label} />
            <View style={[{ paddingHorizontal: 10, paddingVertical: 4, borderRadius: 99, backgroundColor: (priorityColor[c.priority] ?? colors.muted) + '22' }]}>
              <Text style={{ color: priorityColor[c.priority], fontSize: 12, fontWeight: '700', textTransform: 'capitalize' }}>{c.priority}</Text>
            </View>
            {c.is_overdue ? <StatusPill status="x" label="Overdue" /> : null}
            {c.is_possible_duplicate ? <StatusPill status="under_investigation" label="Repeat caller" /> : null}
          </View>
          <Text style={{ color: colors.text, fontSize: 18, fontWeight: '800', marginBottom: 6 }}>{c.case_type?.name ?? 'Unclassified'}</Text>
          <Text style={{ color: colors.text, lineHeight: 21 }}>{c.description}</Text>
          {c.resolution_summary ? (
            <View style={{ marginTop: 12, padding: 12, borderRadius: 14, backgroundColor: colors.brand + '1A' }}>
              <Text style={[s.label, { color: colors.brandHi }]}>Resolution</Text>
              <Text style={{ color: colors.text }}>{c.resolution_summary}</Text>
            </View>
          ) : null}
        </GlassCard>

        <Card style={{ marginBottom: 16 }}>
          {meta.filter(([, v]) => v).map(([k, v]) => (
            <View key={k} style={{ flexDirection: 'row', paddingVertical: 7 }}>
              <Text style={[s.muted, { width: 120 }]}>{k}</Text>
              <Text style={{ color: colors.text, flex: 1, fontWeight: '600', textTransform: k === 'Channel' || k === 'Level' ? 'capitalize' : 'none' }}>{v}</Text>
            </View>
          ))}
        </Card>

        {can('cases.investigate') && ['referred', 'classified'].includes(c.status) ? <Button title="Start investigation" icon="search" onPress={() => transition('investigate')} loading={busy} style={{ marginBottom: 16 }} /> : null}

        {(can('cases.investigate') || can('cases.feedback')) && c.status !== 'closed' ? (
          <Card style={{ marginBottom: 16 }}>
            <Text style={[s.h2, { marginBottom: 10 }]}>Record an action</Text>
            <View style={{ flexDirection: 'row', flexWrap: 'wrap' }}>
              {(lookups?.action_types ?? [{ value: 'visit', label: 'Visit' }, { value: 'call', label: 'Call' }, { value: 'note', label: 'Note' }]).map((a) => (
                <Chip key={a.value} label={a.label} active={actionType === a.value} onPress={() => setActionType(a.value)} />
              ))}
            </View>
            <Field label="What was done" value={note} onChangeText={setNote} multiline />
            <Button title="Save action" icon="add" variant="ghost" onPress={recordAction} disabled={note.trim().length < 3} />
          </Card>
        ) : null}

        {can('cases.resolve') && ['referred', 'under_investigation', 'classified'].includes(c.status) ? (
          <Card style={{ marginBottom: 16, borderColor: colors.brand + '55' }}>
            <Text style={[s.h2, { marginBottom: 10 }]}>Record outcome</Text>
            <Field label="Findings and action taken" value={outcome} onChangeText={setOutcome} multiline />
            <Button title="Mark resolved" icon="checkmark-done" onPress={() => transition('resolve', { summary: outcome })} disabled={outcome.trim().length < 5} loading={busy} />
          </Card>
        ) : null}

        {can('cases.feedback') && c.status === 'resolved' ? (
          <Card style={{ marginBottom: 16 }}>
            <Text style={[s.h2, { marginBottom: 10 }]}>Feedback to complainant</Text>
            <Field label="What you told them" value={outcome} onChangeText={setOutcome} multiline />
            <Button title="Feedback given" icon="chatbubble-ellipses" onPress={() => transition('feedback', { message: outcome, notify_complainant: true })} disabled={outcome.trim().length < 3} loading={busy} />
          </Card>
        ) : null}

        {can('cases.escalate') && !['feedback_given', 'closed'].includes(c.status) && c.assigned_level !== 'national' ? (
          <Button title="Escalate" icon="trending-up" variant="ghost" style={{ marginBottom: 16 }} onPress={() =>
            Alert.alert('Escalate case?', 'It will move to the next level and alert supervisors.', [{ text: 'Cancel', style: 'cancel' }, { text: 'Escalate', onPress: () => transition('escalate', { reason: 'Escalated from the field' }) }])} />
        ) : null}

        <Text style={[s.h2, { marginBottom: 10 }]}>Timeline</Text>
        <View style={{ borderLeftWidth: 2, borderLeftColor: colors.cardHi, marginLeft: 6, paddingLeft: 16 }}>
          {(c.actions ?? []).map((a) => (
            <View key={a.id} style={{ marginBottom: 16 }}>
              <View style={{ position: 'absolute', left: -23, top: 4, width: 12, height: 12, borderRadius: 9, backgroundColor: a.type === 'resolution' || a.type === 'feedback' ? colors.brand : a.type === 'escalation' ? colors.amber : colors.accent }} />
              <Text style={{ color: colors.faint, fontSize: 12 }}>{a.action_date} · {a.type.replace(/_/g, ' ')} · {a.user}</Text>
              <Text style={{ color: colors.text, marginTop: 2 }}>{a.description}</Text>
            </View>
          ))}
        </View>
      </ScrollView>
    </Screen>
  );
}
