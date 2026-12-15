import { Ionicons } from '@expo/vector-icons';
import * as Haptics from 'expo-haptics';
import { LinearGradient } from 'expo-linear-gradient';
import React from 'react';
import { ActivityIndicator, Pressable, StyleSheet, Text, TextInput, TextInputProps, View, ViewStyle } from 'react-native';
import { SafeAreaView } from 'react-native-safe-area-context';
import { colors, gradients, priorityColor, radius, statusColor } from '../theme';

export function Screen({ children, style, edges = ['top'] }: { children: React.ReactNode; style?: ViewStyle; edges?: ('top' | 'bottom')[] }) {
  return (
    <View style={{ flex: 1, backgroundColor: colors.bg }}>
      <LinearGradient colors={['rgba(111,92,246,0.18)', 'transparent']} style={StyleSheet.absoluteFill} start={{ x: 0, y: 0 }} end={{ x: 0.6, y: 0.5 }} />
      <SafeAreaView edges={edges} style={[{ flex: 1 }, style]}>{children}</SafeAreaView>
    </View>
  );
}

export function Title({ children, sub }: { children: React.ReactNode; sub?: string }) {
  return (
    <View style={{ marginBottom: 16 }}>
      <Text style={s.title}>{children}</Text>
      {sub ? <Text style={s.sub}>{sub}</Text> : null}
    </View>
  );
}

export function Card({ children, style }: { children: React.ReactNode; style?: ViewStyle }) {
  return <View style={[s.card, style]}>{children}</View>;
}

export function GlassCard({ children, style, colorsOverride }: { children: React.ReactNode; style?: ViewStyle; colorsOverride?: readonly [string, string, ...string[]] }) {
  return (
    <LinearGradient colors={colorsOverride ?? gradients.card} start={{ x: 0, y: 0 }} end={{ x: 1, y: 1 }} style={[s.card, { borderColor: 'rgba(255,255,255,0.09)' }, style]}>
      {children}
    </LinearGradient>
  );
}

export function Button({ title, onPress, icon, variant = 'primary', loading, disabled, style }: {
  title: string; onPress: () => void; icon?: keyof typeof Ionicons.glyphMap; variant?: 'primary' | 'ghost' | 'danger'; loading?: boolean; disabled?: boolean; style?: ViewStyle;
}) {
  const content = (
    <View style={s.btnInner}>
      {loading ? <ActivityIndicator color="#fff" /> : icon ? <Ionicons name={icon} size={18} color="#fff" /> : null}
      <Text style={s.btnText}>{title}</Text>
    </View>
  );
  const press = () => {
    Haptics.impactAsync(Haptics.ImpactFeedbackStyle.Light).catch(() => undefined);
    onPress();
  };
  return (
    <Pressable onPress={press} disabled={disabled || loading} style={({ pressed }) => [{ opacity: disabled ? 0.5 : pressed ? 0.85 : 1, transform: [{ scale: pressed ? 0.98 : 1 }] }, style]}>
      {variant === 'primary' ? (
        <LinearGradient colors={gradients.brand} start={{ x: 0, y: 0 }} end={{ x: 1, y: 0 }} style={s.btn}>{content}</LinearGradient>
      ) : variant === 'danger' ? (
        <View style={[s.btn, { backgroundColor: colors.rose }]}>{content}</View>
      ) : (
        <View style={[s.btn, { backgroundColor: colors.cardHi, borderWidth: 1, borderColor: colors.border }]}>{content}</View>
      )}
    </Pressable>
  );
}

export function Field({ label, ...props }: TextInputProps & { label: string }) {
  return (
    <View style={{ marginBottom: 14 }}>
      <Text style={s.label}>{label}</Text>
      <TextInput placeholderTextColor={colors.faint} {...props} style={[s.input, props.multiline && { minHeight: 110, textAlignVertical: 'top' }, props.style]} />
    </View>
  );
}

export function Chip({ label, active, onPress, color }: { label: string; active?: boolean; onPress?: () => void; color?: string }) {
  return (
    <Pressable onPress={onPress} style={[s.chip, active && { backgroundColor: (color ?? colors.brand) + '33', borderColor: color ?? colors.brand }]}>
      <Text style={[s.chipText, active && { color: '#fff' }]}>{label}</Text>
    </Pressable>
  );
}

export function StatusPill({ status, label }: { status: string; label?: string }) {
  const c = statusColor[status] ?? colors.muted;
  return (
    <View style={[s.pill, { backgroundColor: c + '22' }]}>
      <View style={[s.dot, { backgroundColor: c }]} />
      <Text numberOfLines={1} style={[s.pillText, { color: c }]}>{label ?? status.replace(/_/g, ' ')}</Text>
    </View>
  );
}

export function PriorityDot({ priority }: { priority: string }) {
  return <View style={[s.dot, { width: 8, height: 8, backgroundColor: priorityColor[priority] ?? colors.muted }]} />;
}

export function Empty({ icon, text }: { icon: keyof typeof Ionicons.glyphMap; text: string }) {
  return (
    <View style={{ alignItems: 'center', padding: 40, gap: 10 }}>
      <Ionicons name={icon} size={36} color={colors.faint} />
      <Text style={{ color: colors.muted, textAlign: 'center' }}>{text}</Text>
    </View>
  );
}

export const s = StyleSheet.create({
  title: { color: colors.text, fontSize: 28, fontWeight: '800', letterSpacing: -0.5 },
  sub: { color: colors.muted, marginTop: 4, fontSize: 14 },
  card: { backgroundColor: colors.card, borderRadius: radius.lg, padding: 16, borderWidth: 1, borderColor: colors.border },
  btn: { borderRadius: radius.md, paddingVertical: 15, paddingHorizontal: 18 },
  btnInner: { flexDirection: 'row', alignItems: 'center', justifyContent: 'center', gap: 8 },
  btnText: { color: '#fff', fontWeight: '700', fontSize: 15 },
  label: { color: colors.muted, fontSize: 12, fontWeight: '700', textTransform: 'uppercase', letterSpacing: 0.8, marginBottom: 6 },
  input: { backgroundColor: colors.bg2, borderRadius: radius.md, borderWidth: 1, borderColor: colors.border, color: colors.text, paddingHorizontal: 14, paddingVertical: 13, fontSize: 15 },
  chip: { paddingHorizontal: 14, paddingVertical: 8, borderRadius: 999, borderWidth: 1, borderColor: colors.border, backgroundColor: colors.card, marginRight: 8, marginBottom: 8 },
  chipText: { color: colors.muted, fontWeight: '600', fontSize: 13 },
  pill: { flexDirection: 'row', alignItems: 'center', gap: 6, paddingHorizontal: 10, paddingVertical: 4, borderRadius: 999, alignSelf: 'flex-start' },
  pillText: { fontSize: 12, fontWeight: '700', textTransform: 'capitalize' },
  dot: { width: 6, height: 6, borderRadius: 99 },
  muted: { color: colors.muted, fontSize: 13 },
  h2: { color: colors.text, fontSize: 17, fontWeight: '700' },
});
