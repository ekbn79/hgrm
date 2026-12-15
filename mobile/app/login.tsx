import { Ionicons } from '@expo/vector-icons';
import { LinearGradient } from 'expo-linear-gradient';
import React, { useState } from 'react';
import { KeyboardAvoidingView, Platform, Pressable, Text, View } from 'react-native';
import { Button, Field, GlassCard, Screen } from '../src/components/ui';
import { useAuth } from '../src/lib/auth';
import { apiUrl, saveApiUrl } from '../src/lib/config';
import { colors, gradients } from '../src/theme';

export default function Login() {
  const { signIn, signInDemo } = useAuth();
  const [server, setServer] = useState(apiUrl());
  const [editServer, setEditServer] = useState(!apiUrl());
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
          {editServer ? (
            <Field label="Server address" value={server} onChangeText={setServer} autoCapitalize="none" autoCorrect={false} keyboardType="url" placeholder="https://hgrm.example.mw" onBlur={() => server && saveApiUrl(server).then(setServer)} />
          ) : null}
          <Button title="Sign in" icon="lock-closed" onPress={async () => { if (editServer && server) setServer(await saveApiUrl(server)); submit(); }} loading={busy} disabled={!email || !password || !server} />
          <Pressable onPress={() => setEditServer((v) => !v)} style={{ marginTop: 12, alignItems: 'center' }}>
            <Text style={{ color: colors.faint, fontSize: 12 }}>{server ? `Server: ${server.replace(/^https?:\/\//, '')}` : 'Set server address'} · <Text style={{ color: colors.brandHi }}>{editServer ? 'Done' : 'Change'}</Text></Text>
          </Pressable>
          <Text style={{ color: colors.faint, fontSize: 12, textAlign: 'center', marginTop: 14 }}>Works offline after your first online sign-in on this phone.</Text>
        </GlassCard>
        <Pressable onPress={signInDemo} style={{ marginTop: 18, flexDirection: 'row', justifyContent: 'center', alignItems: 'center', gap: 8, padding: 14, borderRadius: 18, borderWidth: 1, borderColor: colors.accent + '66', backgroundColor: colors.accent + '1A' }}>
          <Ionicons name="sparkles" size={18} color={colors.accentHi} />
          <Text style={{ color: colors.accentHi, fontWeight: '700' }}>Explore with sample data</Text>
        </Pressable>
        <Text style={{ color: colors.faint, fontSize: 11, textAlign: 'center', marginTop: 8 }}>Demo mode runs on this phone only; nothing is sent to a server.</Text>
      </KeyboardAvoidingView>
    </Screen>
  );
}
