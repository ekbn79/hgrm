import Constants from 'expo-constants';
import * as Device from 'expo-device';
import * as Notifications from 'expo-notifications';
import { Platform } from 'react-native';
import { api } from './api';

Notifications.setNotificationHandler({
  handleNotification: async () => ({ shouldShowBanner: true, shouldShowList: true, shouldPlaySound: true, shouldSetBadge: true }),
});

/** Registers this phone for case alerts (FRQ024). Best effort: failures never block sign-in. */
export async function registerForPush(): Promise<void> {
  try {
    if (Platform.OS === 'web' || !Device.isDevice) return;
    const current = await Notifications.getPermissionsAsync();
    const status = current.granted ? 'granted' : (await Notifications.requestPermissionsAsync()).status;
    if (status !== 'granted') return;
    if (Platform.OS === 'android') {
      await Notifications.setNotificationChannelAsync('cases', { name: 'Case alerts', importance: Notifications.AndroidImportance.HIGH });
    }
    const projectId = (Constants.expoConfig?.extra as any)?.eas?.projectId ?? Constants.easConfig?.projectId;
    if (!projectId) return; // set after `eas init`
    const { data } = await Notifications.getExpoPushTokenAsync({ projectId });
    await api('/devices', { body: { token: data, platform: Platform.OS === 'ios' ? 'ios' : 'android' } });
  } catch {
    // ignore: push is optional
  }
}
