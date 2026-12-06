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
  Switch,
  Text,
  TextInput,
  TouchableOpacity,
  View,
} from 'react-native';
import { useNavigation, useRoute } from '@react-navigation/native';
import { apiRequest } from '../../api/client';
import { DashboardSkeleton } from '../../components/SkeletonCard';
import { useAuth } from '../../context/AuthContext';
import { useToast } from '../../context/ToastContext';
import { hapticError, hapticSuccess, hapticTap, openWhatsApp } from '../../utils/whatsapp';

export default function MemberDetailScreen() {
  const route = useRoute<any>();
  const navigation = useNavigation<any>();
  const memberId: number = route.params?.memberId;
  const { user, branding, theme } = useAuth();
  const { showToast } = useToast();
  const isOwner = user?.role === 'owner' || user?.role === 'super_admin';

  const [data, setData] = useState<any>(null);
  const [plans, setPlans] = useState<any[]>([]);
  const [coaches, setCoaches] = useState<any[]>([]);
  const [outlets, setOutlets] = useState<any[]>([]);
  const [loading, setLoading] = useState(true);
  const [refreshing, setRefreshing] = useState(false);

  // Edit Member modal state
  const [editOpen, setEditOpen] = useState(false);
  const [eName, setEName] = useState('');
  const [ePhone, setEPhone] = useState('');
  const [eGender, setEGender] = useState('Male');
  const [eCoachId, setECoachId] = useState<number | null>(null);
  const [eOutletId, setEOutletId] = useState<string | null>(null);
  const [eActive, setEActive] = useState(true);
  const [savingEdit, setSavingEdit] = useState(false);

  // Renew modal state
  const [renewOpen, setRenewOpen] = useState(false);
  const [selectedPlanId, setSelectedPlanId] = useState<number | null>(null);
  const [markPaid, setMarkPaid] = useState(true);
  const [payType, setPayType] = useState('UPI');
  const [renewing, setRenewing] = useState(false);

  const load = useCallback(async () => {
    try {
      const res = await apiRequest(`/owner/members/${memberId}`);
      setData(res);
      if (isOwner) {
        apiRequest('/owner/plans')
          .then((p) => {
            setPlans(p.plans || []);
            if (!selectedPlanId && p.plans?.length) {
              setSelectedPlanId(res.member?.plan_id || p.plans[0].id);
            }
          })
          .catch(() => {});
        apiRequest('/owner/coaches').then((c) => setCoaches(c.coaches || [])).catch(() => {});
        apiRequest('/owner/outlets').then((o) => setOutlets(o.outlets || [])).catch(() => {});
      }
    } catch (err: any) {
      Alert.alert('Error', err?.message || 'Unable to load member details.');
    } finally {
      setLoading(false);
      setRefreshing(false);
    }
  }, [memberId, isOwner, selectedPlanId]);

  useEffect(() => {
    load();
  }, [load]);

  const handleManualCheckIn = async () => {
    try {
      const res = await apiRequest<{ message: string }>('/attendance/manual', {
        method: 'POST',
        body: { user_id: memberId },
      });
      await hapticSuccess();
      Alert.alert('Check-In', res.message);
      load();
    } catch (err: any) {
      await hapticError();
      Alert.alert('Check-In Failed', err?.message || 'Unable to check in member.');
    }
  };

  const handleRenew = async () => {
    if (!selectedPlanId) {
      Alert.alert('Select Plan', 'Please select a membership plan.');
      return;
    }
    setRenewing(true);
    try {
      const res = await apiRequest<{ message: string }>(`/owner/members/${memberId}/renew`, {
        method: 'POST',
        body: {
          membership_plan: selectedPlanId,
          mark_paid: markPaid,
          payment_type: payType,
        },
      });
      await hapticSuccess();
      setRenewOpen(false);
      Alert.alert('Renewed!', res.message);
      load();
    } catch (err: any) {
      await hapticError();
      Alert.alert('Renewal Failed', err?.message || 'Could not renew membership.');
    } finally {
      setRenewing(false);
    }
  };

  const openEditMember = () => {
    if (!m) return;
    hapticTap();
    setEName(m.name || '');
    setEPhone(m.phone || '');
    setEGender(m.gender || 'Male');
    setECoachId(m.trainer_assign || null);
    setEOutletId(m.outlet_id || null);
    setEActive(m.is_active !== false);
    setEditOpen(true);
  };

  const handleSaveMemberEdit = async () => {
    if (!eName.trim()) {
      showToast('Member name is required.', 'error');
      return;
    }
    setSavingEdit(true);
    try {
      await apiRequest(`/owner/members/${memberId}`, {
        method: 'PUT',
        body: {
          name: eName.trim(),
          phone_number: ePhone.trim(),
          gender: eGender,
          trainer_assign: eCoachId,
          outlet_id: eOutletId,
          is_active: eActive,
        },
      });
      await hapticSuccess();
      setEditOpen(false);
      showToast('Member updated!');
      load();
    } catch (err: any) {
      await hapticError();
      showToast(err?.message || 'Update failed.', 'error');
    } finally {
      setSavingEdit(false);
    }
  };

  const handleDeleteMember = () => {
    Alert.alert('Delete Member', `Permanently delete ${m?.name}?`, [
      { text: 'Cancel', style: 'cancel' },
      {
        text: 'Delete',
        style: 'destructive',
        onPress: async () => {
          try {
            await apiRequest(`/owner/members/${memberId}`, { method: 'DELETE' });
            await hapticSuccess();
            showToast('Member deleted.');
            setEditOpen(false);
            navigation.goBack();
          } catch (err: any) {
            showToast(err?.message || 'Could not delete member.', 'error');
          }
        },
      },
    ]);
  };

  const m = data?.member;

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
        {loading ? (
          <DashboardSkeleton theme={theme} />
        ) : !m ? (
          <Text style={{ color: theme.textMuted }}>Member not found.</Text>
        ) : (
          <>
            <View style={[styles.hero, { backgroundColor: theme.surface, borderColor: theme.primary }]}>
              <View style={styles.rowBetween}>
                <Text style={{ color: theme.primary, fontSize: 11, fontWeight: '700', letterSpacing: 1.1 }}>
                  MEMBER PROFILE {m.member_code || ''}
                </Text>
                <Text style={{ color: theme.textMuted, fontSize: 12 }}>
                  {m.total_checkins} Check-Ins
                </Text>
              </View>
              <Text style={[styles.name, { color: theme.text }]}>{m.name}</Text>
              <Text style={{ color: theme.textSecondary, fontSize: 13 }}>{m.email}</Text>
              {m.phone ? <Text style={{ color: theme.textMuted, fontSize: 13, marginTop: 2 }}>{m.phone}</Text> : null}

              <View style={[styles.planBox, { backgroundColor: theme.bg, borderColor: theme.border }]}>
                <Text style={{ color: theme.text, fontWeight: '700', fontSize: 15 }}>{m.plan_name}</Text>
                <Text style={{ color: m.days_left !== null && m.days_left < 0 ? theme.danger : theme.primary, fontSize: 12.5, marginTop: 2 }}>
                  {m.expiry_date
                    ? m.days_left >= 0
                      ? `${m.days_left} days left • Expires ${m.expiry_date}`
                      : `Expired ${Math.abs(m.days_left)}d ago (${m.expiry_date})`
                    : 'No expiry date set'}
                </Text>
              </View>
            </View>

            {/* Action Row */}
            <View style={styles.actionRow}>
              <TouchableOpacity
                style={[styles.actionBtn, { backgroundColor: theme.surface, borderColor: theme.border }]}
                onPress={() => {
                  hapticTap();
                  if (m.phone) Linking.openURL(`tel:${m.phone}`);
                  else Alert.alert('No Phone', 'No phone number saved.');
                }}
              >
                <Text style={{ color: theme.text, fontWeight: '700', fontSize: 12.5 }}>📞 Call</Text>
              </TouchableOpacity>
              <TouchableOpacity
                style={[styles.actionBtn, { backgroundColor: 'rgba(34,201,133,0.14)', borderColor: theme.success }]}
                onPress={() => openWhatsApp(m.phone, `Hi ${m.name}, greetings from ${branding.name}!`)}
              >
                <Text style={{ color: theme.success, fontWeight: '700', fontSize: 12.5 }}>💬 WhatsApp</Text>
              </TouchableOpacity>
              <TouchableOpacity
                style={[styles.actionBtn, { backgroundColor: theme.surface, borderColor: theme.primary }]}
                onPress={() => {
                  hapticTap();
                  handleManualCheckIn();
                }}
              >
                <Text style={{ color: theme.primary, fontWeight: '700', fontSize: 12.5 }}>✓ Check-In</Text>
              </TouchableOpacity>
            </View>

            {isOwner ? (
              <View style={{ flexDirection: 'row', gap: 10, marginBottom: 8 }}>
                <TouchableOpacity
                  style={[styles.renewBtn, { flex: 1, backgroundColor: theme.primary, marginBottom: 0 }]}
                  onPress={() => {
                    hapticTap();
                    setRenewOpen(true);
                  }}
                >
                  <Text style={{ color: theme.primaryInk, fontWeight: '700', fontSize: 13.5 }}>
                    ⚡ Renew Plan
                  </Text>
                </TouchableOpacity>
                <TouchableOpacity
                  style={[styles.renewBtn, { flex: 1, backgroundColor: theme.surface, borderColor: theme.border, borderWidth: 1, marginBottom: 0 }]}
                  onPress={openEditMember}
                >
                  <Text style={{ color: theme.text, fontWeight: '700', fontSize: 13.5 }}>
                    ✏️ Edit Member
                  </Text>
                </TouchableOpacity>
              </View>
            ) : null}

            {/* Recent Invoices */}
            <Text style={[styles.section, { color: theme.text }]}>Recent Invoices</Text>
            {(data.invoices || []).length === 0 ? (
              <Text style={{ color: theme.textMuted, fontSize: 13 }}>No invoices yet.</Text>
            ) : (
              data.invoices.map((inv: any) => (
                <View key={inv.id} style={[styles.row, { backgroundColor: theme.surface, borderColor: theme.border }]}>
                  <View style={styles.rowBetween}>
                    <Text style={{ color: theme.text, fontWeight: '600' }}>{inv.invoice_no}</Text>
                    <Text style={{ color: theme.primary, fontWeight: '700' }}>
                      {branding.currency_symbol}{inv.total}
                    </Text>
                  </View>
                  <Text style={{ color: theme.textMuted, fontSize: 12, marginTop: 2 }}>
                    {inv.date} &middot; {inv.status.toUpperCase()} &middot; Due: {branding.currency_symbol}{inv.due}
                  </Text>
                </View>
              ))
            )}

            {/* Recent Attendance */}
            <Text style={[styles.section, { color: theme.text }]}>Recent Check-Ins</Text>
            {(data.attendance || []).length === 0 ? (
              <Text style={{ color: theme.textMuted, fontSize: 13 }}>No check-ins recorded yet.</Text>
            ) : (
              data.attendance.slice(0, 8).map((a: any) => (
                <View key={a.id} style={[styles.row, { backgroundColor: theme.surface, borderColor: theme.border }]}>
                  <View style={styles.rowBetween}>
                    <Text style={{ color: theme.text, fontWeight: '600' }}>{a.date}</Text>
                    <Text style={{ color: theme.primary, fontSize: 12.5 }}>{a.checked_in_time}</Text>
                  </View>
                </View>
              ))
            )}
          </>
        )}
      </ScrollView>

      {/* Renew Membership Modal */}
      <Modal visible={renewOpen} transparent animationType="slide" onRequestClose={() => setRenewOpen(false)}>
        <View style={styles.modalOverlay}>
          <View style={[styles.modalSheet, { backgroundColor: theme.surface, borderColor: theme.border }]}>
            <View style={styles.rowBetween}>
              <Text style={[styles.modalTitle, { color: theme.text }]}>Renew Membership</Text>
              <TouchableOpacity onPress={() => setRenewOpen(false)}>
                <Text style={{ color: theme.textMuted, fontWeight: '600' }}>Close</Text>
              </TouchableOpacity>
            </View>

            <Text style={{ color: theme.textSecondary, fontSize: 12.5, marginBottom: 8 }}>Select Plan</Text>
            <View style={styles.chipRow}>
              {plans.map((p: any) => (
                <TouchableOpacity
                  key={p.id}
                  style={[
                    styles.chip,
                    {
                      backgroundColor: selectedPlanId === p.id ? theme.primary : theme.bg,
                      borderColor: selectedPlanId === p.id ? theme.primary : theme.border,
                    },
                  ]}
                  onPress={() => setSelectedPlanId(p.id)}
                >
                  <Text
                    style={{
                      color: selectedPlanId === p.id ? theme.primaryInk : theme.textSecondary,
                      fontWeight: '600',
                      fontSize: 12.5,
                    }}
                  >
                    {p.title} ({branding.currency_symbol}{p.amount})
                  </Text>
                </TouchableOpacity>
              ))}
            </View>

            <View style={[styles.rowBetween, { marginTop: 16 }]}>
              <Text style={{ color: theme.text, fontWeight: '600' }}>Mark Invoice Paid Now</Text>
              <Switch
                value={markPaid}
                onValueChange={setMarkPaid}
                trackColor={{ false: theme.border, true: theme.primary }}
                thumbColor="#FFFFFF"
              />
            </View>

            {markPaid ? (
              <View style={[styles.chipRow, { marginTop: 12 }]}>
                {['UPI', 'Cash', 'Card'].map((mode) => (
                  <TouchableOpacity
                    key={mode}
                    style={[
                      styles.chip,
                      {
                        backgroundColor: payType === mode ? theme.primary : theme.bg,
                        borderColor: payType === mode ? theme.primary : theme.border,
                      },
                    ]}
                    onPress={() => setPayType(mode)}
                  >
                    <Text style={{ color: payType === mode ? theme.primaryInk : theme.textSecondary, fontWeight: '600', fontSize: 12 }}>
                      {mode}
                    </Text>
                  </TouchableOpacity>
                ))}
              </View>
            ) : null}

            <TouchableOpacity
              style={[styles.submitBtn, { backgroundColor: theme.primary, opacity: renewing ? 0.6 : 1 }]}
              onPress={handleRenew}
              disabled={renewing}
            >
              {renewing ? (
                <ActivityIndicator color={theme.primaryInk} />
              ) : (
                <Text style={{ color: theme.primaryInk, fontWeight: '700', fontSize: 15 }}>Confirm Renewal</Text>
              )}
            </TouchableOpacity>
          </View>
        </View>
      </Modal>

      {/* Edit Member Modal */}
      <Modal visible={editOpen} transparent animationType="slide" onRequestClose={() => setEditOpen(false)}>
        <KeyboardAvoidingView behavior={Platform.OS === 'ios' ? 'padding' : undefined} style={styles.modalOverlay}>
          <View style={[styles.modalSheet, { backgroundColor: theme.surface, borderColor: theme.border }]}>
            <View style={styles.rowBetween}>
              <Text style={[styles.modalTitle, { color: theme.text }]}>Edit Member</Text>
              <TouchableOpacity onPress={() => setEditOpen(false)}>
                <Text style={{ color: theme.textMuted, fontWeight: '600' }}>Close</Text>
              </TouchableOpacity>
            </View>
            <ScrollView style={{ maxHeight: 400 }} showsVerticalScrollIndicator={false}>
              <Text style={{ color: theme.textSecondary, fontSize: 12.5, marginBottom: 4 }}>Full Name *</Text>
              <TextInput style={{ borderWidth: 1, borderRadius: 10, paddingHorizontal: 13, paddingVertical: 10, color: theme.text, backgroundColor: theme.bg, borderColor: theme.border, marginBottom: 10 }} value={eName} onChangeText={setEName} />

              <Text style={{ color: theme.textSecondary, fontSize: 12.5, marginBottom: 4 }}>Phone</Text>
              <TextInput style={{ borderWidth: 1, borderRadius: 10, paddingHorizontal: 13, paddingVertical: 10, color: theme.text, backgroundColor: theme.bg, borderColor: theme.border, marginBottom: 10 }} keyboardType="phone-pad" value={ePhone} onChangeText={setEPhone} />

              {coaches.length > 0 ? (
                <>
                  <Text style={{ color: theme.textSecondary, fontSize: 12.5, marginBottom: 6 }}>Assigned Coach</Text>
                  <View style={[styles.chipRow, { marginBottom: 12 }]}>
                    <TouchableOpacity
                      style={[styles.chip, { backgroundColor: eCoachId === null ? theme.primary : theme.bg, borderColor: eCoachId === null ? theme.primary : theme.border }]}
                      onPress={() => setECoachId(null)}
                    >
                      <Text style={{ color: eCoachId === null ? theme.primaryInk : theme.textSecondary, fontSize: 12, fontWeight: '600' }}>None</Text>
                    </TouchableOpacity>
                    {coaches.map((c) => (
                      <TouchableOpacity
                        key={c.id}
                        style={[styles.chip, { backgroundColor: eCoachId === c.id ? theme.primary : theme.bg, borderColor: eCoachId === c.id ? theme.primary : theme.border }]}
                        onPress={() => setECoachId(c.id)}
                      >
                        <Text style={{ color: eCoachId === c.id ? theme.primaryInk : theme.textSecondary, fontSize: 12, fontWeight: '600' }}>{c.name}</Text>
                      </TouchableOpacity>
                    ))}
                  </View>
                </>
              ) : null}

              {outlets.length > 0 ? (
                <>
                  <Text style={{ color: theme.textSecondary, fontSize: 12.5, marginBottom: 6 }}>Branch / Outlet</Text>
                  <View style={[styles.chipRow, { marginBottom: 12 }]}>
                    {outlets.map((o) => (
                      <TouchableOpacity
                        key={o.id}
                        style={[styles.chip, { backgroundColor: eOutletId === o.id ? theme.primary : theme.bg, borderColor: eOutletId === o.id ? theme.primary : theme.border }]}
                        onPress={() => setEOutletId(o.id)}
                      >
                        <Text style={{ color: eOutletId === o.id ? theme.primaryInk : theme.textSecondary, fontSize: 12, fontWeight: '600' }}>{o.name}</Text>
                      </TouchableOpacity>
                    ))}
                  </View>
                </>
              ) : null}

              <View style={[styles.rowBetween, { marginTop: 6 }]}>
                <Text style={{ color: theme.text, fontWeight: '600' }}>Account Active</Text>
                <Switch value={eActive} onValueChange={setEActive} trackColor={{ false: theme.border, true: theme.primary }} thumbColor="#FFF" />
              </View>
            </ScrollView>

            <TouchableOpacity
              style={[styles.submitBtn, { backgroundColor: theme.primary, opacity: savingEdit ? 0.6 : 1 }]}
              onPress={handleSaveMemberEdit}
              disabled={savingEdit}
            >
              {savingEdit ? <ActivityIndicator color={theme.primaryInk} /> : (
                <Text style={{ color: theme.primaryInk, fontWeight: '700', fontSize: 15 }}>Save Changes</Text>
              )}
            </TouchableOpacity>
            <TouchableOpacity
              style={{ marginTop: 10, paddingVertical: 11, borderRadius: 12, borderWidth: 1.2, borderColor: theme.danger, alignItems: 'center' }}
              onPress={handleDeleteMember}
            >
              <Text style={{ color: theme.danger, fontWeight: '700' }}>Delete Member</Text>
            </TouchableOpacity>
          </View>
        </KeyboardAvoidingView>
      </Modal>
    </SafeAreaView>
  );
}

