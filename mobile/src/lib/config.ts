import Constants from 'expo-constants';
import * as SecureStore from './secure';

const KEY = 'hgrm.server';
const BUILT_IN = (process.env.EXPO_PUBLIC_API_URL || (Constants.expoConfig?.extra?.apiUrl as string) || '').replace(/\/$/, '');
let current = BUILT_IN;

/** Server address: the one chosen on the sign-in screen, else EXPO_PUBLIC_API_URL / app.json extra.apiUrl. */
export const apiUrl = () => current;
export const builtInApiUrl = () => BUILT_IN;

export async function loadApiUrl() {
  const saved = await SecureStore.getItemAsync(KEY);
  if (saved) current = saved;
  return current;
}

export async function saveApiUrl(url: string) {
  current = url.trim().replace(/\/+$/, '').replace(/\/api$/, '');
  if (current && !/^https?:\/\//.test(current)) current = `https://${current}`;
  await SecureStore.setItemAsync(KEY, current);
  return current;
}
