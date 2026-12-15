import { Ionicons } from '@expo/vector-icons';
import { BlurView } from 'expo-blur';
import { LinearGradient } from 'expo-linear-gradient';
import { Tabs, router } from 'expo-router';
import React from 'react';
import { Platform, Pressable, StyleSheet, View } from 'react-native';
import { useAuth } from '../../src/lib/auth';
import { useAlerts } from '../../src/lib/hooks';
import { colors, gradients } from '../../src/theme';

/** Floating tab bar with a raised centre action, wallet-app style. */
export default function TabsLayout() {
  const { can } = useAuth();
  const { unread } = useAlerts();
  const icon = (name: keyof typeof Ionicons.glyphMap) => ({ color, focused }: { color: import("react-native").ColorValue; focused: boolean }) => (
    <Ionicons name={(focused ? name : `${name}-outline`) as any} size={24} color={color as string} />
  );
  return (
    <Tabs
      screenOptions={{
        headerShown: false,
        tabBarActiveTintColor: colors.brandHi,
        tabBarInactiveTintColor: colors.faint,
        tabBarShowLabel: false,
        tabBarStyle: styles.bar,
        tabBarBackground: () => (Platform.OS === 'ios' ? <BlurView intensity={40} tint="dark" style={StyleSheet.absoluteFill} /> : <View style={[StyleSheet.absoluteFill, { backgroundColor: colors.card }]} />),
      }}
    >
      <Tabs.Screen name="index" options={{ tabBarIcon: icon('wallet') }} />
      <Tabs.Screen name="cases" options={{ tabBarIcon: icon('layers') }} />
      <Tabs.Screen
        name="new"
        options={{
          tabBarButton: () => (
            <Pressable onPress={() => can('cases.create') && router.push('/new-case')} style={styles.fabWrap} accessibilityLabel="New case">
              <LinearGradient colors={gradients.brand} style={[styles.fab, !can('cases.create') && { opacity: 0.4 }]}>
                <Ionicons name="add" size={30} color="#fff" />
              </LinearGradient>
            </Pressable>
          ),
        }}
        listeners={{ tabPress: (e) => e.preventDefault() }}
      />
      <Tabs.Screen
        name="alerts"
        options={{
          tabBarIcon: icon('notifications'),
          tabBarBadge: unread ? (unread > 99 ? '99+' : unread) : undefined,
          tabBarBadgeStyle: { backgroundColor: colors.rose, color: '#fff', fontSize: 10, fontWeight: '800', minWidth: 18, height: 18, lineHeight: 15, borderWidth: 2, borderColor: colors.card },
        }}
      />
      <Tabs.Screen name="profile" options={{ tabBarIcon: icon('person-circle') }} />
    </Tabs>
  );
}

const styles = StyleSheet.create({
  bar: { position: 'absolute', left: 16, right: 16, bottom: 20, height: 68, borderRadius: 28, borderTopWidth: 0, overflow: 'hidden', paddingTop: 12, borderWidth: 1, borderColor: colors.border, marginHorizontal: 16 },
  fabWrap: { flex: 1, alignItems: 'center', justifyContent: 'center' },
  fab: { width: 56, height: 56, borderRadius: 20, alignItems: 'center', justifyContent: 'center', marginTop: -6, shadowColor: colors.brand, shadowOpacity: 0.5, shadowRadius: 16, elevation: 8 },
});
