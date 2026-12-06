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
import { Ionicons } from '@expo/vector-icons';
import { apiRequest } from '../api/client';
import { InitialsAvatar } from '../components/UiPrimitives';
import { useAuth } from '../context/AuthContext';
import { useToast } from '../context/ToastContext';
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
  const { showToast } = useToast();

  const [editOpen, setEditOpen] = useState(false);
  const [name, setName] = useState(user?.name || '');
  const [phone, setPhone] = useState(user?.phone || '');
  const [savingProfile, setSavingProfile] = useState(false);

  const [pwOpen, setPwOpen] = useState(false);
  const [currentPassword, setCurrentPassword] = useState('');
  const [newPassword, setNewPassword] = useState('');
  const [savingPw, setSavingPw] = useState(false);
  const [pushChecking, setPushChecking] = useState(false);

  const handleSaveProfile = async () => {
    if (!name.trim()) {
      showToast('Name is required.', 'error');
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
      showToast('Profile updated.');
    } catch (err: any) {
      await hapticError();
      showToast(err?.message || 'Unable to update profile.', 'error');
    } finally {
      setSavingProfile(false);
    }
  };

  const handleChangePassword = async () => {
    if (!currentPassword || newPassword.length < 6) {
      showToast('Enter current password and new password (min 6 chars).', 'error');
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
      showToast('Password updated.');
    } catch (err: any) {
      await hapticError();
      showToast(err?.message || 'Could not update password.', 'error');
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
        showToast('Push notifications synced.');
      } else {
        Alert.alert('Notifications', 'Push notifications require permission on a physical device.');
      }
    } finally {
      setPushChecking(false);
    }
  };

  return (
    <SafeAreaView style={[styles.safe, { backgroundColor: theme.bg }]}>
      <ScrollView contentContainerStyle={styles.scroll} showsVerticalScrollIndicator={false}>
        <Text style={[styles.largeTitle, { color: theme.text }]}>Account</Text>

        {/* Apple ID style Profile Card */}
        <TouchableOpacity
          activeOpacity={0.7}
          style={[styles.card, styles.profileRow, { backgroundColor: theme.surface }]}
          onPress={() => {
            hapticTap();
            setName(user?.name || '');
            setPhone(user?.phone || '');
            setEditOpen(true);
          }}
        >
          <InitialsAvatar name={user?.name} size={56} />
          <View style={{ flex: 1, marginLeft: 14 }}>
            <Text style={{ color: theme.text, fontSize: 19, fontWeight: '600' }}>{user?.name}</Text>
            <Text style={{ color: theme.textSecondary, fontSize: 13.5, marginTop: 2 }}>{user?.email}</Text>
            <Text style={{ color: theme.textMuted, fontSize: 12.5, marginTop: 1 }}>
              {branding.name} &middot; {String(user?.role || '').toUpperCase()}
            </Text>
          </View>
          <Ionicons name="chevron-forward" size={18} color={theme.textMuted} />
        </TouchableOpacity>

        {/* Security Section */}
        <Text style={[styles.sectionHeader, { color: theme.textSecondary }]}>SECURITY &amp; ALERTS</Text>
        <View style={[styles.card, { backgroundColor: theme.surface }]}>
          {biometricAvailable ? (
            <>
              <View style={styles.row}>
                <View style={[styles.squircle, { backgroundColor: theme.surfaceElevated }]}>
                  <Ionicons name="scan-outline" size={16} color={theme.primary} />
                </View>
                <Text style={[styles.rowLabel, { color: theme.text }]}>Face ID / Touch ID</Text>
                <Switch
                  value={biometricEnabled}
                  onValueChange={(val) => {
                    hapticTap();
                    toggleBiometricLock(val);
                  }}
                  trackColor={{ false: '#3A3A3C', true: '#30D158' }}
                  thumbColor="#FFFFFF"
                />
              </View>
              <View style={[styles.divider, { backgroundColor: theme.border }]} />
            </>
          ) : null}

          <TouchableOpacity
            style={styles.row}
            onPress={() => {
              hapticTap();
              setPwOpen(true);
            }}
          >
            <View style={[styles.squircle, { backgroundColor: theme.surfaceElevated }]}>
              <Ionicons name="key-outline" size={16} color={theme.primary} />
            </View>
            <Text style={[styles.rowLabel, { color: theme.text }]}>Change Password</Text>
            <Ionicons name="chevron-forward" size={17} color={theme.textMuted} />
          </TouchableOpacity>
          <View style={[styles.divider, { backgroundColor: theme.border }]} />

          <TouchableOpacity style={styles.row} onPress={handleEnablePush} disabled={pushChecking}>
            <View style={[styles.squircle, { backgroundColor: theme.surfaceElevated }]}>
              <Ionicons name="notifications-outline" size={16} color={theme.primary} />
            </View>
            <Text style={[styles.rowLabel, { color: theme.text }]}>Push Notifications</Text>
            {pushChecking ? (
              <ActivityIndicator size="small" color={theme.textSecondary} />
            ) : (
              <Ionicons name="chevron-forward" size={17} color={theme.textMuted} />
            )}
          </TouchableOpacity>
        </View>

        {/* Legal & Support */}
        <Text style={[styles.sectionHeader, { color: theme.textSecondary }]}>SUPPORT &amp; LEGAL</Text>
        <View style={[styles.card, { backgroundColor: theme.surface }]}>
          <TouchableOpacity
            style={styles.row}
            onPress={() => Linking.openURL('https://bengrid.grekam.in/page/privacy-policy')}
          >
            <Text style={[styles.rowLabel, { color: theme.text }]}>Privacy Policy</Text>
            <Ionicons name="chevron-forward" size={17} color={theme.textMuted} />
          </TouchableOpacity>
          <View style={[styles.dividerPlain, { backgroundColor: theme.border }]} />
          <TouchableOpacity
            style={styles.row}
            onPress={() => Linking.openURL('https://bengrid.grekam.in/page/terms-and-conditions')}
          >
            <Text style={[styles.rowLabel, { color: theme.text }]}>Terms &amp; Conditions</Text>
            <Ionicons name="chevron-forward" size={17} color={theme.textMuted} />
          </TouchableOpacity>
          <View style={[styles.dividerPlain, { backgroundColor: theme.border }]} />
          <TouchableOpacity
            style={styles.row}
            onPress={() =>
              Linking.openURL('mailto:admin@grekam.in').catch(() =>
                showToast('No email app configured. Contact admin@grekam.in', 'info')
              )
            }
          >
            <Text style={[styles.rowLabel, { color: theme.text }]}>Email Support</Text>
            <Text style={{ color: theme.textSecondary, fontSize: 14, marginRight: 6 }}>admin@grekam.in</Text>
            <Ionicons name="chevron-forward" size={17} color={theme.textMuted} />
          </TouchableOpacity>
        </View>

        {/* Native iOS Sign Out Row */}
        <TouchableOpacity
          activeOpacity={0.7}
          style={[styles.card, styles.signOutRow, { backgroundColor: theme.surface }]}
          onPress={signOut}
        >
          <Text style={{ color: theme.danger, fontSize: 16.5, fontWeight: '500' }}>Sign Out</Text>
        </TouchableOpacity>
      </ScrollView>

      {/* Edit Profile Sheet */}
      <Modal visible={editOpen} transparent animationType="slide" onRequestClose={() => setEditOpen(false)}>
        <KeyboardAvoidingView behavior={Platform.OS === 'ios' ? 'padding' : undefined} style={styles.modalOverlay}>
          <View style={[styles.sheet, { backgroundColor: theme.surface }]}>
            <View style={styles.sheetBar}>
              <TouchableOpacity onPress={() => setEditOpen(false)}>
                <Text style={{ color: theme.info, fontSize: 16 }}>Cancel</Text>
              </TouchableOpacity>
              <Text style={{ color: theme.text, fontSize: 17, fontWeight: '600' }}>Edit Profile</Text>
              <TouchableOpacity onPress={handleSaveProfile} disabled={savingProfile}>
                <Text style={{ color: theme.primary, fontSize: 16, fontWeight: '600' }}>
                  {savingProfile ? 'Saving' : 'Save'}
                </Text>
              </TouchableOpacity>
            </View>
            <Text style={[styles.inputLabel, { color: theme.textSecondary }]}>Name</Text>
            <TextInput style={[styles.input, { backgroundColor: theme.surfaceElevated, color: theme.text }]} value={name} onChangeText={setName} />
            <Text style={[styles.inputLabel, { color: theme.textSecondary }]}>Phone</Text>
            <TextInput style={[styles.input, { backgroundColor: theme.surfaceElevated, color: theme.text }]} keyboardType="phone-pad" value={phone} onChangeText={setPhone} />
          </View>
        </KeyboardAvoidingView>
      </Modal>

      {/* Change Password Sheet */}
      <Modal visible={pwOpen} transparent animationType="slide" onRequestClose={() => setPwOpen(false)}>
        <KeyboardAvoidingView behavior={Platform.OS === 'ios' ? 'padding' : undefined} style={styles.modalOverlay}>
          <View style={[styles.sheet, { backgroundColor: theme.surface }]}>
            <View style={styles.sheetBar}>
              <TouchableOpacity onPress={() => setPwOpen(false)}>
                <Text style={{ color: theme.info, fontSize: 16 }}>Cancel</Text>
              </TouchableOpacity>
              <Text style={{ color: theme.text, fontSize: 17, fontWeight: '600' }}>Password</Text>
              <TouchableOpacity onPress={handleChangePassword} disabled={savingPw}>
                <Text style={{ color: theme.primary, fontSize: 16, fontWeight: '600' }}>
                  {savingPw ? 'Saving' : 'Update'}
                </Text>
              </TouchableOpacity>
            </View>
            <Text style={[styles.inputLabel, { color: theme.textSecondary }]}>Current Password</Text>
            <TextInput style={[styles.input, { backgroundColor: theme.surfaceElevated, color: theme.text }]} secureTextEntry value={currentPassword} onChangeText={setCurrentPassword} />
            <Text style={[styles.inputLabel, { color: theme.textSecondary }]}>New Password</Text>
            <TextInput style={[styles.input, { backgroundColor: theme.surfaceElevated, color: theme.text }]} secureTextEntry value={newPassword} onChangeText={setNewPassword} />
          </View>
        </KeyboardAvoidingView>
      </Modal>
    </SafeAreaView>
  );
}

