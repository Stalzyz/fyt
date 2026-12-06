import React, { useState } from 'react';
import {
  ActivityIndicator,
  Alert,
  KeyboardAvoidingView,
  Linking,
  Modal,
  Platform,
  SafeAreaView,
  ScrollView,
  StyleSheet,
  Switch,
  Text,
  TextInput,
  TouchableOpacity,
  View,
} from 'react-native';
import { apiRequest } from '../api/client';
import { useAuth } from '../context/AuthContext';
import { registerPushTokenIfAvailable } from '../utils/nativeFeatures';
import { hapticError, hapticSuccess, hapticTap } from '../utils/whatsapp';

export default function ProfileScreen() {
  const {
    user,
    branding,
    theme,
    biometricAvailable,
    biometricEnabled,
    toggleBiometricLock,
    updateUserLocal,
    signOut,
  } = useAuth();

  // Edit profile modal
  const [editOpen, setEditOpen] = useState(false);
  const [name, setName] = useState(user?.name || '');
  const [phone, setPhone] = useState(user?.phone || '');
  const [savingProfile, setSavingProfile] = useState(false);

  // Change password modal
  const [pwOpen, setPwOpen] = useState(false);
  const [currentPassword, setCurrentPassword] = useState('');
  const [newPassword, setNewPassword] = useState('');
  const [savingPw, setSavingPw] = useState(false);

  // Push status
  const [pushChecking, setPushChecking] = useState(false);

  const handleSaveProfile = async () => {
    if (!name.trim()) {
      Alert.alert('Name Required', 'Please enter your name.');
      return;
    }
    setSavingProfile(true);
    try {
      const res = await apiRequest<{ user: any }>('/profile', {
        method: 'PUT',
        body: { name: name.trim(), phone_number: phone.trim() },
      });
      await hapticSuccess();
      if (res.user) updateUserLocal(res.user);
      setEditOpen(false);
      Alert.alert('Updated', 'Your profile details have been saved.');
    } catch (err: any) {
      await hapticError();
      Alert.alert('Update Failed', err?.message || 'Unable to update profile.');
    } finally {
      setSavingProfile(false);
    }
  };

  const handleChangePassword = async () => {
    if (!currentPassword || newPassword.length < 6) {
      Alert.alert('Invalid Password', 'Enter your current password and a new password (min 6 characters).');
      return;
    }
    setSavingPw(true);
    try {
      await apiRequest('/profile/password', {
        method: 'POST',
        body: { current_password: currentPassword, new_password: newPassword },
      });
      await hapticSuccess();
      setPwOpen(false);
      setCurrentPassword('');
      setNewPassword('');
      Alert.alert('Password Changed', 'Your password has been updated.');
    } catch (err: any) {
      await hapticError();
      Alert.alert('Failed', err?.message || 'Could not update password.');
    } finally {
      setSavingPw(false);
    }
  };

  const handleEnablePush = async () => {
    setPushChecking(true);
    try {
      const token = await registerPushTokenIfAvailable();
      if (token) {
        await hapticSuccess();
        Alert.alert('Push Alerts Enabled', 'This device is now registered for gym announcements and reminders.');
      } else {
        Alert.alert(
          'Push Alerts Note',
          'Push notifications work on physical devices with notification permission enabled (and in standalone EAS builds).'
        );
      }
    } finally {
      setPushChecking(false);
    }
  };

  return (
    <SafeAreaView style={[styles.safe, { backgroundColor: theme.bg }]}>
      <ScrollView contentContainerStyle={styles.container}>
        <Text style={[styles.title, { color: theme.text }]}>Account &amp; Security</Text>

        <View style={[styles.card, { backgroundColor: theme.surface, borderColor: theme.border }]}>
          <View style={styles.rowBetween}>
            <View style={{ flex: 1 }}>
              <Text style={[styles.name, { color: theme.text }]}>{user?.name}</Text>
              <Text style={{ color: theme.textSecondary, marginTop: 2 }}>{user?.email}</Text>
              {user?.phone ? <Text style={{ color: theme.textMuted, marginTop: 2 }}>{user.phone}</Text> : null}
            </View>
            <TouchableOpacity
              style={[styles.editPill, { borderColor: theme.primary }]}
              onPress={() => {
                hapticTap();
                setName(user?.name || '');
                setPhone(user?.phone || '');
                setEditOpen(true);
              }}
            >
              <Text style={{ color: theme.primary, fontSize: 12, fontWeight: '700' }}>Edit</Text>
            </TouchableOpacity>
          </View>

          <View style={styles.metaRow}>
            <Text style={{ color: theme.textMuted }}>Role</Text>
            <Text style={{ color: theme.primary, fontWeight: '700', textTransform: 'uppercase' }}>
              {user?.role}
            </Text>
          </View>
          <View style={styles.metaRow}>
            <Text style={{ color: theme.textMuted }}>Gym Workspace</Text>
            <Text style={{ color: theme.text, fontWeight: '600' }}>{branding.name}</Text>
          </View>
        </View>

        {/* Security & Device Settings */}
        <View style={[styles.card, { backgroundColor: theme.surface, borderColor: theme.border }]}>
          <Text style={[styles.sectionEyebrow, { color: theme.primary }]}>SECURITY &amp; NOTIFICATIONS</Text>

          {biometricAvailable ? (
            <View style={styles.switchRow}>
              <View style={{ flex: 1, paddingRight: 12 }}>
                <Text style={{ color: theme.text, fontWeight: '600', fontSize: 14.5 }}>
                  Face ID / Touch ID Lock
                </Text>
                <Text style={{ color: theme.textMuted, fontSize: 12, marginTop: 2 }}>
                  Require biometrics when opening the app
                </Text>
              </View>
              <Switch
                value={biometricEnabled}
                onValueChange={(val) => {
                  hapticTap();
                  toggleBiometricLock(val);
                }}
                trackColor={{ false: theme.border, true: theme.primary }}
                thumbColor="#FFFFFF"
              />
            </View>
          ) : null}

          <TouchableOpacity
            style={styles.linkRow}
            onPress={() => {
              hapticTap();
              setPwOpen(true);
            }}
          >
            <Text style={{ color: theme.textSecondary }}>Change Password</Text>
            <Text style={{ color: theme.primary }}>Update &rarr;</Text>
          </TouchableOpacity>

          <TouchableOpacity style={styles.linkRow} onPress={handleEnablePush} disabled={pushChecking}>
            <Text style={{ color: theme.textSecondary }}>Push Notifications</Text>
            {pushChecking ? (
              <ActivityIndicator size="small" color={theme.primary} />
            ) : (
              <Text style={{ color: theme.primary }}>Sync Device &rarr;</Text>
            )}
          </TouchableOpacity>
        </View>

        {/* Legal & Support */}
        <View style={[styles.card, { backgroundColor: theme.surface, borderColor: theme.border }]}>
          <TouchableOpacity
            style={styles.linkRow}
            onPress={() => Linking.openURL('https://bengrid.grekam.in/page/privacy-policy')}
          >
            <Text style={{ color: theme.textSecondary }}>Privacy Policy</Text>
            <Text style={{ color: theme.primary }}>Open &rarr;</Text>
          </TouchableOpacity>
          <TouchableOpacity
            style={styles.linkRow}
            onPress={() => Linking.openURL('https://bengrid.grekam.in/page/terms-and-conditions')}
          >
            <Text style={{ color: theme.textSecondary }}>Terms &amp; Conditions</Text>
            <Text style={{ color: theme.primary }}>Open &rarr;</Text>
          </TouchableOpacity>
          <TouchableOpacity
            style={styles.linkRow}
            onPress={() => Linking.openURL('mailto:admin@grekam.in')}
          >
            <Text style={{ color: theme.textSecondary }}>Support (admin@grekam.in)</Text>
            <Text style={{ color: theme.primary }}>Email &rarr;</Text>
          </TouchableOpacity>
        </View>

        <TouchableOpacity style={[styles.logoutBtn, { borderColor: theme.danger }]} onPress={signOut}>
          <Text style={{ color: theme.danger, fontWeight: '700', fontSize: 15 }}>Sign Out</Text>
        </TouchableOpacity>
      </ScrollView>

      {/* Edit Profile Modal */}
      <Modal visible={editOpen} transparent animationType="slide" onRequestClose={() => setEditOpen(false)}>
        <KeyboardAvoidingView behavior={Platform.OS === 'ios' ? 'padding' : undefined} style={styles.modalOverlay}>
          <View style={[styles.modalSheet, { backgroundColor: theme.surface, borderColor: theme.border }]}>
            <View style={styles.rowBetween}>
              <Text style={[styles.modalTitle, { color: theme.text }]}>Edit Profile</Text>
              <TouchableOpacity onPress={() => setEditOpen(false)}>
                <Text style={{ color: theme.textMuted, fontWeight: '600' }}>Close</Text>
              </TouchableOpacity>
            </View>
            <Text style={[styles.inputLabel, { color: theme.textSecondary }]}>Full Name</Text>
            <TextInput
              style={[styles.input, { backgroundColor: theme.bg, borderColor: theme.border, color: theme.text }]}
              value={name}
              onChangeText={setName}
            />
            <Text style={[styles.inputLabel, { color: theme.textSecondary }]}>Phone Number</Text>
            <TextInput
              style={[styles.input, { backgroundColor: theme.bg, borderColor: theme.border, color: theme.text }]}
              keyboardType="phone-pad"
              value={phone}
              onChangeText={setPhone}
            />
            <TouchableOpacity
              style={[styles.submitBtn, { backgroundColor: theme.primary, opacity: savingProfile ? 0.6 : 1 }]}
              onPress={handleSaveProfile}
              disabled={savingProfile}
            >
              {savingProfile ? (
                <ActivityIndicator color={theme.primaryInk} />
              ) : (
                <Text style={{ color: theme.primaryInk, fontWeight: '700', fontSize: 15 }}>Save Changes</Text>
              )}
            </TouchableOpacity>
          </View>
        </KeyboardAvoidingView>
      </Modal>

      {/* Change Password Modal */}
      <Modal visible={pwOpen} transparent animationType="slide" onRequestClose={() => setPwOpen(false)}>
        <KeyboardAvoidingView behavior={Platform.OS === 'ios' ? 'padding' : undefined} style={styles.modalOverlay}>
          <View style={[styles.modalSheet, { backgroundColor: theme.surface, borderColor: theme.border }]}>
            <View style={styles.rowBetween}>
              <Text style={[styles.modalTitle, { color: theme.text }]}>Change Password</Text>
              <TouchableOpacity onPress={() => setPwOpen(false)}>
                <Text style={{ color: theme.textMuted, fontWeight: '600' }}>Close</Text>
              </TouchableOpacity>
            </View>
            <Text style={[styles.inputLabel, { color: theme.textSecondary }]}>Current Password</Text>
            <TextInput
              style={[styles.input, { backgroundColor: theme.bg, borderColor: theme.border, color: theme.text }]}
              secureTextEntry
              value={currentPassword}
              onChangeText={setCurrentPassword}
            />
            <Text style={[styles.inputLabel, { color: theme.textSecondary }]}>New Password (min 6 chars)</Text>
            <TextInput
              style={[styles.input, { backgroundColor: theme.bg, borderColor: theme.border, color: theme.text }]}
              secureTextEntry
              value={newPassword}
              onChangeText={setNewPassword}
            />
            <TouchableOpacity
              style={[styles.submitBtn, { backgroundColor: theme.primary, opacity: savingPw ? 0.6 : 1 }]}
              onPress={handleChangePassword}
              disabled={savingPw}
            >
              {savingPw ? (
                <ActivityIndicator color={theme.primaryInk} />
              ) : (
                <Text style={{ color: theme.primaryInk, fontWeight: '700', fontSize: 15 }}>Update Password</Text>
              )}
            </TouchableOpacity>
          </View>
        </KeyboardAvoidingView>
      </Modal>
    </SafeAreaView>
  );
}