const styles = StyleSheet.create({
  safe: { flex: 1 },
  scroll: { padding: 18, paddingBottom: 40 },
  hero: { borderRadius: 16, borderWidth: 1.2, padding: 18, marginBottom: 14 },
  rowBetween: { flexDirection: 'row', justifyContent: 'space-between', alignItems: 'center' },
  name: { fontSize: 22, fontWeight: '700', marginTop: 6, marginBottom: 2 },
  planBox: { marginTop: 14, padding: 12, borderRadius: 10, borderWidth: 1 },
  actionRow: { flexDirection: 'row', gap: 8, marginBottom: 12 },
  actionBtn: { flex: 1, paddingVertical: 11, borderRadius: 10, borderWidth: 1, alignItems: 'center' },
  renewBtn: { paddingVertical: 13, borderRadius: 12, alignItems: 'center', marginBottom: 8 },
  section: { fontSize: 16, fontWeight: '700', marginTop: 18, marginBottom: 10 },
  row: { borderRadius: 12, borderWidth: 1, padding: 13, marginBottom: 9 },
  modalOverlay: { flex: 1, backgroundColor: 'rgba(0,0,0,0.68)', justifyContent: 'flex-end' },
  modalSheet: { borderTopLeftRadius: 22, borderTopRightRadius: 22, borderWidth: 1, padding: 20, paddingBottom: 32 },
  modalTitle: { fontSize: 18, fontWeight: '700', marginBottom: 14 },
  chipRow: { flexDirection: 'row', flexWrap: 'wrap', gap: 8 },
  chip: { paddingHorizontal: 12, paddingVertical: 7, borderRadius: 999, borderWidth: 1 },
  submitBtn: { borderRadius: 12, paddingVertical: 14, alignItems: 'center', marginTop: 20 },
});
