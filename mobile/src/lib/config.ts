import Constants from 'expo-constants';

/** API base URL: EXPO_PUBLIC_API_URL at build time, else app.json extra.apiUrl. */
export const API_URL: string = (process.env.EXPO_PUBLIC_API_URL || (Constants.expoConfig?.extra?.apiUrl as string) || '').replace(/\/$/, '');
