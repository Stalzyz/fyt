import React, { useCallback, useEffect, useState } from 'react';
import {
  ActivityIndicator,
  Alert,
  Image,
  KeyboardAvoidingView,
  Modal,
  Platform,
  RefreshControl,
  SafeAreaView,
  ScrollView,
  StyleSheet,
  Text,
  TextInput,
  TouchableOpacity,
  View,
} from 'react-native';
import { useNavigation } from '@react-navigation/native';
import { Ionicons } from '@expo/vector-icons';
import { apiRequest } from '../api/client';
import { DashboardSkeleton } from '../components/SkeletonCard';
import { InitialsAvatar, StatusPill } from '../components/UiPrimitives';
import { useAuth } from '../context/AuthContext';
import { loadCachedPass, saveCachedPass } from '../utils/nativeFeatures';
import { hapticError, hapticSuccess, hapticTap, openWhatsApp } from '../utils/whatsapp';

export default function DashboardScreen() {
  const { user, branding, theme, offlineMode } = useAuth();
  const navigation = useNavigation<any>();
  const [data, setData] = useState<any>(null);
  const [plans, setPlans] = useState<any[]>([]);
  const [loading, setLoading] = useState(true);
  const [refreshing, setRefreshing] = useState(false);
  const [error, setError] = useState<string | null>(null);
  const [usingCache, setUsingCache] = useState(false);

  // Global Quick-Create FAB sheet
  const [fabOpen, setFabOpen] = useState(false);

  // Push Broadcast modal state (Owner / Staff)
  const [broadcastOpen, setBroadcastOpen] = useState(false);
  const [bTitle, setBTitle] = useState('');
  const [bMessage, setBMessage] = useState('');
  const [bAudience, setBAudience] = useState<'all' | 'active' | 'expiring'>('all');
  const [sendingBroadcast, setSendingBroadcast] = useState(false);

  // Quick Add Member modal state
  const [memberModalOpen, setMemberModalOpen] = useState(false);
  const [mName, setMName] = useState('');
  const [mEmail, setMEmail] = useState('');
  const [mPhone, setMPhone] = useState('');
  const [mGender, setMGender] = useState('Male');
  const [mPlanId, setMPlanId] = useState<number | null>(null);
  const [savingMember, setSavingMember] = useState(false);

  // Quick Log Enquiry modal state
  const [enquiryModalOpen, setEnquiryModalOpen] = useState(false);
  const [eName, setEName] = useState('');
  const [ePhone, setEPhone] = useState('');
  const [eEmail, setEEmail] = useState('');
  const [eSubject, setESubject] = useState('Gym Membership Enquiry');
  const [eMessage, setEMessage] = useState('');
  const [savingEnquiry, setSavingEnquiry] = useState(false);

  const role = user?.role || 'member';
  const isOwnerOrStaff = role === 'owner' || role === 'super_admin';

  const load = useCallback(async () => {
    try {
      setError(null);
      const res = await apiRequest('/dashboard');
      setData(res);
      setUsingCache(false);
      saveCachedPass(res).catch(() => {});
      if (isOwnerOrStaff) {
        apiRequest('/owner/plans')
          .then((pRes) => setPlans(pRes.plans || []))
          .catch(() => {});
      }
    } catch (err: any) {
      const cached = await loadCachedPass();
      if (cached) {
        setData(cached);
        setUsingCache(true);
        setError(null);
      } else {
        setError(err?.message || 'Unable to load dashboard.');
      }
    } finally {
      setLoading(false);
      setRefreshing(false);
    }
  }, [isOwnerOrStaff]);

  useEffect(() => {
    load();
  }, [load]);

  const handleAddMember = async () => {
    if (!mName.trim() || !mEmail.trim()) {
      Alert.alert('Missing Details', 'Please enter member name and email.');
      return;
    }
    setSavingMember(true);
    try {
      await apiRequest('/owner/members', {
        method: 'POST',
        body: {
          name: mName.trim(),
          email: mEmail.trim(),
          phone_number: mPhone.trim() || undefined,
          gender: mGender,
          membership_plan: mPlanId || undefined,
        },
      });
      await hapticSuccess();
      setMemberModalOpen(false);
      setMName('');
      setMEmail('');
      setMPhone('');
      setMPlanId(null);
      Alert.alert('Member Added', 'New member account created (default password: 123456).');
      load();
    } catch (err: any) {
      await hapticError();
      Alert.alert('Could Not Add Member', err?.message || 'Please check the details and try again.');
    } finally {
      setSavingMember(false);
    }
  };

  const handleAddEnquiry = async () => {
    if (!eName.trim() || !ePhone.trim()) {
      Alert.alert('Missing Details', 'Please enter lead name and phone number.');
      return;
    }
    setSavingEnquiry(true);
    try {
      await apiRequest('/owner/enquiries', {
        method: 'POST',
        body: {
          name: eName.trim(),
          contact_number: ePhone.trim(),
          email: eEmail.trim() || undefined,
          subject: eSubject.trim() || 'Walk-in Enquiry',
          message: eMessage.trim() || undefined,
        },
      });
      await hapticSuccess();
      setEnquiryModalOpen(false);
      setEName('');
      setEPhone('');
      setEEmail('');
      setEMessage('');
      Alert.alert('Enquiry Logged', 'Lead added to your CRM inbox.');
      load();
    } catch (err: any) {
      await hapticError();
      Alert.alert('Could Not Save Enquiry', err?.message || 'Please try again.');
    } finally {
      setSavingEnquiry(false);
    }
  };

  const handleSendBroadcast = async () => {
    if (!bTitle.trim() || !bMessage.trim()) {
      Alert.alert('Missing Content', 'Please enter an announcement title and message.');
      return;
    }
    setSendingBroadcast(true);
    try {
      const res = await apiRequest<{ message: string }>('/owner/broadcast', {
        method: 'POST',
        body: {
          title: bTitle.trim(),
          message: bMessage.trim(),
          audience: bAudience,
        },
      });
      await hapticSuccess();
      setBroadcastOpen(false);
      setBTitle('');
      setBMessage('');
      Alert.alert('Broadcast Sent', res.message);
    } catch (err: any) {
      await hapticError();
      Alert.alert('Broadcast Failed', err?.message || 'Unable to send push announcement.');
    } finally {
      setSendingBroadcast(false);
    }
  };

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
          <View style={{ flex: 1, paddingRight: 10 }}>
            <Text style={[styles.kicker, { color: theme.primary }]}>
              {branding.name.toUpperCase()} &middot; {role.toUpperCase()}
            </Text>
            <Text style={[styles.greeting, { color: theme.text }]} numberOfLines={1}>
              Hi, {user?.name}
            </Text>
          </View>
          <TouchableOpacity
            onPress={() => {
              hapticTap();
              navigation.navigate(isOwnerOrStaff ? 'ProfileScreen' : 'Profile');
            }}
          >
            <InitialsAvatar name={user?.name} size={42} />
          </TouchableOpacity>
        </View>

        {offlineMode || usingCache ? (
          <View
            style={[
              styles.card,
              { backgroundColor: 'rgba(247,172,43,0.12)', borderColor: theme.primary, paddingVertical: 10 },
            ]}
          >
            <Text style={{ color: theme.primary, fontSize: 12.5, fontWeight: '600' }}>
              Offline Mode — showing your saved membership pass. Pull down to refresh when back online.
            </Text>
          </View>
        ) : null}

        {loading ? (
          <DashboardSkeleton theme={theme} />
        ) : error ? (
          <View style={[styles.card, { backgroundColor: theme.surface, borderColor: theme.danger }]}>
            <Text style={{ color: theme.danger }}>{error}</Text>
          </View>
        ) : role === 'member' ? (
          <>
            {/* Digital Membership Pass */}
            <View style={[styles.heroCard, { backgroundColor: theme.surface, borderColor: theme.primary }]}>
              <View style={styles.rowBetween}>
                <Text style={[styles.cardEyebrow, { color: theme.primary }]}>DIGITAL MEMBERSHIP PASS</Text>
                {data?.membership?.member_code ? (
                  <Text style={{ color: theme.textMuted, fontSize: 12, fontWeight: '700' }}>
                    {data.membership.member_code}
                  </Text>
                ) : null}
              </View>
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
                <View style={[styles.pill, { backgroundColor: 'rgba(247,172,43,0.14)', flexDirection: 'row', alignItems: 'center', gap: 5 }]}>
                  <Ionicons name="person-outline" size={13} color={theme.primary} />
                  <Text style={{ color: theme.primary, fontSize: 12, fontWeight: '600' }}>
                    {data?.membership?.coach_name || 'Unassigned'}
                  </Text>
                </View>
                <View style={[styles.pill, { backgroundColor: 'rgba(247,172,43,0.18)', flexDirection: 'row', alignItems: 'center', gap: 4 }]}>
                  <Ionicons name="flame" size={13} color={theme.primary} />
                  <Text style={{ color: theme.primary, fontSize: 12, fontWeight: '700' }}>
                    {data?.stats?.streak_days ?? 0}-Day Streak
                  </Text>
                </View>
                {data?.stats?.checked_in_today ? (
                  <StatusPill label={`In ${data.stats.checked_in_time}`} tone="success" />
                ) : null}
              </View>
            </View>

            {/* Member Quick Shortcuts */}
            <View style={styles.shortcutRow}>
              {[
                { label: 'Workouts', icon: 'barbell-outline' as const, onPress: () => navigation.navigate('Records') },
                { label: 'Log Weight', icon: 'fitness-outline' as const, onPress: () => navigation.navigate('HealthTracker') },
                { label: 'Classes', icon: 'calendar-outline' as const, onPress: () => navigation.navigate('ClassesEvents') },
                { label: 'Notices', icon: 'megaphone-outline' as const, onPress: () => navigation.navigate('NoticeBoard') },
              ].map((sc) => (
                <TouchableOpacity
                  key={sc.label}
                  style={[styles.shortcutTile, { backgroundColor: theme.surface, borderColor: theme.border }]}
                  onPress={() => {
                    hapticTap();
                    sc.onPress();
                  }}
                >
                  <Ionicons name={sc.icon} size={20} color={theme.primary} />
                  <Text style={{ color: theme.textSecondary, fontSize: 11, fontWeight: '600', marginTop: 5 }}>
                    {sc.label}
                  </Text>
                </TouchableOpacity>
              ))}
            </View>

            {/* 14-Day Attendance Activity Strip */}
            {Array.isArray(data?.attendance_strip) && data.attendance_strip.length > 0 ? (
              <View style={[styles.card, { backgroundColor: theme.surface, borderColor: theme.border }]}>
                <View style={[styles.rowBetween, { marginBottom: 12 }]}>
                  <Text style={{ color: theme.text, fontSize: 14, fontWeight: '700' }}>
                    Last 14 Days Activity
                  </Text>
                  <Text style={{ color: theme.primary, fontSize: 12, fontWeight: '600' }}>
                    {data.attendance_strip.filter((d: any) => d.checked_in).length} / 14 days
                  </Text>
                </View>
                <View style={styles.stripRow}>
                  {data.attendance_strip.map((d: any) => (
                    <View key={d.date} style={styles.stripCol}>
                      <Text style={{ color: theme.textMuted, fontSize: 10, marginBottom: 5 }}>
                        {d.day_label}
                      </Text>
                      <View
                        style={[
                          styles.stripDot,
                          {
                            backgroundColor: d.checked_in ? theme.primary : 'rgba(255,255,255,0.06)',
                            borderColor: d.is_today ? theme.text : 'transparent',
                            borderWidth: d.is_today ? 1.5 : 0,
                          },
                        ]}
                      >
                        <Text
                          style={{
                            fontSize: 9.5,
                            fontWeight: '700',
                            color: d.checked_in ? theme.primaryInk : theme.textMuted,
                          }}
                        >
                          {d.day_num}
                        </Text>
                      </View>
                    </View>
                  ))}
                </View>
              </View>
            ) : null}

            <View style={styles.kpiGrid}>
              <KpiBox label="Total Check-Ins" value={String(data?.stats?.total_checkins ?? 0)} theme={theme} />
              <KpiBox label="Current Streak" value={`${data?.stats?.streak_days ?? 0}d`} theme={theme} />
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
            {/* Today's Pulse Hero Card */}
            <View style={[styles.heroCard, { backgroundColor: theme.surface, borderColor: theme.primary }]}>
              <View style={styles.rowBetween}>
                <Text style={[styles.cardEyebrow, { color: theme.primary }]}>TODAY’S PULSE</Text>
                {data?.subscription ? (
                  <StatusPill
                    label={data.subscription.is_expired ? 'Expired' : data.subscription.plan_name}
                    tone={data.subscription.is_expired ? 'danger' : 'warning'}
                  />
                ) : null}
              </View>
              <View style={styles.pulseRow}>
                <View style={styles.pulseCol}>
                  <Text style={{ color: theme.primary, fontSize: 22, fontWeight: '800' }}>
                    {branding.currency_symbol}{data?.stats?.today_income ?? 0}
                  </Text>
                  <Text style={{ color: theme.textMuted, fontSize: 11.5, marginTop: 2 }}>Collected Today</Text>
                </View>
                <View style={[styles.pulseDivider, { backgroundColor: theme.border }]} />
                <TouchableOpacity style={styles.pulseCol} onPress={() => { hapticTap(); navigation.navigate('AttendanceFeed'); }}>
                  <Text style={{ color: theme.text, fontSize: 22, fontWeight: '800' }}>
                    {data?.stats?.today_checkins ?? 0}
                  </Text>
                  <Text style={{ color: theme.textMuted, fontSize: 11.5, marginTop: 2 }}>Check-Ins</Text>
                </TouchableOpacity>
                <View style={[styles.pulseDivider, { backgroundColor: theme.border }]} />
                <TouchableOpacity style={styles.pulseCol} onPress={() => { hapticTap(); navigation.navigate('Records'); }}>
                  <Text style={{ color: theme.text, fontSize: 22, fontWeight: '800' }}>
                    {data?.stats?.total_members ?? 0}
                  </Text>
                  <Text style={{ color: theme.textMuted, fontSize: 11.5, marginTop: 2 }}>Members</Text>
                </TouchableOpacity>
              </View>
            </View>

            {/* Needs Attention Strip */}
            <ScrollView horizontal showsHorizontalScrollIndicator={false} contentContainerStyle={{ gap: 8, marginBottom: 14 }}>
              <TouchableOpacity
                style={[styles.alertChip, { backgroundColor: 'rgba(239,68,68,0.12)', borderColor: 'rgba(239,68,68,0.3)' }]}
                onPress={() => { hapticTap(); navigation.navigate('Records'); }}
              >
                <Ionicons name="alert-circle-outline" size={15} color={theme.danger} />
                <Text style={{ color: theme.danger, fontSize: 12, fontWeight: '700' }}>
                  {data?.stats?.unpaid_invoices_count ?? 0} Unpaid ({branding.currency_symbol}{data?.stats?.unpaid_invoices_total ?? 0})
                </Text>
              </TouchableOpacity>
              <TouchableOpacity
                style={[styles.alertChip, { backgroundColor: 'rgba(247,172,43,0.12)', borderColor: 'rgba(247,172,43,0.35)' }]}
                onPress={() => { hapticTap(); navigation.navigate('CrmPipeline'); }}
              >
                <Ionicons name="funnel-outline" size={15} color={theme.primary} />
                <Text style={{ color: theme.primary, fontSize: 12, fontWeight: '700' }}>
                  {data?.stats?.open_enquiries ?? 0} Open Leads
                </Text>
              </TouchableOpacity>
              <TouchableOpacity
                style={[styles.alertChip, { backgroundColor: 'rgba(96,165,250,0.12)', borderColor: 'rgba(96,165,250,0.3)' }]}
                onPress={() => { hapticTap(); navigation.navigate('Outlets'); }}
              >
                <Ionicons name="business-outline" size={15} color="#60A5FA" />
                <Text style={{ color: '#60A5FA', fontSize: 12, fontWeight: '700' }}>
                  {(data?.outlets || []).length} Outlet(s)
                </Text>
              </TouchableOpacity>
            </ScrollView>

            {/* Owner Quick Actions */}
            <View style={styles.quickActionRow}>
              <TouchableOpacity
                style={[styles.quickBtn, { backgroundColor: theme.primary, flexDirection: 'row', justifyContent: 'center', gap: 6 }]}
                onPress={() => {
                  hapticTap();
                  setMemberModalOpen(true);
                }}
              >
                <Ionicons name="person-add-outline" size={16} color={theme.primaryInk} />
                <Text style={[styles.quickBtnText, { color: theme.primaryInk }]}>Add Member</Text>
              </TouchableOpacity>
              <TouchableOpacity
                style={[styles.quickBtn, { backgroundColor: theme.surface, borderColor: theme.border, borderWidth: 1, flexDirection: 'row', justifyContent: 'center', gap: 6 }]}
                onPress={() => {
                  hapticTap();
                  setEnquiryModalOpen(true);
                }}
              >
                <Ionicons name="call-outline" size={16} color={theme.primary} />
                <Text style={[styles.quickBtnText, { color: theme.text }]}>Log Lead</Text>
              </TouchableOpacity>
            </View>

            <TouchableOpacity
              style={[
                styles.broadcastBar,
                { backgroundColor: theme.surface, borderColor: theme.border },
              ]}
              onPress={() => {
                hapticTap();
                setBroadcastOpen(true);
              }}
            >
              <View style={{ flexDirection: 'row', alignItems: 'center', gap: 10 }}>
                <View style={{ width: 32, height: 32, borderRadius: 9, backgroundColor: 'rgba(247,172,43,0.14)', justifyContent: 'center', alignItems: 'center' }}>
                  <Ionicons name="megaphone-outline" size={17} color={theme.primary} />
                </View>
                <Text style={{ color: theme.text, fontWeight: '700', fontSize: 13.5 }}>
                  Send Push Announcement
                </Text>
              </View>
              <Ionicons name="chevron-forward" size={18} color={theme.textMuted} />
            </TouchableOpacity>

            {/* Expiring Soon Queue + 1-Tap WhatsApp Renewal Reminder */}
            <Text style={[styles.sectionTitle, { color: theme.text }]}>
              Expiring Soon (±7 Days)
            </Text>
            {(data?.expiring_soon || []).length === 0 ? (
              <View style={[styles.card, { backgroundColor: theme.surface, borderColor: theme.border }]}>
                <Text style={{ color: theme.textMuted, fontSize: 13 }}>
                  No memberships expiring in the next 7 days. You’re all caught up!
                </Text>
              </View>
            ) : (
              data.expiring_soon.map((m: any) => {
                const isExpired = m.days_left < 0;
                const badgeText = isExpired
                  ? `Expired ${Math.abs(m.days_left)}d ago`
                  : m.days_left === 0
                  ? 'Expires Today'
                  : `${m.days_left}d left`;
                const handleSendBroadcast = async () => {
    if (!bTitle.trim() || !bMessage.trim()) {
      Alert.alert('Missing Content', 'Please enter an announcement title and message.');
      return;
    }
    setSendingBroadcast(true);
    try {
      const res = await apiRequest<{ message: string }>('/owner/broadcast', {
        method: 'POST',
        body: {
          title: bTitle.trim(),
          message: bMessage.trim(),
          audience: bAudience,
        },
      });
      await hapticSuccess();
      setBroadcastOpen(false);
      setBTitle('');
      setBMessage('');
      Alert.alert('Broadcast Sent', res.message);
    } catch (err: any) {
      await hapticError();
      Alert.alert('Broadcast Failed', err?.message || 'Unable to send push announcement.');
    } finally {
      setSendingBroadcast(false);
    }
  };

  return (
                  <View
                    key={m.id}
                    style={[styles.listRow, { backgroundColor: theme.surface, borderColor: theme.border }]}
                  >
                    <TouchableOpacity
                      style={styles.rowBetween}
                      onPress={() => {
                        hapticTap();
                        navigation.navigate('MemberDetail', { memberId: m.id });
                      }}
                    >
                      <View style={{ flexDirection: 'row', alignItems: 'center', flex: 1, paddingRight: 10 }}>
                        <InitialsAvatar name={m.name} size={38} />
                        <View style={{ marginLeft: 10, flex: 1 }}>
                          <Text style={[styles.rowTitle, { color: theme.text }]}>{m.name}</Text>
                          <Text style={{ color: theme.textSecondary, fontSize: 12 }}>
                            {m.plan} &middot; {m.expiry_date}
                          </Text>
                        </View>
                      </View>
                      <View style={{ flexDirection: 'row', alignItems: 'center', gap: 6 }}>
                        <StatusPill label={badgeText} tone={isExpired ? 'danger' : 'warning'} />
                        <Ionicons name="chevron-forward" size={16} color={theme.textMuted} />
                      </View>
                    </TouchableOpacity>
                    <TouchableOpacity
                      style={[styles.waBtn, { backgroundColor: 'rgba(34,201,133,0.12)', borderColor: theme.success, flexDirection: 'row', justifyContent: 'center', gap: 6 }]}
                      onPress={() =>
                        openWhatsApp(
                          m.phone,
                          `Hi ${m.name}, this is a quick reminder from ${branding.name}. Your ${m.plan} membership ${
                            isExpired ? `expired on ${m.expiry_date}` : `is expiring on ${m.expiry_date}`
                          }. Reply here to renew smoothly!`
                        )
                      }
                    >
                      <Ionicons name="logo-whatsapp" size={15} color={theme.success} />
                      <Text style={{ color: theme.success, fontSize: 12.5, fontWeight: '700' }}>
                        Send Renewal Reminder
                      </Text>
                    </TouchableOpacity>
                  </View>
                );
              })
            )}
          </>
        )}
      </ScrollView>

      {/* Quick Add Member Modal */}
      <Modal visible={memberModalOpen} transparent animationType="slide" onRequestClose={() => setMemberModalOpen(false)}>
        <KeyboardAvoidingView behavior={Platform.OS === 'ios' ? 'padding' : undefined} style={styles.modalOverlay}>
          <View style={[styles.modalSheet, { backgroundColor: theme.surface, borderColor: theme.border }]}>
            <View style={styles.rowBetween}>
              <Text style={[styles.modalTitle, { color: theme.text }]}>Quick Add Member</Text>
              <TouchableOpacity onPress={() => setMemberModalOpen(false)}>
                <Text style={{ color: theme.textMuted, fontSize: 15, fontWeight: '600' }}>Close</Text>
              </TouchableOpacity>
            </View>
            <ScrollView style={{ maxHeight: 420 }} showsVerticalScrollIndicator={false}>
              <Text style={[styles.inputLabel, { color: theme.textSecondary }]}>Full Name *</Text>
              <TextInput
                style={[styles.input, { backgroundColor: theme.bg, borderColor: theme.border, color: theme.text }]}
                placeholder="e.g. Arjun Kumar"
                placeholderTextColor={theme.textMuted}
                value={mName}
                onChangeText={setMName}
              />

              <Text style={[styles.inputLabel, { color: theme.textSecondary }]}>Email *</Text>
              <TextInput
                style={[styles.input, { backgroundColor: theme.bg, borderColor: theme.border, color: theme.text }]}
                placeholder="arjun@example.com"
                placeholderTextColor={theme.textMuted}
                keyboardType="email-address"
                autoCapitalize="none"
                value={mEmail}
                onChangeText={setMEmail}
              />

              <Text style={[styles.inputLabel, { color: theme.textSecondary }]}>WhatsApp / Phone</Text>
              <TextInput
                style={[styles.input, { backgroundColor: theme.bg, borderColor: theme.border, color: theme.text }]}
                placeholder="+91 98765 43210"
                placeholderTextColor={theme.textMuted}
                keyboardType="phone-pad"
                value={mPhone}
                onChangeText={setMPhone}
              />

              <Text style={[styles.inputLabel, { color: theme.textSecondary }]}>Gender</Text>
              <View style={styles.chipRow}>
                {['Male', 'Female', 'Other'].map((g) => (
                  <TouchableOpacity
                    key={g}
                    style={[
                      styles.chip,
                      {
                        backgroundColor: mGender === g ? theme.primary : theme.bg,
                        borderColor: mGender === g ? theme.primary : theme.border,
                      },
                    ]}
                    onPress={() => setMGender(g)}
                  >
                    <Text style={{ color: mGender === g ? theme.primaryInk : theme.textSecondary, fontWeight: '600', fontSize: 12.5 }}>
                      {g}
                    </Text>
                  </TouchableOpacity>
                ))}
              </View>

              {plans.length > 0 ? (
                <>
                  <Text style={[styles.inputLabel, { color: theme.textSecondary }]}>Membership Plan (Optional)</Text>
                  <View style={styles.chipRow}>
                    <TouchableOpacity
                      style={[
                        styles.chip,
                        {
                          backgroundColor: mPlanId === null ? theme.primary : theme.bg,
                          borderColor: mPlanId === null ? theme.primary : theme.border,
                        },
                      ]}
                      onPress={() => setMPlanId(null)}
                    >
                      <Text style={{ color: mPlanId === null ? theme.primaryInk : theme.textSecondary, fontWeight: '600', fontSize: 12 }}>
                        Skip Plan
                      </Text>
                    </TouchableOpacity>
                    {plans.map((p: any) => (
                      <TouchableOpacity
                        key={p.id}
                        style={[
                          styles.chip,
                          {
                            backgroundColor: mPlanId === p.id ? theme.primary : theme.bg,
                            borderColor: mPlanId === p.id ? theme.primary : theme.border,
                          },
                        ]}
                        onPress={() => setMPlanId(p.id)}
                      >
                        <Text style={{ color: mPlanId === p.id ? theme.primaryInk : theme.textSecondary, fontWeight: '600', fontSize: 12 }}>
                          {p.title} ({branding.currency_symbol}{p.amount})
                        </Text>
                      </TouchableOpacity>
                    ))}
                  </View>
                </>
              ) : null}
            </ScrollView>

            <TouchableOpacity
              style={[styles.submitBtn, { backgroundColor: theme.primary, opacity: savingMember ? 0.6 : 1 }]}
              onPress={handleAddMember}
              disabled={savingMember}
            >
              {savingMember ? (
                <ActivityIndicator color={theme.primaryInk} />
              ) : (
                <Text style={[styles.submitText, { color: theme.primaryInk }]}>Save Member</Text>
              )}
            </TouchableOpacity>
          </View>
        </KeyboardAvoidingView>
      </Modal>

      {/* Quick Log Enquiry Modal */}
      <Modal visible={enquiryModalOpen} transparent animationType="slide" onRequestClose={() => setEnquiryModalOpen(false)}>
        <KeyboardAvoidingView behavior={Platform.OS === 'ios' ? 'padding' : undefined} style={styles.modalOverlay}>
          <View style={[styles.modalSheet, { backgroundColor: theme.surface, borderColor: theme.border }]}>
            <View style={styles.rowBetween}>
              <Text style={[styles.modalTitle, { color: theme.text }]}>Log Walk-In / Lead</Text>
              <TouchableOpacity onPress={() => setEnquiryModalOpen(false)}>
                <Text style={{ color: theme.textMuted, fontSize: 15, fontWeight: '600' }}>Close</Text>
              </TouchableOpacity>
            </View>
            <ScrollView style={{ maxHeight: 400 }} showsVerticalScrollIndicator={false}>
              <Text style={[styles.inputLabel, { color: theme.textSecondary }]}>Lead Name *</Text>
              <TextInput
                style={[styles.input, { backgroundColor: theme.bg, borderColor: theme.border, color: theme.text }]}
                placeholder="e.g. Priya Sharma"
                placeholderTextColor={theme.textMuted}
                value={eName}
                onChangeText={setEName}
              />

              <Text style={[styles.inputLabel, { color: theme.textSecondary }]}>Phone Number *</Text>
              <TextInput
                style={[styles.input, { backgroundColor: theme.bg, borderColor: theme.border, color: theme.text }]}
                placeholder="+91 98765 43210"
                placeholderTextColor={theme.textMuted}
                keyboardType="phone-pad"
                value={ePhone}
                onChangeText={setEPhone}
              />

              <Text style={[styles.inputLabel, { color: theme.textSecondary }]}>Email (Optional)</Text>
              <TextInput
                style={[styles.input, { backgroundColor: theme.bg, borderColor: theme.border, color: theme.text }]}
                placeholder="priya@example.com"
                placeholderTextColor={theme.textMuted}
                keyboardType="email-address"
                autoCapitalize="none"
                value={eEmail}
                onChangeText={setEEmail}
              />

              <Text style={[styles.inputLabel, { color: theme.textSecondary }]}>Interest / Subject</Text>
              <TextInput
                style={[styles.input, { backgroundColor: theme.bg, borderColor: theme.border, color: theme.text }]}
                placeholder="Personal Training / Monthly Plan"
                placeholderTextColor={theme.textMuted}
                value={eSubject}
                onChangeText={setESubject}
              />

              <Text style={[styles.inputLabel, { color: theme.textSecondary }]}>Notes</Text>
              <TextInput
                style={[styles.input, { backgroundColor: theme.bg, borderColor: theme.border, color: theme.text, height: 74, textAlignVertical: 'top' }]}
                placeholder="Preferred batch, follow-up date..."
                placeholderTextColor={theme.textMuted}
                multiline
                value={eMessage}
                onChangeText={setEMessage}
              />
            </ScrollView>

            <TouchableOpacity
              style={[styles.submitBtn, { backgroundColor: theme.primary, opacity: savingEnquiry ? 0.6 : 1 }]}
              onPress={handleAddEnquiry}
              disabled={savingEnquiry}
            >
              {savingEnquiry ? (
                <ActivityIndicator color={theme.primaryInk} />
              ) : (
                <Text style={[styles.submitText, { color: theme.primaryInk }]}>Save Enquiry</Text>
              )}
            </TouchableOpacity>
          </View>
        </KeyboardAvoidingView>
      </Modal>

      {/* Owner Push Broadcast Modal */}
      <Modal visible={broadcastOpen} transparent animationType="slide" onRequestClose={() => setBroadcastOpen(false)}>
        <KeyboardAvoidingView behavior={Platform.OS === 'ios' ? 'padding' : undefined} style={styles.modalOverlay}>
          <View style={[styles.modalSheet, { backgroundColor: theme.surface, borderColor: theme.border }]}>
            <View style={styles.rowBetween}>
              <Text style={[styles.modalTitle, { color: theme.text }]}>Push Announcement</Text>
              <TouchableOpacity onPress={() => setBroadcastOpen(false)}>
                <Text style={{ color: theme.textMuted, fontSize: 15, fontWeight: '600' }}>Close</Text>
              </TouchableOpacity>
            </View>

            <Text style={[styles.inputLabel, { color: theme.textSecondary }]}>Target Audience</Text>
            <View style={styles.chipRow}>
              {(
                [
                  ['all', 'All Members'],
                  ['active', 'Active Only'],
                  ['expiring', 'Expiring (±7d)'],
                ] as ['all' | 'active' | 'expiring', string][]
              ).map(([key, label]) => (
                <TouchableOpacity
                  key={key}
                  style={[
                    styles.chip,
                    {
                      backgroundColor: bAudience === key ? theme.primary : theme.bg,
                      borderColor: bAudience === key ? theme.primary : theme.border,
                    },
                  ]}
                  onPress={() => setBAudience(key)}
                >
                  <Text
                    style={{
                      color: bAudience === key ? theme.primaryInk : theme.textSecondary,
                      fontWeight: '600',
                      fontSize: 12.5,
                    }}
                  >
                    {label}
                  </Text>
                </TouchableOpacity>
              ))}
            </View>

            <Text style={[styles.inputLabel, { color: theme.textSecondary }]}>Title *</Text>
            <TextInput
              style={[styles.input, { backgroundColor: theme.bg, borderColor: theme.border, color: theme.text }]}
              placeholder="e.g. Sunday Holiday Notice / Special Offer"
              placeholderTextColor={theme.textMuted}
              value={bTitle}
              onChangeText={setBTitle}
            />

            <Text style={[styles.inputLabel, { color: theme.textSecondary }]}>Message *</Text>
            <TextInput
              style={[
                styles.input,
                { backgroundColor: theme.bg, borderColor: theme.border, color: theme.text, height: 84, textAlignVertical: 'top' },
              ]}
              placeholder="Write your announcement for members..."
              placeholderTextColor={theme.textMuted}
              multiline
              value={bMessage}
              onChangeText={setBMessage}
            />

            <TouchableOpacity
              style={[styles.submitBtn, { backgroundColor: theme.primary, opacity: sendingBroadcast ? 0.6 : 1 }]}
              onPress={handleSendBroadcast}
              disabled={sendingBroadcast}
            >
              {sendingBroadcast ? (
                <ActivityIndicator color={theme.primaryInk} />
              ) : (
                <Text style={[styles.submitText, { color: theme.primaryInk }]}>Send Push Notification</Text>
              )}
            </TouchableOpacity>
          </View>
        </KeyboardAvoidingView>
      </Modal>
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
  header: { flexDirection: 'row', justifyContent: 'space-between', alignItems: 'center', marginBottom: 18 },
  kicker: { fontSize: 11, fontWeight: '700', letterSpacing: 1.2, marginBottom: 3 },
  greeting: { fontSize: 22, fontWeight: '700' },
  logo: { width: 92, height: 34 },
  card: { borderRadius: 14, borderWidth: 1, padding: 15, marginBottom: 16 },
  heroCard: { borderRadius: 16, borderWidth: 1.2, padding: 18, marginBottom: 16 },
  rowBetween: { flexDirection: 'row', justifyContent: 'space-between', alignItems: 'center' },
  cardEyebrow: { fontSize: 11, fontWeight: '700', letterSpacing: 1.2, marginBottom: 6 },
  planTitle: { fontSize: 20, fontWeight: '700', marginBottom: 4 },
  planMeta: { fontSize: 13.5 },
  pillRow: { flexDirection: 'row', flexWrap: 'wrap', gap: 8, marginTop: 14 },
  pill: { paddingHorizontal: 10, paddingVertical: 5, borderRadius: 999 },
  stripRow: { flexDirection: 'row', justifyContent: 'space-between' },
  stripCol: { alignItems: 'center', width: 20 },
  stripDot: { width: 20, height: 20, borderRadius: 6, justifyContent: 'center', alignItems: 'center' },
  pulseRow: { flexDirection: 'row', alignItems: 'center', marginTop: 10 },
  pulseCol: { flex: 1, alignItems: 'center' },
  pulseDivider: { width: 1, height: 32 },
  alertChip: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: 6,
    paddingHorizontal: 12,
    paddingVertical: 8,
    borderRadius: 999,
    borderWidth: 1,
  },
  shortcutRow: { flexDirection: 'row', gap: 8, marginBottom: 16 },
  shortcutTile: {
    flex: 1,
    borderRadius: 14,
    borderWidth: 1,
    paddingVertical: 12,
    alignItems: 'center',
  },
  quickActionRow: { flexDirection: 'row', gap: 10, marginBottom: 10 },
  quickBtn: { flex: 1, paddingVertical: 12, borderRadius: 12, alignItems: 'center' },
  quickBtnText: { fontSize: 14, fontWeight: '700' },
  broadcastBar: {
    flexDirection: 'row',
    justifyContent: 'space-between',
    alignItems: 'center',
    paddingVertical: 12,
    paddingHorizontal: 14,
    borderRadius: 12,
    borderWidth: 1,
    marginBottom: 16,
  },
  kpiGrid: { flexDirection: 'row', flexWrap: 'wrap', gap: 12 },
  kpiCard: { width: '47.5%', borderRadius: 14, borderWidth: 1, padding: 15 },
  kpiVal: { fontSize: 20, fontWeight: '700', marginBottom: 4 },
  kpiLbl: { fontSize: 12 },
  sectionTitle: { fontSize: 16, fontWeight: '700', marginTop: 22, marginBottom: 10 },
  listRow: { borderRadius: 12, borderWidth: 1, padding: 14, marginBottom: 10 },
  rowTitle: { fontSize: 15, fontWeight: '600', marginBottom: 2 },
  badge: { paddingHorizontal: 8, paddingVertical: 4, borderRadius: 8 },
  waBtn: { marginTop: 10, paddingVertical: 9, paddingHorizontal: 12, borderRadius: 9, borderWidth: 1, alignItems: 'center' },
  modalOverlay: { flex: 1, backgroundColor: 'rgba(0,0,0,0.68)', justifyContent: 'flex-end' },
  modalSheet: { borderTopLeftRadius: 22, borderTopRightRadius: 22, borderWidth: 1, padding: 20, paddingBottom: 32 },
  modalTitle: { fontSize: 18, fontWeight: '700', marginBottom: 14 },
  inputLabel: { fontSize: 12.5, fontWeight: '600', marginTop: 10, marginBottom: 5 },
  input: { borderWidth: 1, borderRadius: 10, paddingHorizontal: 13, paddingVertical: 10, fontSize: 14.5 },
  chipRow: { flexDirection: 'row', flexWrap: 'wrap', gap: 8, marginTop: 4 },
  chip: { paddingHorizontal: 12, paddingVertical: 7, borderRadius: 999, borderWidth: 1 },
  submitBtn: { borderRadius: 12, paddingVertical: 14, alignItems: 'center', marginTop: 18 },
  submitText: { fontSize: 15, fontWeight: '700' },
  fab: {
    position: 'absolute',
    right: 20,
    bottom: 20,
    width: 56,
    height: 56,
    borderRadius: 28,
    justifyContent: 'center',
    alignItems: 'center',
    shadowColor: '#000',
    shadowOpacity: 0.35,
    shadowRadius: 8,
    elevation: 8,
  },
  fabRow: {
    flexDirection: 'row',
    justifyContent: 'space-between',
    alignItems: 'center',
    paddingVertical: 13,
    borderBottomWidth: 1,
  },
});
