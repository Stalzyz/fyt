import React, { useCallback, useEffect, useState } from 'react';
import {
  ActivityIndicator,
  Image,
  RefreshControl,
  SafeAreaView,
  ScrollView,
  StyleSheet,
  Text,
  View,
} from 'react-native';
import { apiRequest } from '../api/client';
import { useAuth } from '../context/AuthContext';

export default function DashboardScreen() {
  const { user, branding, theme } = useAuth();
  const [data, setData] = useState<any>(null);
  const [loading, setLoading] = useState(true);
  const [refreshing, setRefreshing] = useState(false);
  const [error, setError] = useState<string | null>(null);

  const load = useCallback(async () => {
    try {
      setError(null);
      const res = await apiRequest('/dashboard');
      setData(res);
    } catch (err: any) {
      setError(err?.message || 'Unable to load dashboard.');
    } finally {
      setLoading(false);
      setRefreshing(false);
    }
  }, []);

  useEffect(() => {
    load();
  }, [load]);

  const role = user?.role || 'member';

  return (
    <SafeAreaView style={[styles.safe, { backgroundColor: theme.bg }]}>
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
        {/* Top Brand Bar */}
        <View style={styles.header}>
          <View>
            <Text style={[styles.kicker, { color: theme.primary }]}>
              {branding.name.toUpperCase()} &middot; {role.toUpperCase()}
            </Text>
            <Text style={[styles.greeting, { color: theme.text }]}>Hi, {user?.name}</Text>
          </View>
          {branding.logo_url ? (
            <Image source={{ uri: branding.logo_url }} style={styles.logo} resizeMode="contain" />
          ) : null}
        </View>

        {loading ? (
          <ActivityIndicator size="large" color={theme.primary} style={{ marginTop: 48 }} />
        ) : error ? (
          <View style={[styles.card, { backgroundColor: theme.surface, borderColor: theme.danger }]}>
            <Text style={{ color: theme.danger }}>{error}</Text>
          </View>
        ) : role === 'member' ? (
          <>
            {/* Member Active Plan Card */}
            <View style={[styles.heroCard, { backgroundColor: theme.surface, borderColor: theme.primary }]}>
              <Text style={[styles.cardEyebrow, { color: theme.primary }]}>ACTIVE MEMBERSHIP</Text>
              <Text style={[styles.planTitle, { color: theme.text }]}>
                {data?.membership?.plan_name || 'No Active Plan'}
              </Text>
              <Text style={[styles.planMeta, { color: theme.textSecondary }]}>
                {data?.membership?.days_left !== null && data?.membership?.days_left !== undefined
                  ? data.membership.days_left >= 0
                    ? `${data.membership.days_left} days remaining • Expires ${data.membership.expiry_date}`
                    : `Expired on ${data.membership.expiry_date}`
                  : 'Contact front desk to activate a plan'}
              </Text>
              <View style={styles.pillRow}>
                <View style={[styles.pill, { backgroundColor: 'rgba(247,172,43,0.14)' }]}>
                  <Text style={{ color: theme.primary, fontSize: 12, fontWeight: '600' }}>
                    Coach: {data?.membership?.coach_name || 'Unassigned'}
                  </Text>
                </View>
                {data?.stats?.checked_in_today ? (
                  <View style={[styles.pill, { backgroundColor: 'rgba(34,201,133,0.16)' }]}>
                    <Text style={{ color: theme.success, fontSize: 12, fontWeight: '600' }}>
                      Checked In {data.stats.checked_in_time}
                    </Text>
                  </View>
                ) : null}
              </View>
            </View>

            <View style={styles.kpiGrid}>
              <KpiBox label="Total Check-Ins" value={String(data?.stats?.total_checkins ?? 0)} theme={theme} />
              <KpiBox label="Enrolled Classes" value={String(data?.stats?.classes_count ?? 0)} theme={theme} />
              <KpiBox label="Open Invoices" value={String(data?.stats?.open_invoices ?? 0)} theme={theme} />
            </View>
          </>
        ) : role === 'coach' ? (
          <>
            <View style={styles.kpiGrid}>
              <KpiBox label="Assigned Members" value={String(data?.stats?.assigned_members ?? 0)} theme={theme} />
              <KpiBox label="My Classes" value={String(data?.stats?.assigned_classes ?? 0)} theme={theme} />
              <KpiBox label="Today Check-Ins" value={String(data?.stats?.today_checkins ?? 0)} theme={theme} />
            </View>

            <Text style={[styles.sectionTitle, { color: theme.text }]}>Assigned Classes</Text>
            {(data?.classes || []).length === 0 ? (
              <Text style={{ color: theme.textMuted }}>No classes assigned yet.</Text>
            ) : (
              data.classes.map((c: any) => (
                <View key={c.id} style={[styles.listRow, { backgroundColor: theme.surface, borderColor: theme.border }]}>
                  <Text style={[styles.rowTitle, { color: theme.text }]}>{c.title}</Text>
                  <Text style={{ color: theme.textMuted, fontSize: 12 }}>{c.notes || 'Scheduled session'}</Text>
                </View>
              ))
            )}
          </>
        ) : (
          <>
            {/* Owner Trial / Subscription Days Left Banner */}
            {data?.subscription ? (
              <View
                style={[
                  styles.heroCard,
                  {
                    backgroundColor: theme.surface,
                    borderColor: data.subscription.is_expired ? theme.danger : theme.primary,
                  },
                ]}
              >
                <Text
                  style={[
                    styles.cardEyebrow,
                    { color: data.subscription.is_expired ? theme.danger : theme.primary },
                  ]}
                >
                  {data.subscription.label?.toUpperCase()}
                </Text>
                <Text style={[styles.planTitle, { color: theme.text }]}>
                  {data.subscription.plan_name}
                </Text>
                <Text style={[styles.planMeta, { color: theme.textSecondary }]}>
                  {data.subscription.is_unlimited
                    ? 'Unlimited workspace validity'
                    : data.subscription.expires_at
                    ? `Valid until ${data.subscription.expires_at}`
                    : 'Active workspace'}
                </Text>
              </View>
            ) : null}

            <View style={styles.kpiGrid}>
              <KpiBox label="Active Members" value={String(data?.stats?.total_members ?? 0)} theme={theme} />
              <KpiBox label="Coaches" value={String(data?.stats?.total_coaches ?? 0)} theme={theme} />
              <KpiBox label="Today Check-Ins" value={String(data?.stats?.today_checkins ?? 0)} theme={theme} />
              <KpiBox
                label="Today Income"
                value={`${branding.currency_symbol}${data?.stats?.today_income ?? 0}`}
                theme={theme}
              />
              <KpiBox label="Open Enquiries" value={String(data?.stats?.open_enquiries ?? 0)} theme={theme} />
              <KpiBox label="Outlets" value={String((data?.outlets || []).length)} theme={theme} />
            </View>
          </>
        )}
      </ScrollView>
    </SafeAreaView>
  );
}

