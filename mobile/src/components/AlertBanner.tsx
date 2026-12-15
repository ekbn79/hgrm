import { Ionicons } from '@expo/vector-icons';
import { router } from 'expo-router';
import React, { useEffect, useRef, useState } from 'react';
import { Animated, Pressable, Text, View } from 'react-native';
import { useSafeAreaInsets } from 'react-native-safe-area-context';
import { type Alert, TITLES, markRead, onNewAlerts } from '../lib/alerts';
import { colors } from '../theme';
import { alertStyle } from './alertStyle';

/** Slide-down banner for alerts that arrive while the app is open, like a wallet's "payment received" toast. */
export function AlertBanner() {
  const insets = useSafeAreaInsets();
  const [alert, setAlert] = useState<(Alert & { more: number }) | null>(null);
  const y = useRef(new Animated.Value(-160)).current;
  const timer = useRef<ReturnType<typeof setTimeout> | null>(null);

  const hide = () => Animated.timing(y, { toValue: -160, duration: 220, useNativeDriver: true }).start(() => setAlert(null));

  useEffect(
    () =>
      onNewAlerts((fresh) => {
        setAlert({ ...fresh[0], more: fresh.length - 1 });
        Animated.spring(y, { toValue: 0, useNativeDriver: true, bounciness: 6 }).start();
        if (timer.current) clearTimeout(timer.current);
        timer.current = setTimeout(hide, 6000);
      }),
    // eslint-disable-next-line react-hooks/exhaustive-deps
    [],
  );

  if (!alert) return null;
  const [icon, tint] = alertStyle(alert.event);
  return (
    <Animated.View style={{ position: 'absolute', left: 12, right: 12, top: insets.top + 8, zIndex: 100, transform: [{ translateY: y }] }}>
      <Pressable
        onPress={() => {
          hide();
          markRead([alert.id]);
          router.push({ pathname: '/case/[ref]', params: { ref: alert.case_reference } });
        }}
        style={{ flexDirection: 'row', alignItems: 'center', gap: 12, padding: 14, borderRadius: 22, backgroundColor: colors.cardHi, borderWidth: 1, borderColor: tint + '55', shadowColor: '#000', shadowOpacity: 0.4, shadowRadius: 20, elevation: 12 }}
      >
        <View style={{ width: 42, height: 42, borderRadius: 14, backgroundColor: tint + '26', alignItems: 'center', justifyContent: 'center' }}>
          <Ionicons name={icon} size={22} color={tint} />
        </View>
        <View style={{ flex: 1 }}>
          <Text style={{ color: tint, fontSize: 12, fontWeight: '800', letterSpacing: 0.4 }}>{(TITLES[alert.event] ?? 'New alert').toUpperCase()}</Text>
          <Text style={{ color: colors.text, fontWeight: '600', marginTop: 2 }} numberOfLines={2}>{alert.message}</Text>
          {alert.more > 0 ? <Text style={{ color: colors.muted, fontSize: 12, marginTop: 2 }}>+{alert.more} more</Text> : null}
        </View>
        <Ionicons name="chevron-forward" size={18} color={colors.faint} />
      </Pressable>
    </Animated.View>
  );
}
