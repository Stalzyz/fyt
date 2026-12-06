import { Platform } from 'react-native';
import * as Device from 'expo-device';
import * as LocalAuthentication from 'expo-local-authentication';
import * as Notifications from 'expo-notifications';
import * as SecureStore from 'expo-secure-store';
import { apiRequest } from '../api/client';

const BIOMETRIC_KEY = 'bengrid_biometric_lock';
const CACHED_SESSION_KEY = 'bengrid_cached_session_v1';
const CACHED_PASS_KEY = 'bengrid_cached_pass_v1';

// Configure foreground notification display safely
try {
  Notifications.setNotificationHandler({
    handleNotification: async () => ({
      shouldShowAlert: true,
      shouldPlaySound: true,
      shouldSetBadge: false,
      shouldShowBanner: true,
      shouldShowList: true,
    }),
  });
} catch {
  // ignore in environments where notifications are unavailable
}

export async function isBiometricSupported(): Promise<boolean> {
  try {
    const hasHardware = await LocalAuthentication.hasHardwareAsync();
    const isEnrolled = await LocalAuthentication.isEnrolledAsync();
    return hasHardware && isEnrolled;
  } catch {
    return false;
  }
}

export async function getBiometricEnabled(): Promise<boolean> {
  try {
    return (await SecureStore.getItemAsync(BIOMETRIC_KEY)) === '1';
  } catch {
    return false;
  }
}

export async function setBiometricEnabled(enabled: boolean): Promise<void> {
  try {
    await SecureStore.setItemAsync(BIOMETRIC_KEY, enabled ? '1' : '0');
  } catch {
    // ignore
  }
}

export async function promptBiometricUnlock(): Promise<boolean> {
  try {
    const res = await LocalAuthentication.authenticateAsync({
      promptMessage: 'Unlock Bengrid',
      cancelLabel: 'Cancel',
      disableDeviceFallback: false,
    });
    return !!res.success;
  } catch {
    return false;
  }
}

export async function registerPushTokenIfAvailable(): Promise<string | null> {
  try {
    if (!Device.isDevice) return null;

    if (Platform.OS === 'android') {
      await Notifications.setNotificationChannelAsync('default', {
        name: 'Gym Updates',
        importance: Notifications.AndroidImportance.DEFAULT,
      });
    }

    const { status: existing } = await Notifications.getPermissionsAsync();
    let finalStatus = existing;
    if (existing !== 'granted') {
      const { status } = await Notifications.requestPermissionsAsync();
      finalStatus = status;
    }
    if (finalStatus !== 'granted') return null;

    const tokenObj = await Notifications.getExpoPushTokenAsync();
    const token = tokenObj?.data || null;
    if (token) {
      await apiRequest('/device-token', {
        method: 'POST',
        body: { expo_push_token: token },
      });
    }
    return token;
  } catch {
    // Gracefully skip if Expo Go lacks an EAS projectId or push is unavailable
    return null;
  }
}

export async function saveCachedSession(user: any, branding: any): Promise<void> {
  try {
    const compact = JSON.stringify({ user, branding });
    if (compact.length < 1900) {
      await SecureStore.setItemAsync(CACHED_SESSION_KEY, compact);
    }
  } catch {
    // ignore
  }
}

export async function loadCachedSession(): Promise<{ user: any; branding: any } | null> {
  try {
    const raw = await SecureStore.getItemAsync(CACHED_SESSION_KEY);
    return raw ? JSON.parse(raw) : null;
  } catch {
    return null;
  }
}

export async function saveCachedPass(dashboardData: any): Promise<void> {
  try {
    // Store compact offline pass snapshot (under 2KB SecureStore limit)
    const compact = JSON.stringify({
      role: dashboardData?.role,
      membership: dashboardData?.membership || null,
      stats: dashboardData?.stats || null,
      subscription: dashboardData?.subscription || null,
      cached_at: new Date().toISOString(),
    });
    if (compact.length < 1900) {
      await SecureStore.setItemAsync(CACHED_PASS_KEY, compact);
    }
  } catch {
    // ignore
  }
}

export async function loadCachedPass(): Promise<any | null> {
  try {
    const raw = await SecureStore.getItemAsync(CACHED_PASS_KEY);
    return raw ? JSON.parse(raw) : null;
  } catch {
    return null;
  }
}

export async function clearOfflineCache(): Promise<void> {
  try {
    await SecureStore.deleteItemAsync(CACHED_SESSION_KEY);
    await SecureStore.deleteItemAsync(CACHED_PASS_KEY);
    await SecureStore.deleteItemAsync(BIOMETRIC_KEY);
  } catch {
    // ignore
  }
}
