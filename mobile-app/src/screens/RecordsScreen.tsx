import React, { useCallback, useEffect, useState } from 'react';
import {
  ActivityIndicator,
  Alert,
  KeyboardAvoidingView,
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
import { useNavigation } from '@react-navigation/native';
import { Ionicons } from '@expo/vector-icons';
import { apiRequest } from '../api/client';
import { ListSkeleton } from '../components/SkeletonCard';
import { InitialsAvatar, SearchableMemberPicker, StatusPill } from '../components/UiPrimitives';
import { useAuth } from '../context/AuthContext';
import { useToast } from '../context/ToastContext';
import { hapticError, hapticSuccess, hapticTap, openWhatsApp } from '../utils/whatsapp';

type MemberTab = 'attendance' | 'workouts' | 'diet' | 'invoices';
type OwnerTab = 'members' | 'enquiries' | 'invoices';

export default function RecordsScreen() {
  const { user, branding, theme } = useAuth();
  const { showToast } = useToast();
  const navigation = useNavigation<any>();
  const isMember = user?.role === 'member';

  // Custom Invoice Builder modal state (Owner)
  const [createInvOpen, setCreateInvOpen] = useState(false);
  const [invMemberId, setInvMemberId] = useState<number | null>(null);
  const [invTitle, setInvTitle] = useState('Gym Membership Fee');
  const [invAmount, setInvAmount] = useState('');
  const [invMarkPaid, setInvMarkPaid] = useState(true);
  const [invPayMode, setInvPayMode] = useState('UPI');
  const [creatingInv, setCreatingInv] = useState(false);

  const [memberTab, setMemberTab] = useState<MemberTab>('attendance');
  const [ownerTab, setOwnerTab] = useState<OwnerTab>('members');
  const [search, setSearch] = useState('');

  const [data, setData] = useState<any>(null);
  const [enquiries, setEnquiries] = useState<any[]>([]);
  const [ownerInvoices, setOwnerInvoices] = useState<any[]>([]);
  const [loading, setLoading] = useState(true);
  const [refreshing, setRefreshing] = useState(false);

  // Interactive workout completion check-off (keyed by "workoutId-index")
  const [doneExercises, setDoneExercises] = useState<Record<string, boolean>>({});
  // Invoice Detail Modal (Member or Owner)
  const [selectedInvoice, setSelectedInvoice] = useState<any>(null);
  // Owner Record Payment Modal
  const [payInvoice, setPayInvoice] = useState<any>(null);
  const [payAmount, setPayAmount] = useState('');
  const [payMethod, setPayMethod] = useState('Cash');
  const [payNotes, setPayNotes] = useState('');
  const [paying, setPaying] = useState(false);

  const load = useCallback(async () => {
    try {
      if (isMember) {
        const res = await apiRequest('/member/records');
        setData(res);
      } else {
        const [mRes, eRes, iRes] = await Promise.all([
          apiRequest(`/owner/members?q=${encodeURIComponent(search)}`),
          apiRequest('/owner/enquiries'),
          apiRequest('/owner/invoices'),
        ]);
        setData(mRes);
        setEnquiries(eRes.enquiries || []);
        setOwnerInvoices(iRes.invoices || []);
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

  const toggleExercise = (key: string) => {
    hapticTap();
    setDoneExercises((prev) => ({ ...prev, [key]: !prev[key] }));
  };

  const openPayModal = (inv: any) => {
    hapticTap();
    setPayInvoice(inv);
    setPayAmount(String(inv.due || inv.total || ''));
    setPayMethod('UPI');
    setPayNotes('');
  };

  const handleRecordPayment = async () => {
    if (!payInvoice) return;
    const numeric = parseFloat(payAmount);
    if (!numeric || numeric <= 0) {
      Alert.alert('Invalid Amount', 'Please enter a valid payment amount.');
      return;
    }
    setPaying(true);
    try {
      await apiRequest(`/owner/invoices/${payInvoice.id}/pay`, {
        method: 'POST',
        body: {
          amount: numeric,
          payment_type: payMethod,
          notes: payNotes.trim() || undefined,
        },
      });
      await hapticSuccess();
      setPayInvoice(null);
      Alert.alert('Payment Recorded', `${branding.currency_symbol}${numeric} marked as paid via ${payMethod}.`);
      load();
    } catch (err: any) {
      await hapticError();
      Alert.alert('Payment Failed', err?.message || 'Unable to record payment.');
    } finally {
      setPaying(false);
    }
  };

  const handleCreateInvoice = async () => {
    if (!invMemberId || !invTitle.trim() || !parseFloat(invAmount)) {
      showToast('Select a member, item title, and amount.', 'error');
      return;
    }
    setCreatingInv(true);
    try {
      const res = await apiRequest<{ message: string }>('/owner/invoices', {
        method: 'POST',
        body: {
          user_id: invMemberId,
          item_title: invTitle.trim(),
          amount: parseFloat(invAmount),
          mark_paid: invMarkPaid,
          payment_type: invPayMode,
        },
      });
      await hapticSuccess();
      setCreateInvOpen(false);
      setInvAmount('');
      showToast(res.message);
      load();
    } catch (err: any) {
      await hapticError();
      showToast(err?.message || 'Could not create invoice.', 'error');
    } finally {
      setCreatingInv(false);
    }
  };

  const handleDeleteInvoice = (inv: any) => {
    Alert.alert('Delete Invoice', `Delete ${inv.invoice_no}?`, [
      { text: 'Cancel', style: 'cancel' },
      {
        text: 'Delete',
        style: 'destructive',
        onPress: async () => {
          try {
            await apiRequest(`/owner/invoices/${inv.id}`, { method: 'DELETE' });
            await hapticSuccess();
            showToast('Invoice deleted.');
            setSelectedInvoice(null);
            load();
          } catch (err: any) {
            showToast(err?.message || 'Delete failed.', 'error');
          }
        },
      },
    ]);
  };

  const statusColor = (status: string) => {
    if (status === 'paid') return theme.success;
    if (status === 'partial_paid') return theme.primary;
    return theme.danger;
  };

  return (
    <SafeAreaView style={[styles.safe, { backgroundColor: theme.bg }]}>
      <View style={styles.header}>
        <Text style={[styles.title, { color: theme.text }]}>
          {isMember ? 'My Gym Records' : 'Operations & CRM'}
        </Text>

        {isMember ? (
          <View style={styles.tabs}>
            {(
              [
                ['attendance', 'Attendance'],
                ['workouts', 'Workouts'],
                ['diet', 'Diet'],
                ['invoices', 'Invoices'],
              ] as [MemberTab, string][]
            ).map(([key, label]) => (
              <TouchableOpacity
                key={key}
                style={[
                  styles.tabBtn,
                  {
                    backgroundColor: memberTab === key ? theme.primary : theme.surface,
                    borderColor: memberTab === key ? theme.primary : theme.border,
                  },
                ]}
                onPress={() => {
                  hapticTap();
                  setMemberTab(key);
                }}
              >
                <Text
                  style={{
                    color: memberTab === key ? theme.primaryInk : theme.textSecondary,
                    fontWeight: '700',
                    fontSize: 12,
                  }}
                >
                  {label}
                </Text>
              </TouchableOpacity>
            ))}
          </View>
        ) : (
          <View style={styles.tabs}>
            {(
              [
                ['members', 'Members'],
                ['enquiries', 'Enquiries'],
                ['invoices', 'Invoices'],
              ] as [OwnerTab, string][]
            ).map(([key, label]) => (
              <TouchableOpacity
                key={key}
                style={[
                  styles.tabBtn,
                  {
                    backgroundColor: ownerTab === key ? theme.primary : theme.surface,
                    borderColor: ownerTab === key ? theme.primary : theme.border,
                  },
                ]}
                onPress={() => {
                  hapticTap();
                  setOwnerTab(key);
                }}
              >
                <Text
                  style={{
                    color: ownerTab === key ? theme.primaryInk : theme.textSecondary,
                    fontWeight: '700',
                    fontSize: 12.5,
                  }}
                >
                  {label}
                </Text>
              </TouchableOpacity>
            ))}
          </View>
        )}

        {!isMember && ownerTab === 'members' ? (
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
          <ListSkeleton theme={theme} count={5} />
        ) : isMember ? (
          memberTab === 'attendance' ? (
            (data?.attendance || []).length === 0 ? (
              <EmptyState text="No check-ins recorded yet. Scan your gym QR poster to log attendance!" theme={theme} />
            ) : (
              data.attendance.map((a: any) => (
                <View key={a.id} style={[styles.row, { backgroundColor: theme.surface, borderColor: theme.border }]}>
                  <View style={styles.rowBetween}>
                    <Text style={[styles.rowTitle, { color: theme.text }]}>{a.date}</Text>
                    <Text style={{ color: theme.primary, fontSize: 12.5, fontWeight: '700' }}>
                      {a.checked_in_time}
                    </Text>
                  </View>
                  {a.notes ? <Text style={{ color: theme.textMuted, fontSize: 12, marginTop: 2 }}>{a.notes}</Text> : null}
                </View>
              ))
            )
          ) : memberTab === 'workouts' ? (
            (data?.workouts || []).length === 0 ? (
              <EmptyState text="No workout routines assigned yet. Ask your coach to assign a plan." theme={theme} />
            ) : (
              data.workouts.map((w: any) => {
                const exs = w.exercises || [];
                const completedCount = exs.filter((_: any, i: number) => doneExercises[`${w.id}-${i}`]).length;
                return (
                  <View key={w.id} style={[styles.row, { backgroundColor: theme.surface, borderColor: theme.border }]}>
                    <View style={styles.rowBetween}>
                      <Text style={[styles.rowTitle, { color: theme.text }]}>
                        Workout Plan #{w.id}
                      </Text>
                      {exs.length > 0 ? (
                        <Text style={{ color: theme.primary, fontSize: 12, fontWeight: '700' }}>
                          {completedCount}/{exs.length} Done
                        </Text>
                      ) : null}
                    </View>
                    <Text style={{ color: theme.textMuted, fontSize: 12, marginBottom: 8 }}>
                      {w.start_date} &rarr; {w.end_date}
                    </Text>
                    {w.notes ? (
                      <Text style={{ color: theme.textSecondary, fontSize: 12.5, marginBottom: 8 }}>{w.notes}</Text>
                    ) : null}
                    {exs.map((ex: any, idx: number) => {
                      const key = `${w.id}-${idx}`;
                      const checked = !!doneExercises[key];
                      return (
                        <TouchableOpacity
                          key={key}
                          style={[
                            styles.exerciseRow,
                            {
                              backgroundColor: checked ? 'rgba(34,201,133,0.1)' : theme.bg,
                              borderColor: checked ? theme.success : theme.border,
                            },
                          ]}
                          onPress={() => toggleExercise(key)}
                        >
                          <View
                            style={[
                              styles.checkbox,
                              {
                                borderColor: checked ? theme.success : theme.textMuted,
                                backgroundColor: checked ? theme.success : 'transparent',
                              },
                            ]}
                          >
                            {checked ? <Text style={{ color: '#0B1215', fontSize: 11, fontWeight: '800' }}>✓</Text> : null}
                          </View>
                          <View style={{ flex: 1 }}>
                            <Text
                              style={{
                                color: checked ? theme.textMuted : theme.text,
                                fontWeight: '600',
                                fontSize: 13.5,
                                textDecorationLine: checked ? 'line-through' : 'none',
                              }}
                            >
                              {ex.activity}
                            </Text>
                            <Text style={{ color: theme.textMuted, fontSize: 11.5, marginTop: 2 }}>
                              {ex.day}
                              {ex.sets ? ` • ${ex.sets} sets` : ''}
                              {ex.reps ? ` × ${ex.reps} reps` : ''}
                              {ex.weight ? ` • ${ex.weight}` : ''}
                              {ex.rest ? ` • Rest ${ex.rest}` : ''}
                            </Text>
                          </View>
                        </TouchableOpacity>
                      );
                    })}
                  </View>
                );
              })
            )
          ) : memberTab === 'diet' ? (
            (data?.nutrition || []).length === 0 ? (
              <EmptyState text="No diet / nutrition schedule assigned yet." theme={theme} />
            ) : (
              data.nutrition.map((n: any) => (
                <View key={n.id} style={[styles.row, { backgroundColor: theme.surface, borderColor: theme.border }]}>
                  <Text style={[styles.rowTitle, { color: theme.text }]}>Nutrition Plan #{n.id}</Text>
                  <Text style={{ color: theme.textMuted, fontSize: 12, marginBottom: 8 }}>
                    {n.start_date} &rarr; {n.end_date}
                    {n.days?.length ? ` • ${n.days.join(', ')}` : ''}
                  </Text>
                  {(n.meals || []).map((meal: any, idx: number) => (
                    <View
                      key={idx}
                      style={[styles.mealRow, { backgroundColor: theme.bg, borderColor: theme.border }]}
                    >
                      <Text style={{ color: theme.primary, fontSize: 12.5, fontWeight: '700', marginBottom: 2 }}>
                        {meal.meal}
                      </Text>
                      <Text style={{ color: theme.textSecondary, fontSize: 13, lineHeight: 19 }}>
                        {meal.description || 'As prescribed by your coach.'}
                      </Text>
                    </View>
                  ))}
                </View>
              ))
            )
          ) : (data?.invoices || []).length === 0 ? (
            <EmptyState text="No invoices found." theme={theme} />
          ) : (
            data.invoices.map((inv: any) => (
              <TouchableOpacity
                key={inv.id}
                style={[styles.row, { backgroundColor: theme.surface, borderColor: theme.border }]}
                onPress={() => {
                  hapticTap();
                  setSelectedInvoice(inv);
                }}
              >
                <View style={styles.rowBetween}>
                  <Text style={[styles.rowTitle, { color: theme.text }]}>{inv.invoice_no}</Text>
                  <Text style={{ color: theme.primary, fontWeight: '700', fontSize: 15 }}>
                    {branding.currency_symbol}{inv.total}
                  </Text>
                </View>
                <View style={[styles.rowBetween, { marginTop: 4 }]}>
                  <Text style={{ color: theme.textMuted, fontSize: 12 }}>
                    {inv.date} &middot; Tap to view breakdown
                  </Text>
                  <Text style={{ color: statusColor(inv.status), fontSize: 11.5, fontWeight: '700', textTransform: 'uppercase' }}>
                    {inv.status.replace('_', ' ')}
                  </Text>
                </View>
              </TouchableOpacity>
            ))
          )
        ) : ownerTab === 'members' ? (
          (data?.members || []).length === 0 ? (
            <EmptyState text="No members matched your search." theme={theme} />
          ) : (
            data.members.map((m: any) => (
              <TouchableOpacity
                key={m.id}
                style={[styles.row, { backgroundColor: theme.surface, borderColor: theme.border }]}
                onPress={() => {
                  hapticTap();
                  navigation.navigate('MemberDetail', { memberId: m.id });
                }}
              >
                <View style={styles.rowBetween}>
                  <View style={{ flexDirection: 'row', alignItems: 'center', flex: 1, paddingRight: 10 }}>
                    <InitialsAvatar name={m.name} size={40} />
                    <View style={{ marginLeft: 11, flex: 1 }}>
                      <Text style={[styles.rowTitle, { color: theme.text }]} numberOfLines={1}>{m.name}</Text>
                      <Text style={{ color: theme.textSecondary, fontSize: 12 }} numberOfLines={1}>{m.email}</Text>
                      <Text style={{ color: theme.primary, fontSize: 12, marginTop: 3 }}>
                        {m.plan} {m.expiry ? `• Exp ${m.expiry}` : ''}
                      </Text>
                    </View>
                  </View>
                  <View style={{ flexDirection: 'row', alignItems: 'center', gap: 8 }}>
                    {m.phone ? (
                      <TouchableOpacity
                        style={[styles.smallWaBtn, { borderColor: theme.success, backgroundColor: 'rgba(34,201,133,0.12)' }]}
                        onPress={() =>
                          openWhatsApp(m.phone, `Hi ${m.name}, greetings from ${branding.name}!`)
                        }
                      >
                        <Ionicons name="logo-whatsapp" size={16} color={theme.success} />
                      </TouchableOpacity>
                    ) : null}
                    <Ionicons name="chevron-forward" size={17} color={theme.textMuted} />
                  </View>
                </View>
              </TouchableOpacity>
            ))
          )
        ) : ownerTab === 'enquiries' ? (
          enquiries.length === 0 ? (
            <EmptyState text="No enquiries yet. Tap '+ Log Enquiry' on Home to add one." theme={theme} />
          ) : (
            enquiries.map((e: any) => (
              <View key={e.id} style={[styles.row, { backgroundColor: theme.surface, borderColor: theme.border }]}>
                <View style={styles.rowBetween}>
                  <Text style={[styles.rowTitle, { color: theme.text }]}>{e.name}</Text>
                  <Text style={{ color: theme.primary, fontSize: 11.5, fontWeight: '700' }}>
                    {e.source || 'Enquiry'}
                  </Text>
                </View>
                <Text style={{ color: theme.textSecondary, fontSize: 12.5 }}>
                  {e.contact_number || e.email || '—'}
                </Text>
                <Text style={{ color: theme.textMuted, fontSize: 12, marginTop: 2 }}>{e.subject}</Text>
                {e.contact_number ? (
                  <TouchableOpacity
                    style={[styles.waAction, { borderColor: theme.success, backgroundColor: 'rgba(34,201,133,0.12)' }]}
                    onPress={() =>
                      openWhatsApp(
                        e.contact_number,
                        `Hi ${e.name}, thanks for enquiring at ${branding.name}! How can we help you get started?`
                      )
                    }
                  >
                    <Text style={{ color: theme.success, fontSize: 12, fontWeight: '700' }}>
                      💬 Follow Up on WhatsApp
                    </Text>
                  </TouchableOpacity>
                ) : null}
              </View>
            ))
          )
        ) : (
          <>
            <TouchableOpacity
              style={[styles.payBtn, { backgroundColor: theme.primary, marginTop: 0, marginBottom: 12, paddingVertical: 12 }]}
              onPress={() => {
                hapticTap();
                if (!invMemberId && data?.members?.length) setInvMemberId(data.members[0].id);
                setCreateInvOpen(true);
              }}
            >
              <Text style={{ color: theme.primaryInk, fontSize: 14, fontWeight: '700' }}>+ Create Custom Invoice</Text>
            </TouchableOpacity>
            {ownerInvoices.length === 0 ? (
              <EmptyState text="No invoices created yet." theme={theme} />
            ) : (
              ownerInvoices.map((inv: any) => (
                <View key={inv.id} style={[styles.row, { backgroundColor: theme.surface, borderColor: theme.border }]}>
                  <TouchableOpacity onPress={() => setSelectedInvoice(inv)}>
                    <View style={styles.rowBetween}>
                      <Text style={[styles.rowTitle, { color: theme.text }]}>
                        {inv.invoice_no} &middot; {inv.member_name}
                      </Text>
                      <Text style={{ color: theme.primary, fontWeight: '700', fontSize: 14.5 }}>
                        {branding.currency_symbol}{inv.total}
                      </Text>
                    </View>
                    <View style={[styles.rowBetween, { marginTop: 4 }]}>
                      <Text style={{ color: theme.textMuted, fontSize: 12 }}>
                        Due: {branding.currency_symbol}{inv.due} &middot; {inv.date}
                      </Text>
                      <Text style={{ color: statusColor(inv.status), fontSize: 11.5, fontWeight: '700', textTransform: 'uppercase' }}>
                        {inv.status.replace('_', ' ')}
                      </Text>
                    </View>
                  </TouchableOpacity>
                  <View style={{ flexDirection: 'row', gap: 8, marginTop: 10 }}>
                    {inv.due > 0 ? (
                      <TouchableOpacity
                        style={[styles.payBtn, { flex: 1, marginTop: 0, backgroundColor: theme.primary }]}
                        onPress={() => openPayModal(inv)}
                      >
                        <Text style={{ color: theme.primaryInk, fontSize: 12, fontWeight: '700' }}>
                          Record Pay ({branding.currency_symbol}{inv.due})
                        </Text>
                      </TouchableOpacity>
                    ) : null}
                    {inv.member_phone ? (
                      <TouchableOpacity
                        style={[styles.waAction, { flex: 1, marginTop: 0, borderColor: theme.success, backgroundColor: 'rgba(34,201,133,0.12)' }]}
                        onPress={() =>
                          openWhatsApp(
                            inv.member_phone,
                            `Hi ${inv.member_name}, here is your ${branding.name} invoice ${inv.invoice_no}:\nTotal: ${branding.currency_symbol}${inv.total}\nPaid: ${branding.currency_symbol}${inv.paid}\nBalance Due: ${branding.currency_symbol}${inv.due}\nStatus: ${inv.status.toUpperCase()}\nThank you!`
                          )
                        }
                      >
                        <Text style={{ color: theme.success, fontSize: 12, fontWeight: '700' }}>💬 WhatsApp Receipt</Text>
                      </TouchableOpacity>
                    ) : null}
                  </View>
                </View>
              ))
            )}
          </>
        )}
      </ScrollView>

      {/* Invoice Detail Modal */}
      <Modal visible={!!selectedInvoice} transparent animationType="slide" onRequestClose={() => setSelectedInvoice(null)}>
        <View style={styles.modalOverlay}>
          <View style={[styles.modalSheet, { backgroundColor: theme.surface, borderColor: theme.border }]}>
            <View style={styles.rowBetween}>
              <Text style={[styles.modalTitle, { color: theme.text }]}>
                Invoice {selectedInvoice?.invoice_no}
              </Text>
              <TouchableOpacity onPress={() => setSelectedInvoice(null)}>
                <Text style={{ color: theme.textMuted, fontSize: 15, fontWeight: '600' }}>Close</Text>
              </TouchableOpacity>
            </View>
            {selectedInvoice ? (
              <View>
                <Text style={{ color: theme.textSecondary, fontSize: 13, marginBottom: 12 }}>
                  Date: {selectedInvoice.date} &middot; Due Date: {selectedInvoice.due_date || '—'}
                </Text>
                {(selectedInvoice.items || []).map((item: any, idx: number) => (
                  <View key={idx} style={[styles.itemRow, { borderColor: theme.border }]}>
                    <View style={{ flex: 1 }}>
                      <Text style={{ color: theme.text, fontWeight: '600', fontSize: 13.5 }}>{item.title}</Text>
                      {item.description ? (
                        <Text style={{ color: theme.textMuted, fontSize: 11.5 }}>{item.description}</Text>
                      ) : null}
                    </View>
                    <Text style={{ color: theme.text, fontWeight: '700' }}>
                      {branding.currency_symbol}{item.amount}
                    </Text>
                  </View>
                ))}
                <View style={[styles.summaryBox, { backgroundColor: theme.bg, borderColor: theme.border }]}>
                  <View style={styles.rowBetween}>
                    <Text style={{ color: theme.textSecondary }}>Subtotal</Text>
                    <Text style={{ color: theme.text, fontWeight: '700' }}>
                      {branding.currency_symbol}{selectedInvoice.total}
                    </Text>
                  </View>
                  <View style={[styles.rowBetween, { marginTop: 6 }]}>
                    <Text style={{ color: theme.textSecondary }}>Paid</Text>
                    <Text style={{ color: theme.success, fontWeight: '700' }}>
                      {branding.currency_symbol}{selectedInvoice.paid ?? 0}
                    </Text>
                  </View>
                  <View style={[styles.rowBetween, { marginTop: 6 }]}>
                    <Text style={{ color: theme.text, fontWeight: '700' }}>Balance Due</Text>
                    <Text style={{ color: theme.primary, fontWeight: '800', fontSize: 16 }}>
                      {branding.currency_symbol}{selectedInvoice.due}
                    </Text>
                  </View>
                </View>
                {!isMember ? (
                  <TouchableOpacity
                    style={{ marginTop: 14, paddingVertical: 11, borderRadius: 10, borderWidth: 1.2, borderColor: theme.danger, alignItems: 'center' }}
                    onPress={() => handleDeleteInvoice(selectedInvoice)}
                  >
                    <Text style={{ color: theme.danger, fontWeight: '700' }}>Delete Invoice</Text>
                  </TouchableOpacity>
                ) : null}
              </View>
            ) : null}
          </View>
        </View>
      </Modal>

      {/* Owner Custom Invoice Builder Modal */}
      <Modal visible={createInvOpen} transparent animationType="slide" onRequestClose={() => setCreateInvOpen(false)}>
        <KeyboardAvoidingView behavior={Platform.OS === 'ios' ? 'padding' : undefined} style={styles.modalOverlay}>
          <View style={[styles.modalSheet, { backgroundColor: theme.surface, borderColor: theme.border }]}>
            <View style={styles.rowBetween}>
              <Text style={[styles.modalTitle, { color: theme.text }]}>Create Custom Invoice</Text>
              <TouchableOpacity onPress={() => setCreateInvOpen(false)}>
                <Text style={{ color: theme.textMuted, fontSize: 15, fontWeight: '600' }}>Close</Text>
              </TouchableOpacity>
            </View>
            <ScrollView style={{ maxHeight: 400 }} showsVerticalScrollIndicator={false}>
              <Text style={[styles.inputLabel, { color: theme.textSecondary }]}>Select Member *</Text>
              <SearchableMemberPicker
                members={data?.members || []}
                selectedId={invMemberId}
                onSelect={setInvMemberId}
                theme={theme}
                placeholder="Search & select member"
              />

              <Text style={[styles.inputLabel, { color: theme.textSecondary }]}>Item / Description *</Text>
              <TextInput
                style={[styles.input, { backgroundColor: theme.bg, borderColor: theme.border, color: theme.text }]}
                value={invTitle}
                onChangeText={setInvTitle}
                placeholder="e.g. Personal Training / Monthly Fee"
                placeholderTextColor={theme.textMuted}
              />

              <Text style={[styles.inputLabel, { color: theme.textSecondary }]}>Amount ({branding.currency_symbol}) *</Text>
              <TextInput
                style={[styles.input, { backgroundColor: theme.bg, borderColor: theme.border, color: theme.text }]}
                keyboardType="numeric"
                value={invAmount}
                onChangeText={setInvAmount}
                placeholder="2000"
                placeholderTextColor={theme.textMuted}
              />

              <View style={[styles.rowBetween, { marginTop: 14 }]}>
                <Text style={{ color: theme.text, fontWeight: '600' }}>Mark Paid Immediately</Text>
                <Switch value={invMarkPaid} onValueChange={setInvMarkPaid} trackColor={{ false: theme.border, true: theme.primary }} thumbColor="#FFF" />
              </View>

              {invMarkPaid ? (
                <View style={[styles.chipRow, { marginTop: 10 }]}>
                  {['UPI', 'Cash', 'Card'].map((mode) => (
                    <TouchableOpacity
                      key={mode}
                      style={[styles.chip, { backgroundColor: invPayMode === mode ? theme.primary : theme.bg, borderColor: invPayMode === mode ? theme.primary : theme.border }]}
                      onPress={() => setInvPayMode(mode)}
                    >
                      <Text style={{ color: invPayMode === mode ? theme.primaryInk : theme.textSecondary, fontWeight: '600', fontSize: 12 }}>{mode}</Text>
                    </TouchableOpacity>
                  ))}
                </View>
              ) : null}
            </ScrollView>
            <TouchableOpacity
              style={[styles.submitBtn, { backgroundColor: theme.primary, opacity: creatingInv ? 0.6 : 1 }]}
              onPress={handleCreateInvoice}
              disabled={creatingInv}
            >
              {creatingInv ? <ActivityIndicator color={theme.primaryInk} /> : (
                <Text style={[styles.submitText, { color: theme.primaryInk }]}>Create Invoice</Text>
              )}
            </TouchableOpacity>
          </View>
        </KeyboardAvoidingView>
      </Modal>

      {/* Owner Record Payment Modal */}
      <Modal visible={!!payInvoice} transparent animationType="slide" onRequestClose={() => setPayInvoice(null)}>
        <KeyboardAvoidingView behavior={Platform.OS === 'ios' ? 'padding' : undefined} style={styles.modalOverlay}>
          <View style={[styles.modalSheet, { backgroundColor: theme.surface, borderColor: theme.border }]}>
            <View style={styles.rowBetween}>
              <Text style={[styles.modalTitle, { color: theme.text }]}>
                Record Payment ({payInvoice?.invoice_no})
              </Text>
              <TouchableOpacity onPress={() => setPayInvoice(null)}>
                <Text style={{ color: theme.textMuted, fontSize: 15, fontWeight: '600' }}>Close</Text>
              </TouchableOpacity>
            </View>
            <Text style={{ color: theme.textSecondary, fontSize: 13, marginBottom: 10 }}>
              Member: {payInvoice?.member_name} &middot; Balance Due: {branding.currency_symbol}{payInvoice?.due}
            </Text>

            <Text style={[styles.inputLabel, { color: theme.textSecondary }]}>Amount ({branding.currency_symbol}) *</Text>
            <TextInput
              style={[styles.input, { backgroundColor: theme.bg, borderColor: theme.border, color: theme.text }]}
              keyboardType="numeric"
              value={payAmount}
              onChangeText={setPayAmount}
            />

            <Text style={[styles.inputLabel, { color: theme.textSecondary }]}>Payment Method</Text>
            <View style={styles.chipRow}>
              {['UPI', 'Cash', 'Card', 'Bank Transfer'].map((mode) => (
                <TouchableOpacity
                  key={mode}
                  style={[
                    styles.chip,
                    {
                      backgroundColor: payMethod === mode ? theme.primary : theme.bg,
                      borderColor: payMethod === mode ? theme.primary : theme.border,
                    },
                  ]}
                  onPress={() => setPayMethod(mode)}
                >
                  <Text style={{ color: payMethod === mode ? theme.primaryInk : theme.textSecondary, fontWeight: '600', fontSize: 12.5 }}>
                    {mode}
                  </Text>
                </TouchableOpacity>
              ))}
            </View>

            <Text style={[styles.inputLabel, { color: theme.textSecondary }]}>Notes (Optional)</Text>
            <TextInput
              style={[styles.input, { backgroundColor: theme.bg, borderColor: theme.border, color: theme.text }]}
              placeholder="UTR / receipt reference"
              placeholderTextColor={theme.textMuted}
              value={payNotes}
              onChangeText={setPayNotes}
            />

            <TouchableOpacity
              style={[styles.submitBtn, { backgroundColor: theme.primary, opacity: paying ? 0.6 : 1 }]}
              onPress={handleRecordPayment}
              disabled={paying}
            >
              {paying ? (
                <ActivityIndicator color={theme.primaryInk} />
              ) : (
                <Text style={[styles.submitText, { color: theme.primaryInk }]}>Confirm Payment</Text>
              )}
            </TouchableOpacity>
          </View>
        </KeyboardAvoidingView>
      </Modal>
    </SafeAreaView>
  );
}

function EmptyState({ text, theme }: { text: string; theme: any }) {
  return (
    <View style={[styles.emptyBox, { backgroundColor: theme.surface, borderColor: theme.border }]}>
      <Text style={{ color: theme.textMuted, textAlign: 'center', fontSize: 13.5, lineHeight: 20 }}>
        {text}
      </Text>
    </View>
  );
}

const styles = StyleSheet.create({
  safe: { flex: 1 },
  header: { padding: 18, paddingBottom: 8 },
  title: { fontSize: 20, fontWeight: '700', marginBottom: 12 },
  tabs: { flexDirection: 'row', gap: 8, marginBottom: 12 },
  tabBtn: { flex: 1, paddingVertical: 9, borderRadius: 10, borderWidth: 1, alignItems: 'center' },
  search: { borderWidth: 1, borderRadius: 10, paddingHorizontal: 14, paddingVertical: 10, fontSize: 14 },
  scroll: { padding: 18, paddingTop: 8, paddingBottom: 40 },
  row: { borderRadius: 12, borderWidth: 1, padding: 14, marginBottom: 10 },
  rowBetween: { flexDirection: 'row', justifyContent: 'space-between', alignItems: 'center' },
  rowTitle: { fontSize: 15, fontWeight: '600', marginBottom: 2 },
  exerciseRow: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: 10,
    padding: 10,
    borderRadius: 10,
    borderWidth: 1,
    marginBottom: 8,
  },
  checkbox: { width: 20, height: 20, borderRadius: 6, borderWidth: 1.5, justifyContent: 'center', alignItems: 'center' },
  mealRow: { padding: 10, borderRadius: 10, borderWidth: 1, marginBottom: 8 },
  smallWaBtn: { paddingHorizontal: 11, paddingVertical: 7, borderRadius: 8, borderWidth: 1 },
  waAction: { marginTop: 10, paddingVertical: 8, borderRadius: 8, borderWidth: 1, alignItems: 'center' },
  payBtn: { marginTop: 10, paddingVertical: 10, borderRadius: 9, alignItems: 'center' },
  emptyBox: { borderRadius: 14, borderWidth: 1, padding: 24, marginTop: 12 },
  modalOverlay: { flex: 1, backgroundColor: 'rgba(0,0,0,0.68)', justifyContent: 'flex-end' },
  modalSheet: { borderTopLeftRadius: 22, borderTopRightRadius: 22, borderWidth: 1, padding: 20, paddingBottom: 32 },
  modalTitle: { fontSize: 18, fontWeight: '700', marginBottom: 12 },
  itemRow: { flexDirection: 'row', justifyContent: 'space-between', paddingVertical: 10, borderBottomWidth: 1 },
  summaryBox: { marginTop: 14, padding: 14, borderRadius: 12, borderWidth: 1 },
  inputLabel: { fontSize: 12.5, fontWeight: '600', marginTop: 10, marginBottom: 5 },
  input: { borderWidth: 1, borderRadius: 10, paddingHorizontal: 13, paddingVertical: 10, fontSize: 14.5 },
  chipRow: { flexDirection: 'row', flexWrap: 'wrap', gap: 8, marginTop: 4 },
  chip: { paddingHorizontal: 12, paddingVertical: 7, borderRadius: 999, borderWidth: 1 },
  submitBtn: { borderRadius: 12, paddingVertical: 14, alignItems: 'center', marginTop: 18 },
  submitText: { fontSize: 15, fontWeight: '700' },
});
