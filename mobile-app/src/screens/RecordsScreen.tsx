import React, { useCallback, useEffect, useState } from 'react';
import {
  ActivityIndicator,
  RefreshControl,
  SafeAreaView,
  ScrollView,
  StyleSheet,
  Text,
  TextInput,
  TouchableOpacity,
  View,
} from 'react-native';
import { apiRequest } from '../api/client';
import { useAuth } from '../context/AuthContext';

export default function RecordsScreen() {
  const { user, branding, theme } = useAuth();
  const isMember = user?.role === 'member';
  const [tab, setTab] = useState<'primary' | 'secondary'>('primary');
  const [search, setSearch] = useState('');
  const [data, setData] = useState<any>(null);
  const [enquiries, setEnquiries] = useState<any[]>([]);
  const [loading, setLoading] = useState(true);
  const [refreshing, setRefreshing] = useState(false);

  const load = useCallback(async () => {
    try {
      if (isMember) {
        const res = await apiRequest('/member/records');
        setData(res);
      } else {
        const [mRes, eRes] = await Promise.all([
          apiRequest(`/owner/members?q=${encodeURIComponent(search)}`),
          apiRequest('/owner/enquiries'),
        ]);
        setData(mRes);
        setEnquiries(eRes.enquiries || []);
      }
    } catch {
      // keep previous data
    } finally {
      setLoading(false);
      setRefreshing(false);
    }
  }, [isMember, search]);

  useEffect(() => {
    load();
  }, [load]);

  return (
    <SafeAreaView style={[styles.safe, { backgroundColor: theme.bg }]}>
      <View style={styles.header}>
        <Text style={[styles.title, { color: theme.text }]}>
          {isMember ? 'My Gym Records' : 'Members & CRM Leads'}
        </Text>
        <View style={styles.tabs}>
          <TouchableOpacity
            style={[
              styles.tabBtn,
              { backgroundColor: tab === 'primary' ? theme.primary : theme.surface, borderColor: theme.border },
            ]}
            onPress={() => setTab('primary')}
          >
            <Text style={{ color: tab === 'primary' ? theme.primaryInk : theme.textSecondary, fontWeight: '700' }}>
              {isMember ? 'Attendance' : 'Members'}
            </Text>
          </TouchableOpacity>
          <TouchableOpacity
            style={[
              styles.tabBtn,
              { backgroundColor: tab === 'secondary' ? theme.primary : theme.surface, borderColor: theme.border },
            ]}
            onPress={() => setTab('secondary')}
          >
            <Text style={{ color: tab === 'secondary' ? theme.primaryInk : theme.textSecondary, fontWeight: '700' }}>
              {isMember ? 'Invoices & Plans' : 'Enquiries'}
            </Text>
          </TouchableOpacity>
        </View>

        {!isMember && tab === 'primary' ? (
          <TextInput
            style={[styles.search, { backgroundColor: theme.surface, borderColor: theme.border, color: theme.text }]}
            placeholder="Search members by name, email or phone..."
            placeholderTextColor={theme.textMuted}
            value={search}
            onChangeText={setSearch}
          />
        ) : null}
      </View>

      <ScrollView
        contentContainerStyle={styles.scroll}
        refreshControl={
          <RefreshControl
            refreshing={refreshing}
            onRefresh={() => {
              setRefreshing(true);
              load();
            }}
            tintColor={theme.primary}
          />
        }
      >
        {loading ? (
          <ActivityIndicator color={theme.primary} style={{ marginTop: 32 }} />
        ) : isMember ? (
          tab === 'primary' ? (
            (data?.attendance || []).map((a: any) => (
              <View key={a.id} style={[styles.row, { backgroundColor: theme.surface, borderColor: theme.border }]}>
                <Text style={[styles.rowTitle, { color: theme.text }]}>{a.date}</Text>
                <Text style={{ color: theme.primary, fontSize: 13 }}>Checked in at {a.checked_in_time}</Text>
                {a.notes ? <Text style={{ color: theme.textMuted, fontSize: 12, marginTop: 2 }}>{a.notes}</Text> : null}
              </View>
            ))
          ) : (
            (data?.invoices || []).map((inv: any) => (
              <View key={inv.id} style={[styles.row, { backgroundColor: theme.surface, borderColor: theme.border }]}>
                <View style={styles.rowBetween}>
                  <Text style={[styles.rowTitle, { color: theme.text }]}>{inv.invoice_no}</Text>
                  <Text style={{ color: theme.primary, fontWeight: '700' }}>
                    {branding.currency_symbol}
                    {inv.total}
                  </Text>
                </View>
                <Text style={{ color: theme.textMuted, fontSize: 12 }}>
                  Status: {inv.status} &middot; Due: {branding.currency_symbol}
                  {inv.due}
                </Text>
              </View>
            ))
          )
        ) : tab === 'primary' ? (
          (data?.members || []).map((m: any) => (
            <View key={m.id} style={[styles.row, { backgroundColor: theme.surface, borderColor: theme.border }]}>
              <Text style={[styles.rowTitle, { color: theme.text }]}>{m.name}</Text>
              <Text style={{ color: theme.textSecondary, fontSize: 12.5 }}>{m.email}</Text>
              <Text style={{ color: theme.primary, fontSize: 12, marginTop: 4 }}>
                {m.plan} {m.expiry ? `• Exp ${m.expiry}` : ''}
              </Text>
            </View>
          ))
        ) : (
          enquiries.map((e: any) => (
            <View key={e.id} style={[styles.row, { backgroundColor: theme.surface, borderColor: theme.border }]}>
              <View style={styles.rowBetween}>
                <Text style={[styles.rowTitle, { color: theme.text }]}>{e.name}</Text>
                <Text style={{ color: theme.primary, fontSize: 11.5, fontWeight: '600' }}>
                  {e.source || 'Enquiry'}
                </Text>
              </View>
              <Text style={{ color: theme.textSecondary, fontSize: 12.5 }}>
                {e.contact_number || e.email || '—'}
              </Text>
              <Text style={{ color: theme.textMuted, fontSize: 12, marginTop: 2 }}>{e.subject}</Text>
            </View>
          ))
        )}
      </ScrollView>
    </SafeAreaView>
  );
}

const styles = StyleSheet.create({
  safe: { flex: 1 },
  header: { padding: 18, paddingBottom: 8 },
  title: { fontSize: 20, fontWeight: '700', marginBottom: 12 },
  tabs: { flexDirection: 'row', gap: 10, marginBottom: 12 },
  tabBtn: { flex: 1, paddingVertical: 10, borderRadius: 10, borderWidth: 1, alignItems: 'center' },
  search: { borderWidth: 1, borderRadius: 10, paddingHorizontal: 14, paddingVertical: 10, fontSize: 14 },
  scroll: { padding: 18, paddingTop: 8, paddingBottom: 40 },
  row: { borderRadius: 12, borderWidth: 1, padding: 14, marginBottom: 10 },
  rowBetween: { flexDirection: 'row', justifyContent: 'space-between', alignItems: 'center' },
  rowTitle: { fontSize: 15, fontWeight: '600', marginBottom: 2 },
});
