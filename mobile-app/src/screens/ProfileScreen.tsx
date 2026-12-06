import React from 'react';
import { Linking, SafeAreaView, StyleSheet, Text, TouchableOpacity, View } from 'react-native';
import { useAuth } from '../context/AuthContext';

export default function ProfileScreen() {
  const { user, branding, theme, signOut } = useAuth();

  return (
    <SafeAreaView style={[styles.safe, { backgroundColor: theme.bg }]}>
      <View style={styles.container}>
        <Text style={[styles.title, { color: theme.text }]}>Account &amp; Profile</Text>

        <View style={[styles.card, { backgroundColor: theme.surface, borderColor: theme.border }]}>
          <Text style={[styles.name, { color: theme.text }]}>{user?.name}</Text>
          <Text style={{ color: theme.textSecondary, marginTop: 2 }}>{user?.email}</Text>
          {user?.phone ? <Text style={{ color: theme.textMuted, marginTop: 2 }}>{user.phone}</Text> : null}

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
      </View>
    </SafeAreaView>
  );
}

const styles = StyleSheet.create({
  safe: { flex: 1 },
  container: { flex: 1, padding: 18 },
  title: { fontSize: 20, fontWeight: '700', marginBottom: 16 },
  card: { borderRadius: 14, borderWidth: 1, padding: 18, marginBottom: 16 },
  name: { fontSize: 18, fontWeight: '700' },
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
    paddingVertical: 11,
  },
  logoutBtn: {
    marginTop: 'auto',
    borderWidth: 1.2,
    borderRadius: 12,
    paddingVertical: 14,
    alignItems: 'center',
  },
});
