import React, { useCallback, useEffect, useState } from 'react';
import {
  ActivityIndicator,
  Alert,
  KeyboardAvoidingView,
  Linking,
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
import { useFocusEffect, useNavigation } from '@react-navigation/native';
import { Ionicons } from '@expo/vector-icons';
import { apiRequest } from '../api/client';
import { DashboardSkeleton } from '../components/SkeletonCard';
import { InitialsAvatar } from '../components/UiPrimitives';
import { useAuth } from '../context/AuthContext';
import { useToast } from '../context/ToastContext';
import { loadCachedPass, saveCachedPass } from '../utils/nativeFeatures';
import { hapticError, hapticSuccess, hapticTap, openWhatsApp } from '../utils/whatsapp';

export default function DashboardScreen() {
  const { user, branding, theme, offlineMode, subscriptionAccess } = useAuth();
  const { showToast } = useToast();
  const navigation = useNavigation<any>();
  const [data, setData] = useState<any>(null);
  const [plans, setPlans] = useState<any[]>([]);
  const [loading, setLoading] = useState(true);
  const [refreshing, setRefreshing] = useState(false);
  const [error, setError] = useState<string | null>(null);
  const [usingCache, setUsingCache] = useState(false);

  // Top-right "+" Quick Action Sheet (Apple-style action sheet)
  const [quickSheetOpen, setQuickSheetOpen] = useState(false);

  // Push Broadcast modal state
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

  const todayLabel = new Date().toLocaleDateString('en-US', {
    weekday: 'long',
    month: 'short',
    day: 'numeric',
  });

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
        setError(err?.message || 'Unable to load summary.');
      }
    } finally {
      setLoading(false);
      setRefreshing(false);
    }
  }, [isOwnerOrStaff]);

  useFocusEffect(
    useCallback(() => {
      load();
    }, [load])
  );

  const handleAddMember = async () => {
    if (!mName.trim() || !mEmail.trim()) {
      showToast('Enter member name and email.', 'error');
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
      showToast('Member added (password: 123456).');
      load();
    } catch (err: any) {
      await hapticError();
      showToast(err?.message || 'Could not add member.', 'error');
    } finally {
      setSavingMember(false);
    }
  };

  const handleAddEnquiry = async () => {
    if (!eName.trim() || !ePhone.trim()) {
      showToast('Enter lead name and phone.', 'error');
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
      showToast('Enquiry logged.');
      load();
    } catch (err: any) {
      await hapticError();
      showToast(err?.message || 'Could not save enquiry.', 'error');
    } finally {
      setSavingEnquiry(false);
    }
  };

  const handleSendBroadcast = async () => {
    if (!bTitle.trim() || !bMessage.trim()) {
      showToast('Enter a title and message.', 'error');
      return;
    }
    setSendingBroadcast(true);
    try {
      const res = await apiRequest<{ message: string }>('/owner/broadcast', {
        method: 'POST',
        body: { title: bTitle.trim(), message: bMessage.trim(), audience: bAudience },
      });
      await hapticSuccess();
      setBroadcastOpen(false);
      setBTitle('');
      setBMessage('');
      Alert.alert('Announcement Sent', res.message);
    } catch (err: any) {
      await hapticError();
      showToast(err?.message || 'Unable to send push announcement.', 'error');
    } finally {
      setSendingBroadcast(false);
    }
  };

  return (
    <SafeAreaView style={[styles.safe, { backgroundColor: theme.bg }]}>
      <ScrollView
        contentContainerStyle={styles.scroll}
        showsVerticalScrollIndicator={false}
        refreshControl={
          <RefreshControl
            refreshing={refreshing}
            onRefresh={() => {
              setRefreshing(true);
              load();
            }}
            tintColor={theme.textSecondary}
          />
        }
      >
        {/* Minimal Bengrid Header */}
        <View style={styles.header}>
          <View>
            <Text style={[styles.dateText, { color: theme.primary }]}>
              {branding.name.toUpperCase()}
            </Text>
            <Text style={[styles.largeTitle, { color: theme.text }]}>
              {user?.name?.split(' ')[0] || 'Dashboard'}
            </Text>
          </View>
          <View style={styles.headerRight}>
            <TouchableOpacity
              style={[styles.iconCircle, { backgroundColor: theme.surface }]}
              onPress={() => {
                hapticTap();
                navigation.navigate('Notifications');
              }}
            >
              <Ionicons name="notifications-outline" size={20} color={theme.text} />
              {(data?.unread_notifications ?? 0) > 0 ? (
                <View
                  style={{
                    position: 'absolute',
                    top: 6,
                    right: 7,
                    width: 8,
                    height: 8,
                    borderRadius: 4,
                    backgroundColor: theme.primary,
                  }}
                />
              ) : null}
            </TouchableOpacity>
            {isOwnerOrStaff ? (
              <TouchableOpacity
                style={[styles.iconCircle, { backgroundColor: theme.surface }]}
                onPress={() => {
                  hapticTap();
                  setQuickSheetOpen(true);
                }}
              >
                <Ionicons name="add" size={22} color={theme.primary} />
              </TouchableOpacity>
            ) : null}
            <TouchableOpacity
              onPress={() => {
                hapticTap();
                navigation.navigate(isOwnerOrStaff ? 'ProfileScreen' : 'Profile');
              }}
            >
              <InitialsAvatar name={user?.name} size={36} />
            </TouchableOpacity>
          </View>
        </View>

        {subscriptionAccess?.is_grace ? (
          <View style={[styles.appleCard, { backgroundColor: 'rgba(239,90,90,0.14)', padding: 14, marginBottom: 16 }]}>
            <Text style={{ color: theme.danger, fontSize: 13.5, fontWeight: '700', marginBottom: 3 }}>
              Read-Only Grace Period ({subscriptionAccess.grace_days_left}d left)
            </Text>
            <Text style={{ color: theme.textSecondary, fontSize: 12.5, lineHeight: 18 }}>
              Invoices, payments, check-ins, and edits are paused until your plan is renewed.
            </Text>
            {isOwnerOrStaff ? (
              <TouchableOpacity
                style={{ marginTop: 10, alignSelf: 'flex-start', backgroundColor: theme.primary, paddingHorizontal: 12, paddingVertical: 6, borderRadius: 8 }}
                onPress={() => Linking.openURL('https://bengrid.grekam.in/subscriptions')}
              >
                <Text style={{ color: theme.primaryInk, fontSize: 12.5, fontWeight: '700' }}>Renew Now</Text>
              </TouchableOpacity>
            ) : null}
          </View>
        ) : null}

        {offlineMode || usingCache ? (
          <View style={[styles.appleCard, { backgroundColor: theme.surface, padding: 12, marginBottom: 16 }]}>
            <Text style={{ color: theme.warning, fontSize: 13.5, fontWeight: '500' }}>
              Offline — showing saved pass. Pull down to refresh.
            </Text>
          </View>
        ) : null}

        {loading ? (
          <DashboardSkeleton theme={theme} />
        ) : error ? (
          <View style={[styles.appleCard, { backgroundColor: theme.surface, padding: 16 }]}>
            <Text style={{ color: theme.danger, fontSize: 15 }}>{error}</Text>
          </View>
        ) : role === 'member' ? (
          <>
            {/* Apple Wallet style Membership Card */}
            <View style={[styles.appleCard, { backgroundColor: theme.surface, padding: 18, marginBottom: 20 }]}>
              <View style={styles.rowBetween}>
                <Text style={{ color: theme.textSecondary, fontSize: 13, fontWeight: '500' }}>
                  {branding.name}
                </Text>
                {data?.membership?.member_code ? (
                  <Text style={{ color: theme.textMuted, fontSize: 13, fontVariant: ['tabular-nums'] }}>
                    {data.membership.member_code}
                  </Text>
                ) : null}
              </View>
              <Text style={[styles.walletTitle, { color: theme.text }]}>
                {data?.membership?.plan_name || 'No Active Plan'}
              </Text>
              <Text style={{ color: theme.textSecondary, fontSize: 14, marginTop: 2 }}>
                {data?.membership?.days_left !== null && data?.membership?.days_left !== undefined
                  ? data.membership.days_left >= 0
                    ? `${data.membership.days_left} days remaining · Expires ${data.membership.expiry_date}`
                    : `Expired on ${data.membership.expiry_date}`
                  : 'Contact front desk to activate a plan'}
              </Text>

              <View style={[styles.fullDivider, { backgroundColor: theme.border, marginVertical: 14 }]} />

              <View style={styles.rowBetween}>
                <View>
                  <Text style={{ color: theme.textMuted, fontSize: 11.5 }}>Coach</Text>
                  <Text style={{ color: theme.text, fontSize: 14.5, fontWeight: '500', marginTop: 2 }}>
                    {data?.membership?.coach_name || 'Unassigned'}
                  </Text>
                </View>
                <View style={{ alignItems: 'flex-end' }}>
                  <Text style={{ color: theme.textMuted, fontSize: 11.5 }}>Streak</Text>
                  <Text style={{ color: theme.primary, fontSize: 14.5, fontWeight: '600', marginTop: 2, fontVariant: ['tabular-nums'] }}>
                    {data?.stats?.streak_days ?? 0} days
                  </Text>
                </View>
              </View>
            </View>

            {/* 14-Day Activity Card */}
            {Array.isArray(data?.attendance_strip) && data.attendance_strip.length > 0 ? (
              <>
                <Text style={[styles.sectionTitle, { color: theme.text }]}>Activity</Text>
                <View style={[styles.appleCard, { backgroundColor: theme.surface, padding: 16, marginBottom: 20 }]}>
                  <View style={[styles.rowBetween, { marginBottom: 14 }]}>
                    <Text style={{ color: theme.textSecondary, fontSize: 13.5 }}>Last 14 Days</Text>
                    <Text style={{ color: theme.text, fontSize: 14, fontWeight: '600', fontVariant: ['tabular-nums'] }}>
                      {data.attendance_strip.filter((d: any) => d.checked_in).length} / 14
                    </Text>
                  </View>
                  <View style={styles.stripRow}>
                    {data.attendance_strip.map((d: any) => (
                      <View key={d.date} style={styles.stripCol}>
                        <Text style={{ color: theme.textMuted, fontSize: 10, marginBottom: 6 }}>
                          {d.day_label}
                        </Text>
                        <View
                          style={[
                            styles.stripDot,
                            {
                              backgroundColor: d.checked_in ? theme.primary : '#2C2C2E',
                            },
                          ]}
                        >
                          <Text
                            style={{
                              fontSize: 9.5,
                              fontWeight: '600',
                              color: d.checked_in ? '#000000' : theme.textMuted,
                            }}
                          >
                            {d.day_num}
                          </Text>
                        </View>
                      </View>
                    ))}
                  </View>
                </View>
              </>
            ) : null}

            {/* Clean Apple Health Inset Grouped Shortcuts */}
            <Text style={[styles.sectionTitle, { color: theme.text }]}>Shortcuts</Text>
            <View style={[styles.appleCard, { backgroundColor: theme.surface }]}>
              {[
                { label: 'Workouts & Nutrition', icon: 'barbell' as const, bg: '#FF9F0A', onPress: () => navigation.navigate('Records', { initialTab: 'workouts' }) },
                { label: 'Body Measurements', icon: 'heart' as const, bg: '#FF375F', onPress: () => navigation.navigate('HealthTracker') },
                { label: 'Classes & Events', icon: 'calendar' as const, bg: '#BF5AF2', onPress: () => navigation.navigate('ClassesEvents') },
                { label: 'Notices', icon: 'megaphone' as const, bg: '#0A84FF', onPress: () => navigation.navigate('NoticeBoard') },
              ].map((item, idx, arr) => (
                <View key={item.label}>
                  <TouchableOpacity
                    activeOpacity={0.65}
                    style={styles.listRow}
                    onPress={() => {
                      hapticTap();
                      item.onPress();
                    }}
                  >
                    <View style={[styles.squircle, { backgroundColor: theme.surfaceElevated }]}>
                      <Ionicons name={item.icon} size={16} color={theme.primary} />
                    </View>
                    <Text style={[styles.rowLabel, { color: theme.text }]}>{item.label}</Text>
                    <Ionicons name="chevron-forward" size={17} color={theme.textMuted} />
                  </TouchableOpacity>
                  {idx < arr.length - 1 ? <View style={[styles.insetDivider, { backgroundColor: theme.border }]} /> : null}
                </View>
              ))}
            </View>
          </>
        ) : role === 'coach' ? (
          <>
            <View style={[styles.appleCard, { backgroundColor: theme.surface, padding: 16, marginBottom: 20 }]}>
              <View style={styles.metricRow}>
                <View style={styles.metricCol}>
                  <Text style={[styles.metricValue, { color: theme.text }]}>{data?.stats?.assigned_members ?? 0}</Text>
                  <Text style={[styles.metricLabel, { color: theme.textSecondary }]}>Members</Text>
                </View>
                <View style={[styles.vertDivider, { backgroundColor: theme.border }]} />
                <View style={styles.metricCol}>
                  <Text style={[styles.metricValue, { color: theme.text }]}>{data?.stats?.assigned_classes ?? 0}</Text>
                  <Text style={[styles.metricLabel, { color: theme.textSecondary }]}>Classes</Text>
                </View>
                <View style={[styles.vertDivider, { backgroundColor: theme.border }]} />
                <View style={styles.metricCol}>
                  <Text style={[styles.metricValue, { color: theme.primary }]}>{data?.stats?.today_checkins ?? 0}</Text>
                  <Text style={[styles.metricLabel, { color: theme.textSecondary }]}>Check-Ins</Text>
                </View>
              </View>
            </View>

            <Text style={[styles.sectionTitle, { color: theme.text }]}>Assigned Classes</Text>
            <View style={[styles.appleCard, { backgroundColor: theme.surface, marginBottom: 22 }]}>
              {(data?.classes || []).length === 0 ? (
                <Text style={{ color: theme.textSecondary, padding: 16 }}>No classes assigned yet.</Text>
              ) : (
                data.classes.map((c: any, idx: number) => (
                  <View key={c.id}>
                    <View style={styles.listRow}>
                      <Text style={[styles.rowLabel, { color: theme.text }]}>{c.title}</Text>
                      <Text style={{ color: theme.textSecondary, fontSize: 13 }}>{c.notes || 'Scheduled'}</Text>
                    </View>
                    {idx < data.classes.length - 1 ? <View style={[styles.plainDivider, { backgroundColor: theme.border }]} /> : null}
                  </View>
                ))
              )}
            </View>

            <Text style={[styles.sectionTitle, { color: theme.text }]}>Assigned Members</Text>
            <View style={[styles.appleCard, { backgroundColor: theme.surface }]}>
              {(data?.members || []).length === 0 ? (
                <Text style={{ color: theme.textSecondary, padding: 16 }}>No members assigned yet.</Text>
              ) : (
                data.members.map((m: any, idx: number) => (
                  <View key={m.id}>
                    <TouchableOpacity
                      style={styles.listRow}
                      onPress={() => {
                        hapticTap();
                        navigation.navigate('MemberDetail', { memberId: m.id });
                      }}
                    >
                      <InitialsAvatar name={m.name} size={36} />
                      <View style={{ flex: 1, marginLeft: 12 }}>
                        <Text style={{ color: theme.text, fontSize: 15.5, fontWeight: '500' }}>{m.name}</Text>
                        <Text style={{ color: theme.textSecondary, fontSize: 12.5 }}>{m.phone_number || m.email}</Text>
                      </View>
                      <Ionicons name="chevron-forward" size={16} color={theme.textMuted} />
                    </TouchableOpacity>
                    {idx < data.members.length - 1 ? (
                      <View style={[styles.insetDivider, { backgroundColor: theme.border, marginLeft: 62 }]} />
                    ) : null}
                  </View>
                ))
              )}
            </View>
          </>
        ) : (
          <>
            {/* Owner Today Metrics Card (Clean Apple Numbers, Zero Colored Borders) */}
            <View style={[styles.appleCard, { backgroundColor: theme.surface, paddingVertical: 18, paddingHorizontal: 14, marginBottom: 22 }]}>
              <View style={styles.metricRow}>
                <View style={styles.metricCol}>
                  <Text style={[styles.metricValue, { color: theme.primary }]}>
                    {branding.currency_symbol}{data?.stats?.today_income ?? 0}
                  </Text>
                  <Text style={[styles.metricLabel, { color: theme.textSecondary }]}>Collected</Text>
                </View>
                <View style={[styles.vertDivider, { backgroundColor: theme.border }]} />
                <TouchableOpacity
                  style={styles.metricCol}
                  onPress={() => { hapticTap(); navigation.navigate('AttendanceFeed'); }}
                >
                  <Text style={[styles.metricValue, { color: theme.text }]}>
                    {data?.stats?.today_checkins ?? 0}
                  </Text>
                  <Text style={[styles.metricLabel, { color: theme.textSecondary }]}>Check-Ins</Text>
                </TouchableOpacity>
                <View style={[styles.vertDivider, { backgroundColor: theme.border }]} />
                <TouchableOpacity
                  style={styles.metricCol}
                  onPress={() => { hapticTap(); navigation.navigate('Records'); }}
                >
                  <Text style={[styles.metricValue, { color: theme.text }]}>
                    {data?.stats?.total_members ?? 0}
                  </Text>
                  <Text style={[styles.metricLabel, { color: theme.textSecondary }]}>Members</Text>
                </TouchableOpacity>
              </View>
            </View>

            {/* Highlights (Apple Health style inset grouped list) */}
            <Text style={[styles.sectionTitle, { color: theme.text }]}>Highlights</Text>
            <View style={[styles.appleCard, { backgroundColor: theme.surface, marginBottom: 24 }]}>
              {[
                {
                  label: 'Unpaid Invoices',
                  value: `${data?.stats?.unpaid_invoices_count ?? 0} (${branding.currency_symbol}${data?.stats?.unpaid_invoices_total ?? 0})`,
                  valueColor: (data?.stats?.unpaid_invoices_count ?? 0) > 0 ? theme.danger : theme.textSecondary,
                  icon: 'receipt' as const,
                  bg: '#FF453A',
                  onPress: () => navigation.navigate('Records', { initialTab: 'invoices' }),
                },
                {
                  label: 'Open Enquiries',
                  value: String(data?.stats?.open_enquiries ?? 0),
                  valueColor: theme.textSecondary,
                  icon: 'funnel' as const,
                  bg: '#0A84FF',
                  onPress: () => navigation.navigate('CrmPipeline'),
                },
                {
                  label: 'Outlets',
                  value: String((data?.outlets || []).length),
                  valueColor: theme.textSecondary,
                  icon: 'business' as const,
                  bg: '#5E5CE6',
                  onPress: () => navigation.navigate('Outlets'),
                },
                {
                  label: 'Send Push Announcement',
                  value: '',
                  valueColor: theme.textSecondary,
                  icon: 'megaphone' as const,
                  bg: '#FF9F0A',
                  onPress: () => setBroadcastOpen(true),
                },
              ].map((item, idx, arr) => (
                <View key={item.label}>
                  <TouchableOpacity
                    activeOpacity={0.65}
                    style={styles.listRow}
                    onPress={() => {
                      hapticTap();
                      item.onPress();
                    }}
                  >
                    <View style={[styles.squircle, { backgroundColor: theme.surfaceElevated }]}>
                      <Ionicons name={item.icon} size={16} color={theme.primary} />
                    </View>
                    <Text style={[styles.rowLabel, { color: theme.text }]}>{item.label}</Text>
                    {item.value ? (
                      <Text style={{ color: item.valueColor, fontSize: 15, marginRight: 6, fontVariant: ['tabular-nums'] }}>
                        {item.value}
                      </Text>
                    ) : null}
                    <Ionicons name="chevron-forward" size={17} color={theme.textMuted} />
                  </TouchableOpacity>
                  {idx < arr.length - 1 ? <View style={[styles.insetDivider, { backgroundColor: theme.border }]} /> : null}
                </View>
              ))}
            </View>

            {/* Expiring Soon (Apple Inset Grouped List) */}
            <Text style={[styles.sectionTitle, { color: theme.text }]}>Expiring Soon</Text>
            {(data?.expiring_soon || []).length === 0 ? (
              <View style={[styles.appleCard, { backgroundColor: theme.surface, padding: 16 }]}>
                <Text style={{ color: theme.textSecondary, fontSize: 15 }}>
                  No memberships expiring in the next 7 days.
                </Text>
              </View>
            ) : (
              <View style={[styles.appleCard, { backgroundColor: theme.surface }]}>
                {data.expiring_soon.map((m: any, idx: number) => {
                  const isExpired = m.days_left < 0;
                  const statusText = isExpired
                    ? `${Math.abs(m.days_left)}d ago`
                    : m.days_left === 0
                    ? 'Today'
                    : `${m.days_left}d left`;
                  return (
                    <View key={m.id}>
                      <View style={styles.expRow}>
                        <TouchableOpacity
                          activeOpacity={0.65}
                          style={{ flexDirection: 'row', alignItems: 'center', flex: 1 }}
                          onPress={() => {
                            hapticTap();
                            navigation.navigate('MemberDetail', { memberId: m.id });
                          }}
                        >
                          <InitialsAvatar name={m.name} size={38} />
                          <View style={{ marginLeft: 12, flex: 1 }}>
                            <Text style={{ color: theme.text, fontSize: 16, fontWeight: '500' }} numberOfLines={1}>
                              {m.name}
                            </Text>
                            <Text style={{ color: theme.textSecondary, fontSize: 13 }} numberOfLines={1}>
                              {m.plan} &middot;{' '}
                              <Text style={{ color: isExpired ? theme.danger : theme.warning }}>{statusText}</Text>
                            </Text>
                          </View>
                        </TouchableOpacity>
                        {m.phone ? (
                          <TouchableOpacity
                            style={styles.waIconBtn}
                            onPress={() =>
                              openWhatsApp(
                                m.phone,
                                `Hi ${m.name}, this is a quick reminder from ${branding.name}. Your ${m.plan} membership ${
                                  isExpired ? `expired on ${m.expiry_date}` : `is expiring on ${m.expiry_date}`
                                }. Reply here to renew!`
                              )
                            }
                          >
                            <Ionicons name="logo-whatsapp" size={20} color={theme.success} />
                          </TouchableOpacity>
                        ) : null}
                        <Ionicons name="chevron-forward" size={17} color={theme.textMuted} />
                      </View>
                      {idx < data.expiring_soon.length - 1 ? (
                        <View style={[styles.insetDivider, { backgroundColor: theme.border, marginLeft: 64 }]} />
                      ) : null}
                    </View>
                  );
                })}
              </View>
            )}
          </>
        )}
      </ScrollView>

      {/* Apple-style Top-Right "+" Quick Action Sheet */}
      <Modal visible={quickSheetOpen} transparent animationType="fade" onRequestClose={() => setQuickSheetOpen(false)}>
        <TouchableOpacity style={styles.modalOverlay} activeOpacity={1} onPress={() => setQuickSheetOpen(false)}>
          <View style={[styles.sheet, { backgroundColor: theme.surface }]}>
            <View style={styles.grabber} />
            <Text style={[styles.sheetHeading, { color: theme.text }]}>New</Text>
            {[
              { label: 'Member', icon: 'person-add' as const, bg: '#0A84FF', action: () => { setQuickSheetOpen(false); setMemberModalOpen(true); } },
              { label: 'Enquiry / Lead', icon: 'call' as const, bg: '#30D158', action: () => { setQuickSheetOpen(false); setEnquiryModalOpen(true); } },
              { label: 'Manual Check-In', icon: 'checkmark' as const, bg: '#30D158', action: () => { setQuickSheetOpen(false); navigation.navigate('AttendanceFeed'); } },
              { label: 'Expense', icon: 'wallet' as const, bg: '#FF453A', action: () => { setQuickSheetOpen(false); navigation.navigate('Expenses'); } },
              { label: 'Workout Plan', icon: 'barbell' as const, bg: '#FF9F0A', action: () => { setQuickSheetOpen(false); navigation.navigate('WorkoutBuilder'); } },
              { label: 'Diet Plan', icon: 'nutrition' as const, bg: '#30D158', action: () => { setQuickSheetOpen(false); navigation.navigate('DietBuilder'); } },
              { label: 'Scan Outlet QR', icon: 'qr-code' as const, bg: '#636366', action: () => { setQuickSheetOpen(false); navigation.navigate('QrScanner'); } },
            ].map((item, idx, arr) => (
              <View key={item.label}>
                <TouchableOpacity style={styles.listRow} onPress={() => { hapticTap(); item.action(); }}>
                  <View style={[styles.squircle, { backgroundColor: theme.surfaceElevated }]}>
                    <Ionicons name={item.icon} size={16} color={theme.primary} />
                  </View>
                  <Text style={[styles.rowLabel, { color: theme.text }]}>{item.label}</Text>
                  <Ionicons name="chevron-forward" size={17} color={theme.textMuted} />
                </TouchableOpacity>
                {idx < arr.length - 1 ? <View style={[styles.insetDivider, { backgroundColor: theme.border }]} /> : null}
              </View>
            ))}
          </View>
        </TouchableOpacity>
      </Modal>

      {/* Quick Add Member Sheet */}
      <Modal visible={memberModalOpen} transparent animationType="slide" onRequestClose={() => setMemberModalOpen(false)}>
        <KeyboardAvoidingView behavior={Platform.OS === 'ios' ? 'padding' : undefined} style={styles.modalOverlay}>
          <View style={[styles.sheet, { backgroundColor: theme.surface }]}>
            <View style={styles.sheetBar}>
              <TouchableOpacity onPress={() => setMemberModalOpen(false)}>
                <Text style={{ color: theme.info, fontSize: 16 }}>Cancel</Text>
              </TouchableOpacity>
              <Text style={{ color: theme.text, fontSize: 17, fontWeight: '600' }}>New Member</Text>
              <TouchableOpacity onPress={handleAddMember} disabled={savingMember}>
                <Text style={{ color: theme.primary, fontSize: 16, fontWeight: '600' }}>
                  {savingMember ? 'Saving' : 'Add'}
                </Text>
              </TouchableOpacity>
            </View>
            <ScrollView style={{ maxHeight: 420 }} showsVerticalScrollIndicator={false}>
              <Text style={[styles.inputLabel, { color: theme.textSecondary }]}>Full Name</Text>
              <TextInput style={[styles.input, { backgroundColor: theme.surfaceElevated, color: theme.text }]} placeholder="Arjun Kumar" placeholderTextColor={theme.textMuted} value={mName} onChangeText={setMName} />
              <Text style={[styles.inputLabel, { color: theme.textSecondary }]}>Email</Text>
              <TextInput style={[styles.input, { backgroundColor: theme.surfaceElevated, color: theme.text }]} placeholder="arjun@example.com" placeholderTextColor={theme.textMuted} keyboardType="email-address" autoCapitalize="none" value={mEmail} onChangeText={setMEmail} />
              <Text style={[styles.inputLabel, { color: theme.textSecondary }]}>Phone</Text>
              <TextInput style={[styles.input, { backgroundColor: theme.surfaceElevated, color: theme.text }]} placeholder="+91 98765 43210" placeholderTextColor={theme.textMuted} keyboardType="phone-pad" value={mPhone} onChangeText={setMPhone} />
              <Text style={[styles.inputLabel, { color: theme.textSecondary }]}>Gender</Text>
              <View style={styles.segTrack}>
                {['Male', 'Female', 'Other'].map((g) => (
                  <TouchableOpacity key={g} style={[styles.segThumb, mGender === g && { backgroundColor: '#3A3A3C' }]} onPress={() => setMGender(g)}>
                    <Text style={{ color: mGender === g ? '#FFF' : theme.textSecondary, fontWeight: '500', fontSize: 13.5 }}>{g}</Text>
                  </TouchableOpacity>
                ))}
              </View>
              {plans.length > 0 ? (
                <>
                  <Text style={[styles.inputLabel, { color: theme.textSecondary }]}>Plan (Optional)</Text>
                  <View style={styles.chipRow}>
                    <TouchableOpacity style={[styles.chip, { backgroundColor: mPlanId === null ? '#3A3A3C' : theme.surfaceElevated }]} onPress={() => setMPlanId(null)}>
                      <Text style={{ color: mPlanId === null ? '#FFF' : theme.textSecondary, fontSize: 13 }}>None</Text>
                    </TouchableOpacity>
                    {plans.map((p: any) => (
                      <TouchableOpacity key={p.id} style={[styles.chip, { backgroundColor: mPlanId === p.id ? theme.primary : theme.surfaceElevated }]} onPress={() => setMPlanId(p.id)}>
                        <Text style={{ color: mPlanId === p.id ? '#000' : theme.textSecondary, fontSize: 13, fontWeight: mPlanId === p.id ? '600' : '400' }}>
                          {p.title} ({branding.currency_symbol}{p.amount})
                        </Text>
                      </TouchableOpacity>
                    ))}
                  </View>
                </>
              ) : null}
            </ScrollView>
          </View>
        </KeyboardAvoidingView>
      </Modal>

      {/* Quick Log Enquiry Sheet */}
      <Modal visible={enquiryModalOpen} transparent animationType="slide" onRequestClose={() => setEnquiryModalOpen(false)}>
        <KeyboardAvoidingView behavior={Platform.OS === 'ios' ? 'padding' : undefined} style={styles.modalOverlay}>
          <View style={[styles.sheet, { backgroundColor: theme.surface }]}>
            <View style={styles.sheetBar}>
              <TouchableOpacity onPress={() => setEnquiryModalOpen(false)}>
                <Text style={{ color: theme.info, fontSize: 16 }}>Cancel</Text>
              </TouchableOpacity>
              <Text style={{ color: theme.text, fontSize: 17, fontWeight: '600' }}>New Lead</Text>
              <TouchableOpacity onPress={handleAddEnquiry} disabled={savingEnquiry}>
                <Text style={{ color: theme.primary, fontSize: 16, fontWeight: '600' }}>
                  {savingEnquiry ? 'Saving' : 'Save'}
                </Text>
              </TouchableOpacity>
            </View>
            <ScrollView style={{ maxHeight: 400 }} showsVerticalScrollIndicator={false}>
              <Text style={[styles.inputLabel, { color: theme.textSecondary }]}>Name</Text>
              <TextInput style={[styles.input, { backgroundColor: theme.surfaceElevated, color: theme.text }]} placeholder="Priya Sharma" placeholderTextColor={theme.textMuted} value={eName} onChangeText={setEName} />
              <Text style={[styles.inputLabel, { color: theme.textSecondary }]}>Phone</Text>
              <TextInput style={[styles.input, { backgroundColor: theme.surfaceElevated, color: theme.text }]} placeholder="+91 98765 43210" placeholderTextColor={theme.textMuted} keyboardType="phone-pad" value={ePhone} onChangeText={setEPhone} />
              <Text style={[styles.inputLabel, { color: theme.textSecondary }]}>Email (Optional)</Text>
              <TextInput style={[styles.input, { backgroundColor: theme.surfaceElevated, color: theme.text }]} placeholder="priya@example.com" placeholderTextColor={theme.textMuted} keyboardType="email-address" autoCapitalize="none" value={eEmail} onChangeText={setEEmail} />
              <Text style={[styles.inputLabel, { color: theme.textSecondary }]}>Interest</Text>
              <TextInput style={[styles.input, { backgroundColor: theme.surfaceElevated, color: theme.text }]} value={eSubject} onChangeText={setESubject} />
              <Text style={[styles.inputLabel, { color: theme.textSecondary }]}>Notes</Text>
              <TextInput style={[styles.input, { backgroundColor: theme.surfaceElevated, color: theme.text, height: 74, textAlignVertical: 'top' }]} multiline value={eMessage} onChangeText={setEMessage} />
            </ScrollView>
          </View>
        </KeyboardAvoidingView>
      </Modal>

      {/* Push Announcement Sheet */}
      <Modal visible={broadcastOpen} transparent animationType="slide" onRequestClose={() => setBroadcastOpen(false)}>
        <KeyboardAvoidingView behavior={Platform.OS === 'ios' ? 'padding' : undefined} style={styles.modalOverlay}>
          <View style={[styles.sheet, { backgroundColor: theme.surface }]}>
            <View style={styles.sheetBar}>
              <TouchableOpacity onPress={() => setBroadcastOpen(false)}>
                <Text style={{ color: theme.info, fontSize: 16 }}>Cancel</Text>
              </TouchableOpacity>
              <Text style={{ color: theme.text, fontSize: 17, fontWeight: '600' }}>Announcement</Text>
              <TouchableOpacity onPress={handleSendBroadcast} disabled={sendingBroadcast}>
                {sendingBroadcast ? (
                  <ActivityIndicator size="small" color={theme.primary} />
                ) : (
                  <Text style={{ color: theme.primary, fontSize: 16, fontWeight: '600' }}>Send</Text>
                )}
              </TouchableOpacity>
            </View>
            <Text style={[styles.inputLabel, { color: theme.textSecondary }]}>Audience</Text>
            <View style={styles.segTrack}>
              {(
                [
                  ['all', 'All'],
                  ['active', 'Active'],
                  ['expiring', 'Expiring'],
                ] as const
              ).map(([key, label]) => (
                <TouchableOpacity
                  key={key}
                  style={[styles.segThumb, bAudience === key && { backgroundColor: '#3A3A3C' }]}
                  onPress={() => setBAudience(key)}
                >
                  <Text style={{ color: bAudience === key ? '#FFF' : theme.textSecondary, fontWeight: '500', fontSize: 13.5 }}>
                    {label}
                  </Text>
                </TouchableOpacity>
              ))}
            </View>
            <Text style={[styles.inputLabel, { color: theme.textSecondary }]}>Title</Text>
            <TextInput style={[styles.input, { backgroundColor: theme.surfaceElevated, color: theme.text }]} placeholder="Holiday Notice" placeholderTextColor={theme.textMuted} value={bTitle} onChangeText={setBTitle} />
            <Text style={[styles.inputLabel, { color: theme.textSecondary }]}>Message</Text>
            <TextInput style={[styles.input, { backgroundColor: theme.surfaceElevated, color: theme.text, height: 86, textAlignVertical: 'top' }]} multiline placeholder="Write your announcement..." placeholderTextColor={theme.textMuted} value={bMessage} onChangeText={setBMessage} />
          </View>
        </KeyboardAvoidingView>
      </Modal>
    </SafeAreaView>
  );
}