function KpiBox({ label, value, theme }: { label: string; value: string; theme: any }) {
  return (
    <View style={[styles.kpiCard, { backgroundColor: theme.surface, borderColor: theme.border }]}>
      <Text style={[styles.kpiVal, { color: theme.primary }]}>{value}</Text>
      <Text style={[styles.kpiLbl, { color: theme.textMuted }]}>{label}</Text>
    </View>
  );
}

const styles = StyleSheet.create({
  safe: { flex: 1 },
  scroll: { padding: 18, paddingBottom: 40 },
  header: { flexDirection: 'row', justifyContent: 'space-between', alignItems: 'center', marginBottom: 20 },
  kicker: { fontSize: 11, fontWeight: '700', letterSpacing: 1.2, marginBottom: 3 },
  greeting: { fontSize: 22, fontWeight: '700' },
  logo: { width: 92, height: 34 },
  card: { borderRadius: 14, borderWidth: 1, padding: 16, marginBottom: 14 },
  heroCard: { borderRadius: 16, borderWidth: 1.2, padding: 20, marginBottom: 18 },
  cardEyebrow: { fontSize: 11, fontWeight: '700', letterSpacing: 1.2, marginBottom: 6 },
  planTitle: { fontSize: 20, fontWeight: '700', marginBottom: 4 },
  planMeta: { fontSize: 13.5 },
  pillRow: { flexDirection: 'row', flexWrap: 'wrap', gap: 8, marginTop: 14 },
  pill: { paddingHorizontal: 10, paddingVertical: 5, borderRadius: 999 },
  kpiGrid: { flexDirection: 'row', flexWrap: 'wrap', gap: 12 },
  kpiCard: { width: '47.5%', borderRadius: 14, borderWidth: 1, padding: 16 },
  kpiVal: { fontSize: 22, fontWeight: '700', marginBottom: 4 },
  kpiLbl: { fontSize: 12.5 },
  sectionTitle: { fontSize: 16, fontWeight: '700', marginTop: 22, marginBottom: 10 },
  listRow: { borderRadius: 12, borderWidth: 1, padding: 14, marginBottom: 10 },
  rowTitle: { fontSize: 15, fontWeight: '600', marginBottom: 2 },
});
