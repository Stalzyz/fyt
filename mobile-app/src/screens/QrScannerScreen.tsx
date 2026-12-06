import React, { useState } from 'react';
import {
  ActivityIndicator,
  SafeAreaView,
  StyleSheet,
  Text,
  TouchableOpacity,
  View,
} from 'react-native';
import { CameraView, useCameraPermissions } from 'expo-camera';
import { apiRequest } from '../api/client';
import { useAuth } from '../context/AuthContext';
import { hapticError, hapticSuccess } from '../utils/whatsapp';

export default function QrScannerScreen() {
  const { theme } = useAuth();
  const [permission, requestPermission] = useCameraPermissions();
  const [scanned, setScanned] = useState(false);
  const [submitting, setSubmitting] = useState(false);
  const [result, setResult] = useState<{ ok: boolean; title: string; message: string } | null>(null);

  const handleScan = async ({ data }: { data: string }) => {
    if (scanned || submitting) return;
    setScanned(true);
    setSubmitting(true);
    setResult(null);

    try {
      const res = await apiRequest<{
        success: boolean;
        already_checked_in: boolean;
        outlet: string;
        checked_in_time: string;
        message: string;
      }>('/checkin/qr', {
        method: 'POST',
        body: { qr_data: data },
      });

      await hapticSuccess();
      setResult({
        ok: true,
        title: res.already_checked_in ? 'Already Checked In' : 'Check-In Confirmed!',
        message: `${res.message}\nOutlet: ${res.outlet} (${res.checked_in_time})`,
      });
    } catch (err: any) {
      await hapticError();
      setResult({
        ok: false,
        title: 'Check-In Failed',
        message: err?.message || 'Invalid outlet QR code.',
      });
    } finally {
      setSubmitting(false);
    }
  };

  if (!permission) {
    return (
      <SafeAreaView style={[styles.center, { backgroundColor: theme.bg }]}>
        <ActivityIndicator color={theme.primary} />
      </SafeAreaView>
    );
  }

  if (!permission.granted) {
    return (
      <SafeAreaView style={[styles.center, { backgroundColor: theme.bg, padding: 24 }]}>
        <Text style={[styles.title, { color: theme.text }]}>Camera Permission Needed</Text>
        <Text style={[styles.sub, { color: theme.textMuted }]}>
          Allow camera access to scan your gym outlet’s QR poster and mark attendance instantly.
        </Text>
        <TouchableOpacity
          style={[styles.btn, { backgroundColor: theme.primary }]}
          onPress={requestPermission}
        >
          <Text style={[styles.btnText, { color: theme.primaryInk }]}>Allow Camera</Text>
        </TouchableOpacity>
      </SafeAreaView>
    );
  }

  return (
    <SafeAreaView style={[styles.safe, { backgroundColor: theme.bg }]}>
      <View style={styles.topBar}>
        <Text style={[styles.title, { color: theme.text }]}>Outlet QR Check-In</Text>
        <Text style={[styles.sub, { color: theme.textMuted }]}>
          Point your camera at the reception desk QR poster
        </Text>
      </View>

      <View style={styles.cameraWrap}>
        <CameraView
          style={StyleSheet.absoluteFill}
          barcodeScannerSettings={{ barcodeTypes: ['qr'] }}
          onBarcodeScanned={scanned ? undefined : handleScan}
        />
        <View style={[styles.frame, { borderColor: theme.primary }]} />
      </View>

      {submitting ? (
        <View style={styles.statusWrap}>
          <ActivityIndicator color={theme.primary} />
          <Text style={{ color: theme.textSecondary, marginTop: 8 }}>Marking attendance...</Text>
        </View>
      ) : result ? (
        <View
          style={[
            styles.resultCard,
            {
              backgroundColor: theme.surface,
              borderColor: result.ok ? theme.success : theme.danger,
            },
          ]}
        >
          <Text style={{ color: result.ok ? theme.success : theme.danger, fontSize: 16, fontWeight: '700' }}>
            {result.title}
          </Text>
          <Text style={{ color: theme.textSecondary, marginTop: 4, lineHeight: 20 }}>{result.message}</Text>
          <TouchableOpacity
            style={[styles.btn, { backgroundColor: theme.primary, marginTop: 14 }]}
            onPress={() => {
              setScanned(false);
              setResult(null);
            }}
          >
            <Text style={[styles.btnText, { color: theme.primaryInk }]}>Scan Again</Text>
          </TouchableOpacity>
        </View>
      ) : null}
    </SafeAreaView>
  );
}

const styles = StyleSheet.create({
  safe: { flex: 1, padding: 18 },
  center: { flex: 1, justifyContent: 'center', alignItems: 'center' },
  topBar: { marginBottom: 16 },
  title: { fontSize: 20, fontWeight: '700', marginBottom: 4 },
  sub: { fontSize: 13.5, textAlign: 'left' },
  cameraWrap: {
    flex: 1,
    borderRadius: 20,
    overflow: 'hidden',
    justifyContent: 'center',
    alignItems: 'center',
    minHeight: 320,
  },
  frame: {
    width: 230,
    height: 230,
    borderRadius: 20,
    borderWidth: 3,
    backgroundColor: 'transparent',
  },
  statusWrap: { alignItems: 'center', paddingVertical: 18 },
  resultCard: { borderRadius: 14, borderWidth: 1.5, padding: 16, marginTop: 16 },
  btn: { borderRadius: 10, paddingVertical: 12, paddingHorizontal: 20, alignItems: 'center' },
  btnText: { fontWeight: '700', fontSize: 14.5 },
});
