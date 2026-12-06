import { Alert, Linking } from 'react-native';
import * as Haptics from 'expo-haptics';

export function cleanWhatsAppNumber(raw?: string | null): string | null {
  if (!raw) return null;
  const digits = raw.replace(/\D/g, '');
  if (digits.length < 8) return null;
  if (digits.length === 10) return `91${digits}`;
  return digits;
}

export async function openWhatsApp(phone?: string | null, message = '') {
  const num = cleanWhatsAppNumber(phone);
  if (!num) {
    Alert.alert('No Phone Number', 'This contact does not have a valid WhatsApp phone number saved.');
    return;
  }
  const url = `https://wa.me/${num}?text=${encodeURIComponent(message)}`;
  try {
    await Haptics.impactAsync(Haptics.ImpactFeedbackStyle.Light);
  } catch {
    // ignore on unsupported devices
  }
  const supported = await Linking.canOpenURL(url);
  if (supported) {
    await Linking.openURL(url);
  } else {
    Alert.alert('WhatsApp Unavailable', 'Could not open WhatsApp on this device.');
  }
}

export async function hapticTap() {
  try {
    await Haptics.impactAsync(Haptics.ImpactFeedbackStyle.Light);
  } catch {
    // ignore
  }
}

export async function hapticSuccess() {
  try {
    await Haptics.notificationAsync(Haptics.NotificationFeedbackType.Success);
  } catch {
    // ignore
  }
}

export async function hapticError() {
  try {
    await Haptics.notificationAsync(Haptics.NotificationFeedbackType.Error);
  } catch {
    // ignore
  }
}
