import * as Notifications from 'expo-notifications';
import { Stack, router, useSegments } from 'expo-router';
import { StatusBar } from 'expo-status-bar';
import React, { useEffect } from 'react';
import { Platform, Text, View } from 'react-native';
import { SafeAreaProvider } from 'react-native-safe-area-context';
import { AlertBanner } from '../src/components/AlertBanner';
import { AuthProvider, useAuth } from '../src/lib/auth';
import { startAutoSync, syncNow } from '../src/lib/sync';
import { colors } from '../src/theme';

function Gate() {
  const { user, ready, offline, demo } = useAuth();
  const segments = useSegments();

  useEffect(() => {
    if (!ready) return;
    const inLogin = segments[0] === 'login';
    if (!user && !inLogin) router.replace('/login');
    if (user && inLogin) router.replace('/');
    if (user) {
      startAutoSync();
      if (!offline) syncNow();
    }
  }, [user, ready, segments, offline]);

  // Tapping a phone notification opens its case
  useEffect(() => {
    if (Platform.OS === 'web') return;
    const sub = Notifications.addNotificationResponseReceivedListener((r) => {
      const ref = r.notification.request.content.data?.ref as string | undefined;
      if (ref) router.push({ pathname: '/case/[ref]', params: { ref } });
    });
    return () => sub.remove();
  }, []);

  return (
    <>
    <Stack screenOptions={{ headerShown: false, contentStyle: { backgroundColor: colors.bg }, animation: 'fade_from_bottom' }}>
      <Stack.Screen name="(tabs)" />
      <Stack.Screen name="login" />
      <Stack.Screen name="new-case" options={{ presentation: 'modal', animation: 'slide_from_bottom' }} />
      <Stack.Screen name="case/[ref]" options={{ animation: 'slide_from_right' }} />
    </Stack>
    {user ? <AlertBanner /> : null}
    {demo && user ? <DemoRibbon /> : null}
    </>
  );
}

function DemoRibbon() {
  return (
    <View pointerEvents="none" style={{ position: 'absolute', top: 0, alignSelf: 'center', paddingHorizontal: 10, paddingVertical: 2, borderBottomLeftRadius: 8, borderBottomRightRadius: 8, backgroundColor: colors.amber }}>
      <Text style={{ color: '#111', fontSize: 10, fontWeight: '800', letterSpacing: 1 }}>DEMO · SAMPLE DATA</Text>
    </View>
  );
}

export default function RootLayout() {
  return (
    <SafeAreaProvider>
      <AuthProvider>
        <StatusBar style="light" />
        <Gate />
      </AuthProvider>
    </SafeAreaProvider>
  );
}
