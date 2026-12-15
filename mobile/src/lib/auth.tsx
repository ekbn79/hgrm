import * as Crypto from 'expo-crypto';
import * as SecureStore from './secure';
import React, { createContext, useCallback, useContext, useEffect, useMemo, useState } from 'react';
import { ApiError, api, setUnauthorizedHandler, tokenStore } from './api';
import { outbox, wipeLocalData } from './db';
import { loadApiUrl } from './config';
import { DEMO_USER, demoIncomingAlert, setDemo } from './demo';
import { registerForPush } from './push';
import type { User } from './types';

type AuthCtx = {
  user: User | null;
  ready: boolean;
  offline: boolean;
  signIn: (email: string, password: string, code?: string) => Promise<void>;
  signInDemo: () => Promise<void>;
  demo: boolean;
  signOut: (force?: boolean) => Promise<{ blocked: number } | void>;
  can: (permission: string) => boolean;
};

const Ctx = createContext<AuthCtx>(null as any);
const PROFILE = 'hgrm.profile';
const VERIFIER = 'hgrm.verifier';

async function verifier(email: string, password: string, salt: string) {
  return Crypto.digestStringAsync(Crypto.CryptoDigestAlgorithm.SHA256, `${salt}:${email.toLowerCase()}:${password}`);
}

/**
 * Online sign-in issues a Sanctum token. A salted hash of the credentials is kept in the keystore so the
 * same user can unlock the app offline in the field (FRQ033); no password is ever stored.
 */
export function AuthProvider({ children }: { children: React.ReactNode }) {
  const [user, setUser] = useState<User | null>(null);
  const [ready, setReady] = useState(false);
  const [offline, setOffline] = useState(false);
  const [demo, setDemoState] = useState(false);

  // Restore the session on app start; refresh the profile in the background when online
  useEffect(() => {
    setUnauthorizedHandler(() => setUser(null));
    (async () => {
      await loadApiUrl();
      const [token, profile] = await Promise.all([tokenStore.get(), SecureStore.getItemAsync(PROFILE)]);
      if (token && profile) {
        if (token === 'demo') {
          setDemo(true);
          setDemoState(true);
        }
        setUser(JSON.parse(profile));
        api<{ user: User }>('/auth/me')
          .then(async (res) => {
            await SecureStore.setItemAsync(PROFILE, JSON.stringify(res.user));
            setUser(res.user);
          })
          .catch(() => undefined);
      }
      setReady(true);
    })();
  }, []);

  const signIn = useCallback(async (email: string, password: string, code?: string) => {
    try {
      const res = await api<{ token: string; user: User }>('/auth/login', { body: { email, password, device_name: 'HGRM mobile', ...(code ? { code } : {}) } });
      await tokenStore.set(res.token);
      const salt = Crypto.randomUUID();
      await SecureStore.setItemAsync(VERIFIER, JSON.stringify({ email: email.toLowerCase(), salt, hash: await verifier(email, password, salt) }));
      await SecureStore.setItemAsync(PROFILE, JSON.stringify(res.user));
      setOffline(false);
      setUser(res.user);
      void registerForPush();
    } catch (e) {
      if (e instanceof ApiError) throw e; // wrong credentials, locked account: never fall back
      const stored = await SecureStore.getItemAsync(VERIFIER);
      const profile = await SecureStore.getItemAsync(PROFILE);
      if (!stored || !profile) throw new Error('No connection. Sign in online once on this phone to enable offline use.');
      const v = JSON.parse(stored);
      if (v.email !== email.toLowerCase() || v.hash !== (await verifier(email, password, v.salt))) throw new Error('These credentials do not match the account saved on this phone.');
      setOffline(true);
      setUser(JSON.parse(profile));
    }
  }, []);

  /** Explore the app with sample data and no server (nothing is sent anywhere). */
  const signInDemo = useCallback(async () => {
    setDemo(true);
    setDemoState(true);
    await tokenStore.set('demo');
    await SecureStore.setItemAsync(PROFILE, JSON.stringify(DEMO_USER));
    setOffline(false);
    setUser(DEMO_USER);
    setTimeout(async () => {
      demoIncomingAlert();
      const { syncNow } = await import('./sync');
      syncNow();
    }, 12000);
  }, []);

  const signOut = useCallback(async (force = false) => {
    const unsynced = (await outbox.list()).length;
    if (unsynced && !force) return { blocked: unsynced };
    try {
      await api('/auth/logout', { method: 'POST' });
    } catch {
      /* offline: token expires server-side */
    }
    await tokenStore.clear();
    await SecureStore.deleteItemAsync(PROFILE);
    await SecureStore.deleteItemAsync(VERIFIER);
    await wipeLocalData();
    setDemo(false);
    setDemoState(false);
    setUser(null);
  }, []);

  const value = useMemo<AuthCtx>(() => ({ user, ready, offline, demo, signIn, signInDemo, signOut, can: (p) => !!user?.permissions.includes(p) }), [user, ready, offline, demo, signIn, signInDemo, signOut]);
  return <Ctx.Provider value={value}>{children}</Ctx.Provider>;
}

export const useAuth = () => useContext(Ctx);