const styles = StyleSheet.create({
  safe: { flex: 1 },
  container: { padding: 18, paddingBottom: 40 },
  title: { fontSize: 20, fontWeight: '700', marginBottom: 16 },
  card: { borderRadius: 14, borderWidth: 1, padding: 16, marginBottom: 16 },
  rowBetween: { flexDirection: 'row', justifyContent: 'space-between', alignItems: 'center' },
  name: { fontSize: 18, fontWeight: '700' },
  editPill: { paddingHorizontal: 12, paddingVertical: 5, borderRadius: 999, borderWidth: 1 },
  sectionEyebrow: { fontSize: 11, fontWeight: '700', letterSpacing: 1.1, marginBottom: 10 },
  switchRow: {
    flexDirection: 'row',
    justifyContent: 'space-between',
    alignItems: 'center',
    paddingVertical: 10,
    borderBottomWidth: 1,
    borderBottomColor: 'rgba(255,255,255,0.06)',
    marginBottom: 4,
  },
  metaRow: {
    flexDirection: 'row',
    justifyContent: 'space-between',
    paddingTop: 12,
    marginTop: 12,
    borderTopWidth: 1,
    borderTopColor: 'rgba(255,255,255,0.08)',
  },
  linkRow: {
    flexDirection: 'row',
    justifyContent: 'space-between',
    alignItems: 'center',
    paddingVertical: 11,
  },
  logoutBtn: {
    marginTop: 8,
    borderWidth: 1.2,
    borderRadius: 12,
    paddingVertical: 14,
    alignItems: 'center',
  },
  modalOverlay: { flex: 1, backgroundColor: 'rgba(0,0,0,0.68)', justifyContent: 'flex-end' },
  modalSheet: { borderTopLeftRadius: 22, borderTopRightRadius: 22, borderWidth: 1, padding: 20, paddingBottom: 32 },
  modalTitle: { fontSize: 18, fontWeight: '700', marginBottom: 12 },
  inputLabel: { fontSize: 12.5, fontWeight: '600', marginTop: 10, marginBottom: 5 },
  input: { borderWidth: 1, borderRadius: 10, paddingHorizontal: 13, paddingVertical: 10, fontSize: 14.5 },
  submitBtn: { borderRadius: 12, paddingVertical: 14, alignItems: 'center', marginTop: 18 },
});
