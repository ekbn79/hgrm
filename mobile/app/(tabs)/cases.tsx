import { useLocalSearchParams } from 'expo-router';
import React, { useMemo, useState } from 'react';
import { FlatList, RefreshControl, ScrollView, TextInput, View } from 'react-native';
import { CaseRow } from '../../src/components/CaseRow';
import { Chip, Empty, Screen, Title, s } from '../../src/components/ui';
import { useAuth } from '../../src/lib/auth';
import { useCases, useSync } from '../../src/lib/hooks';
import { syncNow } from '../../src/lib/sync';
import { colors } from '../../src/theme';

const FILTERS = [
  ['all', 'All'], ['open', 'Open'], ['overdue', 'Overdue'], ['investigating', 'Investigating'], ['resolved', 'Resolved'], ['mine', 'Mine'], ['pending', 'Not synced'],
] as const;

export default function Cases() {
  const params = useLocalSearchParams<{ filter?: string }>();
  const [filter, setFilter] = useState<string>(params.filter ?? 'open');
  const [q, setQ] = useState('');
  const [cases] = useCases();
  const sync = useSync();
  const { user } = useAuth();

  const list = useMemo(() => {
    const term = q.trim().toLowerCase();
    return cases.filter((c) => {
      const match = !term || [c.reference, c.beneficiary_ref, c.village, c.case_type?.name, c.district?.name].some((v) => v?.toLowerCase().includes(term));
      const f = {
        all: true,
        open: ['registered', 'classified', 'referred', 'under_investigation', 'resolved'].includes(c.status),
        overdue: c.is_overdue,
        investigating: ['referred', 'under_investigation'].includes(c.status),
        resolved: ['resolved', 'feedback_given', 'closed'].includes(c.status),
        mine: c.actions?.some((a) => a.user === user?.name) ?? false,
        pending: !!c.pending,
      }[filter as (typeof FILTERS)[number][0]];
      return match && f;
    });
  }, [cases, filter, q, user]);

  return (
    <Screen>
      <View style={{ paddingHorizontal: 20, paddingTop: 8 }}>
        <Title sub={`${list.length} of ${cases.length} cases on this phone`}>Cases</Title>
        <TextInput value={q} onChangeText={setQ} placeholder="Search case no., ML number, village…" placeholderTextColor={colors.faint} style={[s.input, { marginBottom: 12 }]} />
        <ScrollView horizontal showsHorizontalScrollIndicator={false} style={{ marginBottom: 4 }}>
          {FILTERS.map(([key, label]) => <Chip key={key} label={label} active={filter === key} onPress={() => setFilter(key)} />)}
        </ScrollView>
      </View>
      <FlatList
        data={list}
        keyExtractor={(c) => c.reference}
        renderItem={({ item }) => <CaseRow c={item} />}
        ItemSeparatorComponent={() => <View style={{ height: 1, backgroundColor: colors.border }} />}
        contentContainerStyle={{ paddingHorizontal: 20, paddingBottom: 120 }}
        refreshControl={<RefreshControl refreshing={sync.syncing} onRefresh={syncNow} tintColor={colors.brand} />}
        ListEmptyComponent={<Empty icon="file-tray-outline" text="No cases match. Pull down to sync." />}
      />
    </Screen>
  );
}
