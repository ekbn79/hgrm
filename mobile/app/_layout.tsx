import { Stack, router, useSegments } from 'expo-router';
import { StatusBar } from 'expo-status-bar';
import React, { useEffect } from 'react';
import { SafeAreaProvider } from 'react-native-safe-area-context';
import { AuthProvider, useAuth } from '../src/lib/auth';
import { startAutoSync, syncNow } from '../src/lib/sync';
import { colors } from '../src/theme';

function Gate() {
  const { user, ready, offline } = useAuth();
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

  return (
    <Stack screenOptions={{ headerShown: false, contentStyle: { backgroundColor: colors.bg }, animation: 'fade_from_bottom' }}>
      <Stack.Screen name="(tabs)" />
      <Stack.Screen name="login" />
      <Stack.Screen name="new-case" options={{ presentation: 'modal', animation: 'slide_from_bottom' }} />
      <Stack.Screen name="case/[ref]" options={{ animation: 'slide_from_right' }} />
    </Stack>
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
