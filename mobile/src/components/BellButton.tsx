import { Ionicons } from '@expo/vector-icons';
import { router } from 'expo-router';
import React from 'react';
import { Pressable, Text, View } from 'react-native';
import { useAlerts } from '../lib/hooks';
import { colors } from '../theme';

export function BellButton() {
  const { unread } = useAlerts();
  return (
    <Pressable onPress={() => router.push('/alerts')} accessibilityLabel={`Alerts, ${unread} unread`} style={{ width: 44, height: 44, borderRadius: 16, backgroundColor: colors.card, borderWidth: 1, borderColor: colors.border, alignItems: 'center', justifyContent: 'center' }}>
      <Ionicons name={unread ? 'notifications' : 'notifications-outline'} size={21} color={unread ? colors.text : colors.muted} />
      {unread ? (
        <View style={{ position: 'absolute', top: 6, right: 6, minWidth: 18, height: 18, paddingHorizontal: 4, borderRadius: 9, backgroundColor: colors.rose, alignItems: 'center', justifyContent: 'center', borderWidth: 2, borderColor: colors.card }}>
          <Text style={{ color: '#fff', fontSize: 10, fontWeight: '800' }}>{unread > 99 ? '99+' : unread}</Text>
        </View>
      ) : null}
    </Pressable>
  );
}