const styles = StyleSheet.create({
  safe: { flex: 1 },
  scroll: { paddingHorizontal: 16, paddingTop: 10, paddingBottom: 40 },
  header: {
    flexDirection: 'row',
    justifyContent: 'space-between',
    alignItems: 'flex-end',
    marginBottom: 20,
  },
  dateText: { fontSize: 12.5, fontWeight: '600', letterSpacing: 0.4, marginBottom: 2 },
  largeTitle: { fontSize: 34, fontWeight: '700', letterSpacing: -0.6 },
  headerRight: { flexDirection: 'row', alignItems: 'center', gap: 10, marginBottom: 4 },
  iconCircle: { width: 36, height: 36, borderRadius: 18, justifyContent: 'center', alignItems: 'center' },
  appleCard: { borderRadius: 12, overflow: 'hidden' },
  rowBetween: { flexDirection: 'row', justifyContent: 'space-between', alignItems: 'center' },
  walletTitle: { fontSize: 24, fontWeight: '700', letterSpacing: -0.4, marginTop: 6 },
  fullDivider: { height: StyleSheet.hairlineWidth },
  sectionTitle: { fontSize: 20, fontWeight: '700', letterSpacing: -0.3, marginBottom: 10, marginLeft: 2 },
  metricRow: { flexDirection: 'row', alignItems: 'center' },
  metricCol: { flex: 1, alignItems: 'center' },
  metricValue: { fontSize: 22, fontWeight: '700', fontVariant: ['tabular-nums'], letterSpacing: -0.4 },
  metricLabel: { fontSize: 12.5, marginTop: 3 },
  vertDivider: { width: StyleSheet.hairlineWidth, height: 34 },
  listRow: { flexDirection: 'row', alignItems: 'center', paddingVertical: 11, paddingHorizontal: 14 },
  expRow: { flexDirection: 'row', alignItems: 'center', paddingVertical: 11, paddingHorizontal: 14 },
  squircle: { width: 29, height: 29, borderRadius: 7, justifyContent: 'center', alignItems: 'center', marginRight: 13 },
  rowLabel: { flex: 1, fontSize: 16.5, fontWeight: '400' },
  insetDivider: { height: StyleSheet.hairlineWidth, marginLeft: 56 },
  plainDivider: { height: StyleSheet.hairlineWidth, marginLeft: 14 },
  waIconBtn: { paddingHorizontal: 10, paddingVertical: 6 },
  stripRow: { flexDirection: 'row', justifyContent: 'space-between' },
  stripCol: { alignItems: 'center', width: 20 },
  stripDot: { width: 20, height: 20, borderRadius: 10, justifyContent: 'center', alignItems: 'center' },
  modalOverlay: { flex: 1, backgroundColor: 'rgba(0,0,0,0.6)', justifyContent: 'flex-end' },
  sheet: { borderTopLeftRadius: 18, borderTopRightRadius: 18, padding: 18, paddingBottom: 34 },
  grabber: { width: 38, height: 4, borderRadius: 2, backgroundColor: 'rgba(255,255,255,0.22)', alignSelf: 'center', marginBottom: 12 },
  sheetHeading: { fontSize: 20, fontWeight: '700', marginBottom: 10, marginLeft: 4 },
  sheetBar: { flexDirection: 'row', justifyContent: 'space-between', alignItems: 'center', marginBottom: 16 },
  inputLabel: { fontSize: 13, marginTop: 12, marginBottom: 6 },
  input: { borderRadius: 10, paddingHorizontal: 14, paddingVertical: 11, fontSize: 16 },
  segTrack: { flexDirection: 'row', backgroundColor: '#2C2C2E', borderRadius: 9, padding: 2 },
  segThumb: { flex: 1, paddingVertical: 7, borderRadius: 7, alignItems: 'center' },
  chipRow: { flexDirection: 'row', flexWrap: 'wrap', gap: 8 },
  chip: { paddingHorizontal: 12, paddingVertical: 8, borderRadius: 10 },
});
