import { Ionicons } from '@expo/vector-icons';
import { router } from 'expo-router';
import React from 'react';
import { Pressable, Text, View } from 'react-native';
import type { GrmCase } from '../lib/types';
import { colors, statusColor } from '../theme';
import { PriorityDot, StatusPill } from './ui';

const shortLabel: Record<string, string> = {
  registered: 'New', classified: 'Classified', referred: 'Referred', under_investigation: 'Investigating', resolved: 'Resolved', feedback_given: 'Fed back', closed: 'Closed',
};

const kindIcon: Record<string, keyof typeof Ionicons.glyphMap> = {
  grievance: 'alert-circle', claim: 'cash', suggestion: 'bulb', query: 'help-circle', compliment: 'heart',
};

/** A case rendered like a transaction row. */
export function CaseRow({ c }: { c: GrmCase }) {
  const tint = statusColor[c.status] ?? colors.muted;
  return (
    <Pressable onPress={() => !c.pending && router.push({ pathname: '/case/[ref]', params: { ref: c.reference } })}
      style={({ pressed }) => ({ flexDirection: 'row', alignItems: 'center', gap: 12, paddingVertical: 12, opacity: pressed ? 0.7 : 1 })}>
      <View style={{ width: 44, height: 44, borderRadius: 14, backgroundColor: tint + '22', alignItems: 'center', justifyContent: 'center' }}>
        <Ionicons name={c.pending ? 'cloud-upload' : kindIcon[c.kind ?? ''] ?? 'document-text'} size={20} color={tint} />
      </View>
      <View style={{ flex: 1, minWidth: 0, gap: 2 }}>
        <View style={{ flexDirection: 'row', alignItems: 'center', gap: 6 }}>
          <Text style={{ color: colors.text, fontWeight: '700', fontSize: 15, flexShrink: 1 }} numberOfLines={1}>{c.reference}</Text>
          <PriorityDot priority={c.priority} />
        </View>
        <Text style={{ color: colors.muted, fontSize: 13 }} numberOfLines={1}>{c.case_type?.name ?? c.description}</Text>
        <Text style={{ color: c.is_overdue ? colors.rose : colors.faint, fontSize: 11, fontWeight: c.is_overdue ? '700' : '400' }} numberOfLines={1}>
          {[c.district?.name, c.is_overdue ? 'Overdue' : null].filter(Boolean).join(' · ') || ' '}
        </Text>
      </View>
      <View>
        {c.pending ? <StatusPill status="registered" label="Not synced" /> : <StatusPill status={c.status} label={shortLabel[c.status] ?? c.status_label} />}
      </View>
    </Pressable>
  );
}