const styles = StyleSheet.create({
  safe: { flex: 1 },
  scroll: { paddingHorizontal: 16, paddingTop: 10, paddingBottom: 40 },
  largeTitle: { fontSize: 34, fontWeight: '700', letterSpacing: -0.6, marginBottom: 18, marginLeft: 2 },
  sectionHeader: { fontSize: 12.5, fontWeight: '500', letterSpacing: 0.4, marginTop: 22, marginBottom: 7, marginLeft: 14 },
  card: { borderRadius: 12, overflow: 'hidden' },
  profileRow: { flexDirection: 'row', alignItems: 'center', padding: 14 },
  row: { flexDirection: 'row', alignItems: 'center', paddingVertical: 11, paddingHorizontal: 14 },
  squircle: { width: 29, height: 29, borderRadius: 7, justifyContent: 'center', alignItems: 'center', marginRight: 13 },
  rowLabel: { flex: 1, fontSize: 16.5, fontWeight: '400' },
  divider: { height: StyleSheet.hairlineWidth, marginLeft: 56 },
  dividerPlain: { height: StyleSheet.hairlineWidth, marginLeft: 14 },
  signOutRow: { marginTop: 24, paddingVertical: 14, alignItems: 'center' },
  modalOverlay: { flex: 1, backgroundColor: 'rgba(0,0,0,0.6)', justifyContent: 'flex-end' },
  sheet: { borderTopLeftRadius: 18, borderTopRightRadius: 18, padding: 18, paddingBottom: 36 },
  sheetBar: { flexDirection: 'row', justifyContent: 'space-between', alignItems: 'center', marginBottom: 18 },
  inputLabel: { fontSize: 13, marginTop: 10, marginBottom: 6 },
  input: { borderRadius: 10, paddingHorizontal: 14, paddingVertical: 12, fontSize: 16 },
});
