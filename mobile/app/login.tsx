import { LinearGradient } from 'expo-linear-gradient';
import React, { useState } from 'react';
import { KeyboardAvoidingView, Platform, Text, View } from 'react-native';
import { Button, Field, GlassCard, Screen } from '../src/components/ui';
import { useAuth } from '../src/lib/auth';
import { colors, gradients } from '../src/theme';

export default function Login() {
  const { signIn } = useAuth();
  const [email, setEmail] = useState('');
  const [password, setPassword] = useState('');
  const [code, setCode] = useState('');
  const [needsCode, setNeedsCode] = useState(false);
  const [busy, setBusy] = useState(false);
  const [error, setError] = useState<string | null>(null);

  const submit = async () => {
    setBusy(true);
    setError(null);
    try {
      await signIn(email.trim(), password, needsCode ? code.trim() : undefined);
    } catch (e: any) {
      if (e?.body?.two_factor_required) setNeedsCode(true);
      setError(e?.body?.errors?.code?.[0] ?? e?.body?.errors?.email?.[0] ?? e?.message ?? 'Sign-in failed');
    } finally {
      setBusy(false);
    }
  };

  return (
    <Screen>
      <KeyboardAvoidingView behavior={Platform.OS === 'ios' ? 'padding' : undefined} style={{ flex: 1, justifyContent: 'center', padding: 24 }}>
        <View style={{ alignItems: 'center', marginBottom: 32 }}>
          <LinearGradient colors={gradients.brand} style={{ width: 72, height: 72, borderRadius: 24, alignItems: 'center', justifyContent: 'center', marginBottom: 16 }}>
            <Text style={{ color: '#fff', fontSize: 34, fontWeight: '900' }}>H</Text>
          </LinearGradient>
          <Text style={{ color: colors.text, fontSize: 26, fontWeight: '800' }}>HGRM Field</Text>
          <Text style={{ color: colors.muted, marginTop: 4 }}>Grievance redress · social protection</Text>
        </View>
        <GlassCard style={{ padding: 20 }}>
          {error ? <Text style={{ color: colors.rose, marginBottom: 12 }}>{error}</Text> : null}
          <Field label="Email" value={email} onChangeText={setEmail} autoCapitalize="none" keyboardType="email-address" autoComplete="email" />
          <Field label="Password" value={password} onChangeText={setPassword} secureTextEntry autoComplete="password" />
          {needsCode && (
            <Field label="Authenticator code (or recovery code)" value={code} onChangeText={setCode} autoCapitalize="none" autoCorrect={false} autoComplete="one-time-code" maxLength={11} />
          )}
          <Button title="Sign in" icon="lock-closed" onPress={submit} loading={busy} disabled={!email || !password} />
          <Text style={{ color: colors.faint, fontSize: 12, textAlign: 'center', marginTop: 14 }}>Works offline after your first online sign-in on this phone.</Text>
        </GlassCard>
      </KeyboardAvoidingView>
    </Screen>
  );
}
