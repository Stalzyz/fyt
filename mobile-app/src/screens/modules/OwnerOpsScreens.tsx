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
  Text,
  TextInput,
  TouchableOpacity,
  View,
} from 'react-native';
import { useNavigation } from '@react-navigation/native';
import { apiRequest } from '../../api/client';
import { ListSkeleton } from '../../components/SkeletonCard';
import { useAuth } from '../../context/AuthContext';
import { useToast } from '../../context/ToastContext';
import { hapticError, hapticSuccess, hapticTap, openWhatsApp } from '../../utils/whatsapp';

// ─── 1. EXPENSES & CASH REGISTER SCREEN ───────────────────────────────────────

export function ExpensesScreen() {
  const { branding, theme } = useAuth();
  const { showToast } = useToast();
  const [data, setData] = useState<any>(null);
  const [loading, setLoading] = useState(true);
  const [refreshing, setRefreshing] = useState(false);

  const [modalOpen, setModalOpen] = useState(false);
  const [editing, setEditing] = useState<any>(null);
  const [title, setTitle] = useState('');
  const [amount, setAmount] = useState('');
  const [typeId, setTypeId] = useState<number>(0);
  const [notes, setNotes] = useState('');
  const [saving, setSaving] = useState(false);

  const load = useCallback(async () => {
    try {
      const res = await apiRequest('/owner/expenses');
      setData(res);
    } finally {
      setLoading(false);
      setRefreshing(false);
    }
  }, []);

  useEffect(() => {
    load();
  }, [load]);

  const openCreate = () => {
    hapticTap();
    setEditing(null);
    setTitle('');
    setAmount('');
    setTypeId(0);
    setNotes('');
    setModalOpen(true);
  };

  const openEdit = (ex: any) => {
    hapticTap();
    setEditing(ex);
    setTitle(ex.title || '');
    setAmount(String(ex.amount ?? ''));
    setTypeId(0);
    setNotes(ex.notes || '');
    setModalOpen(true);
  };

  const handleSave = async () => {
    if (!title.trim() || !parseFloat(amount)) {
      showToast('Enter an expense title and amount.', 'error');
      return;
    }
    setSaving(true);
    try {
      const body = { title: title.trim(), amount: parseFloat(amount), expense_type: typeId || undefined, notes: notes.trim() || undefined };
      if (editing) {
        await apiRequest(`/owner/expenses/${editing.id}`, { method: 'PUT', body });
        showToast('Expense updated!');
      } else {
        await apiRequest('/owner/expenses', { method: 'POST', body });
        showToast('Expense logged!');
      }
      await hapticSuccess();
      setModalOpen(false);
      load();
    } catch (err: any) {
      await hapticError();
      showToast(err?.message || 'Could not save expense.', 'error');
    } finally {
      setSaving(false);
    }
  };

  const handleDelete = (ex: any) => {
    Alert.alert('Delete Expense', `Delete "${ex.title}"?`, [
      { text: 'Cancel', style: 'cancel' },
      {
        text: 'Delete',
        style: 'destructive',
        onPress: async () => {
          try {
            await apiRequest(`/owner/expenses/${ex.id}`, { method: 'DELETE' });
            await hapticSuccess();
            showToast('Expense deleted.');
            setModalOpen(false);
            load();
          } catch (err: any) {
            showToast(err?.message || 'Delete failed.', 'error');
          }
        },
      },
    ]);
  };

  const s = data?.summary;

  return (
    <SafeAreaView style={[styles.safe, { backgroundColor: theme.bg }]}>
      <ScrollView
        contentContainerStyle={styles.scroll}
        refreshControl={
          <RefreshControl refreshing={refreshing} onRefresh={() => { setRefreshing(true); load(); }} tintColor={theme.primary} />
        }
      >
        <TouchableOpacity
          style={[styles.primaryBtn, { backgroundColor: theme.primary }]}
          onPress={openCreate}
        >
          <Text style={{ color: theme.primaryInk, fontWeight: '700', fontSize: 14.5 }}>+ Log New Expense</Text>
        </TouchableOpacity>

        {loading ? (
          <ListSkeleton theme={theme} />
        ) : (
          <>
            {s ? (
              <View style={[styles.card, { backgroundColor: theme.surface, borderColor: theme.primary }]}>
                <Text style={[styles.eyebrow, { color: theme.primary }]}>CASH REGISTER SUMMARY</Text>
                <View style={styles.rowBetween}>
                  <Text style={{ color: theme.textSecondary }}>Today Net (In - Out)</Text>
                  <Text style={{ color: s.today_net >= 0 ? theme.success : theme.danger, fontWeight: '800', fontSize: 16 }}>
                    {branding.currency_symbol}{s.today_net}
                  </Text>
                </View>
                <View style={[styles.rowBetween, { marginTop: 6 }]}>
                  <Text style={{ color: theme.textMuted, fontSize: 12.5 }}>
                    Month Income: {branding.currency_symbol}{s.month_income}
                  </Text>
                  <Text style={{ color: theme.textMuted, fontSize: 12.5 }}>
                    Expense: {branding.currency_symbol}{s.month_expense}
                  </Text>
                </View>
              </View>
            ) : null}

            {(data?.expenses || []).length === 0 ? (
              <Text style={{ color: theme.textMuted, textAlign: 'center', marginTop: 20 }}>No expenses logged yet.</Text>
            ) : (
              data.expenses.map((ex: any) => (
                <TouchableOpacity key={ex.id} style={[styles.row, { backgroundColor: theme.surface, borderColor: theme.border }]} onPress={() => openEdit(ex)}>
                  <View style={styles.rowBetween}>
                    <Text style={{ color: theme.text, fontWeight: '600', fontSize: 15 }}>{ex.title}</Text>
                    <Text style={{ color: theme.danger, fontWeight: '700' }}>
                      -{branding.currency_symbol}{ex.amount}
                    </Text>
                  </View>
                  <Text style={{ color: theme.textMuted, fontSize: 12, marginTop: 3 }}>
                    {ex.category} &middot; {ex.date} &middot; Tap to edit
                  </Text>
                </TouchableOpacity>
              ))
            )}
          </>
        )}
      </ScrollView>

      <Modal visible={modalOpen} transparent animationType="slide" onRequestClose={() => setModalOpen(false)}>
        <KeyboardAvoidingView behavior={Platform.OS === 'ios' ? 'padding' : undefined} style={styles.modalOverlay}>
          <View style={[styles.modalSheet, { backgroundColor: theme.surface, borderColor: theme.border }]}>
            <View style={styles.rowBetween}>
              <Text style={[styles.modalTitle, { color: theme.text }]}>{editing ? 'Edit Expense' : 'Log Expense'}</Text>
              <TouchableOpacity onPress={() => setModalOpen(false)}>
                <Text style={{ color: theme.textMuted, fontWeight: '600' }}>Close</Text>
              </TouchableOpacity>
            </View>
            {(data?.types || []).length > 0 ? (
              <>
                <Text style={[styles.label, { color: theme.textSecondary }]}>Category</Text>
                <View style={styles.chipRow}>
                  {data.types.map((t: any) => (
                    <TouchableOpacity
                      key={t.id}
                      style={[styles.chip, { backgroundColor: typeId === t.id ? theme.primary : theme.bg, borderColor: typeId === t.id ? theme.primary : theme.border }]}
                      onPress={() => setTypeId(t.id)}
                    >
                      <Text style={{ color: typeId === t.id ? theme.primaryInk : theme.textSecondary, fontSize: 12, fontWeight: '600' }}>{t.title}</Text>
                    </TouchableOpacity>
                  ))}
                </View>
              </>
            ) : null}
            <Text style={[styles.label, { color: theme.textSecondary }]}>Title *</Text>
            <TextInput
              style={[styles.input, { backgroundColor: theme.bg, borderColor: theme.border, color: theme.text }]}
              placeholder="e.g. Electricity Bill / Cleaning"
              placeholderTextColor={theme.textMuted}
              value={title}
              onChangeText={setTitle}
            />
            <Text style={[styles.label, { color: theme.textSecondary }]}>Amount ({branding.currency_symbol}) *</Text>
            <TextInput
              style={[styles.input, { backgroundColor: theme.bg, borderColor: theme.border, color: theme.text }]}
              keyboardType="numeric"
              placeholder="500"
              placeholderTextColor={theme.textMuted}
              value={amount}
              onChangeText={setAmount}
            />
            <Text style={[styles.label, { color: theme.textSecondary }]}>Notes</Text>
            <TextInput
              style={[styles.input, { backgroundColor: theme.bg, borderColor: theme.border, color: theme.text }]}
              placeholder="Optional receipt notes"
              placeholderTextColor={theme.textMuted}
              value={notes}
              onChangeText={setNotes}
            />
            <TouchableOpacity
              style={[styles.primaryBtn, { backgroundColor: theme.primary, marginTop: 18, opacity: saving ? 0.6 : 1 }]}
              onPress={handleSave}
              disabled={saving}
            >
              {saving ? <ActivityIndicator color={theme.primaryInk} /> : (
                <Text style={{ color: theme.primaryInk, fontWeight: '700' }}>{editing ? 'Save Changes' : 'Save Expense'}</Text>
              )}
            </TouchableOpacity>
            {editing ? (
              <TouchableOpacity
                style={{ borderRadius: 12, paddingVertical: 12, alignItems: 'center', borderWidth: 1.2, borderColor: theme.danger }}
                onPress={() => handleDelete(editing)}
              >
                <Text style={{ color: theme.danger, fontWeight: '700' }}>Delete Expense</Text>
              </TouchableOpacity>
            ) : null}
          </View>
        </KeyboardAvoidingView>
      </Modal>
    </SafeAreaView>
  );
}

// ─── 2. TODAY'S LIVE ATTENDANCE FEED & MANUAL CHECK-IN ────────────────────────

export function AttendanceFeedScreen() {
  const { user, theme } = useAuth();
  const { showToast } = useToast();
  const isOwner = user?.role === 'owner' || user?.role === 'super_admin';
  const navigation = useNavigation<any>();
  const [data, setData] = useState<any>(null);
  const [loading, setLoading] = useState(true);
  const [refreshing, setRefreshing] = useState(false);

  const [pickOpen, setPickOpen] = useState(false);
  const [query, setQuery] = useState('');
  const [members, setMembers] = useState<any[]>([]);

  const load = useCallback(async () => {
    try {
      const res = await apiRequest('/attendance/today');
      setData(res);
    } finally {
      setLoading(false);
      setRefreshing(false);
    }
  }, []);

  useEffect(() => {
    load();
  }, [load]);

  const searchMembers = useCallback(async (q: string) => {
    try {
      const res = await apiRequest(`/owner/members?q=${encodeURIComponent(q)}`);
      setMembers(res.members || []);
    } catch {
      // ignore
    }
  }, []);

  useEffect(() => {
    if (pickOpen) searchMembers(query);
  }, [pickOpen, query, searchMembers]);

  const checkInMember = async (member: any) => {
    try {
      const res = await apiRequest<{ message: string }>('/attendance/manual', {
        method: 'POST',
        body: { user_id: member.id },
      });
      await hapticSuccess();
      setPickOpen(false);
      Alert.alert('Checked In', res.message);
      load();
    } catch (err: any) {
      await hapticError();
      Alert.alert('Failed', err?.message || 'Unable to check in.');
    }
  };

  const checkoutRecord = async (r: any) => {
    try {
      const res = await apiRequest<{ message: string }>(`/attendance/${r.id}/checkout`, { method: 'POST' });
      await hapticSuccess();
      showToast(res.message);
      load();
    } catch (err: any) {
      showToast(err?.message || 'Checkout failed.', 'error');
    }
  };

  const deleteRecord = (r: any) => {
    Alert.alert('Remove Check-In', `Delete check-in for ${r.member_name}?`, [
      { text: 'Cancel', style: 'cancel' },
      {
        text: 'Delete',
        style: 'destructive',
        onPress: async () => {
          try {
            await apiRequest(`/attendance/${r.id}`, { method: 'DELETE' });
            await hapticSuccess();
            showToast('Check-in removed.');
            load();
          } catch (err: any) {
            showToast(err?.message || 'Delete failed.', 'error');
          }
        },
      },
    ]);
  };

  return (
    <SafeAreaView style={[styles.safe, { backgroundColor: theme.bg }]}>
      <ScrollView
        contentContainerStyle={styles.scroll}
        refreshControl={
          <RefreshControl refreshing={refreshing} onRefresh={() => { setRefreshing(true); load(); }} tintColor={theme.primary} />
        }
      >
        <TouchableOpacity
          style={[styles.primaryBtn, { backgroundColor: theme.primary }]}
          onPress={() => { hapticTap(); setPickOpen(true); }}
        >
          <Text style={{ color: theme.primaryInk, fontWeight: '700', fontSize: 14.5 }}>+ Manual Member Check-In</Text>
        </TouchableOpacity>

        <Text style={{ color: theme.textMuted, fontSize: 12.5, marginBottom: 12 }}>
          {data?.date || 'Today'} &middot; {data?.count ?? 0} member(s) checked in
        </Text>

        {loading ? (
          <ListSkeleton theme={theme} />
        ) : (data?.records || []).length === 0 ? (
          <Text style={{ color: theme.textMuted, textAlign: 'center', marginTop: 20 }}>No check-ins yet today.</Text>
        ) : (
          data.records.map((r: any) => (
            <View
              key={r.id}
              style={[styles.row, { backgroundColor: theme.surface, borderColor: theme.border }]}
            >
              <TouchableOpacity onPress={() => navigation.navigate('MemberDetail', { memberId: r.user_id })}>
                <View style={styles.rowBetween}>
                  <Text style={{ color: theme.text, fontWeight: '600', fontSize: 15 }}>{r.member_name}</Text>
                  <Text style={{ color: theme.primary, fontWeight: '700', fontSize: 12.5 }}>
                    In {r.checked_in_time}{r.checked_out_time ? ` • Out ${r.checked_out_time}` : ''}
                  </Text>
                </View>
                {r.notes ? <Text style={{ color: theme.textMuted, fontSize: 12, marginTop: 2 }}>{r.notes}</Text> : null}
              </TouchableOpacity>
              <View style={[styles.chipRow, { marginTop: 8 }]}>
                {!r.checked_out_time ? (
                  <TouchableOpacity
                    style={[styles.miniBtn, { borderColor: theme.primary, backgroundColor: 'rgba(247,172,43,0.12)' }]}
                    onPress={() => checkoutRecord(r)}
                  >
                    <Text style={{ color: theme.primary, fontSize: 11.5, fontWeight: '700' }}>Mark Check-Out</Text>
                  </TouchableOpacity>
                ) : null}
                {isOwner ? (
                  <TouchableOpacity
                    style={[styles.miniBtn, { borderColor: theme.danger }]}
                    onPress={() => deleteRecord(r)}
                  >
                    <Text style={{ color: theme.danger, fontSize: 11.5, fontWeight: '600' }}>Delete</Text>
                  </TouchableOpacity>
                ) : null}
              </View>
            </View>
          ))
        )}
      </ScrollView>

      <Modal visible={pickOpen} transparent animationType="slide" onRequestClose={() => setPickOpen(false)}>
        <View style={styles.modalOverlay}>
          <View style={[styles.modalSheet, { backgroundColor: theme.surface, borderColor: theme.border, maxHeight: '75%' }]}>
            <View style={styles.rowBetween}>
              <Text style={[styles.modalTitle, { color: theme.text }]}>Select Member to Check In</Text>
              <TouchableOpacity onPress={() => setPickOpen(false)}>
                <Text style={{ color: theme.textMuted, fontWeight: '600' }}>Close</Text>
              </TouchableOpacity>
            </View>
            <TextInput
              style={[styles.input, { backgroundColor: theme.bg, borderColor: theme.border, color: theme.text, marginBottom: 10 }]}
              placeholder="Search member name or phone..."
              placeholderTextColor={theme.textMuted}
              value={query}
              onChangeText={setQuery}
            />
            <ScrollView>
              {members.map((m) => (
                <TouchableOpacity
                  key={m.id}
                  style={[styles.row, { backgroundColor: theme.bg, borderColor: theme.border }]}
                  onPress={() => checkInMember(m)}
                >
                  <Text style={{ color: theme.text, fontWeight: '600' }}>{m.name}</Text>
                  <Text style={{ color: theme.textMuted, fontSize: 12 }}>{m.plan} {m.phone ? `• ${m.phone}` : ''}</Text>
                </TouchableOpacity>
              ))}
            </ScrollView>
          </View>
        </View>
      </Modal>
    </SafeAreaView>
  );
}

// ─── 3. REVENUE & ATTENDANCE REPORTS SCREEN ───────────────────────────────────

export function ReportsScreen() {
  const { branding, theme } = useAuth();
  const [data, setData] = useState<any>(null);
  const [loading, setLoading] = useState(true);

  const load = useCallback(async () => {
    try {
      const res = await apiRequest('/owner/reports');
      setData(res);
    } finally {
      setLoading(false);
    }
  }, []);

  useEffect(() => {
    load();
  }, [load]);

  const days = data?.last_7_days || [];
  const maxMoney = Math.max(1, ...days.map((d: any) => Math.max(d.income, d.expense)));
  const maxCheckins = Math.max(1, ...days.map((d: any) => d.checkins));

  return (
    <SafeAreaView style={[styles.safe, { backgroundColor: theme.bg }]}>
      <ScrollView contentContainerStyle={styles.scroll}>
        {loading ? (
          <ListSkeleton theme={theme} />
        ) : (
          <>
            <View style={[styles.card, { backgroundColor: theme.surface, borderColor: theme.primary }]}>
              <Text style={[styles.eyebrow, { color: theme.primary }]}>THIS MONTH PERFORMANCE</Text>
              <View style={styles.kpiRow}>
                <View style={styles.kpiCol}>
                  <Text style={{ color: theme.success, fontSize: 19, fontWeight: '800' }}>
                    {branding.currency_symbol}{data?.monthly?.income ?? 0}
                  </Text>
                  <Text style={{ color: theme.textMuted, fontSize: 11.5 }}>Income</Text>
                </View>
                <View style={styles.kpiCol}>
                  <Text style={{ color: theme.danger, fontSize: 19, fontWeight: '800' }}>
                    {branding.currency_symbol}{data?.monthly?.expense ?? 0}
                  </Text>
                  <Text style={{ color: theme.textMuted, fontSize: 11.5 }}>Expense</Text>
                </View>
                <View style={styles.kpiCol}>
                  <Text style={{ color: theme.primary, fontSize: 19, fontWeight: '800' }}>
                    {branding.currency_symbol}{data?.monthly?.net_profit ?? 0}
                  </Text>
                  <Text style={{ color: theme.textMuted, fontSize: 11.5 }}>Net Profit</Text>
                </View>
              </View>
              <View style={[styles.rowBetween, { marginTop: 12, paddingTop: 10, borderTopWidth: 1, borderTopColor: 'rgba(255,255,255,0.08)' }]}>
                <Text style={{ color: theme.textSecondary, fontSize: 12.5 }}>
                  Check-Ins: {data?.monthly?.checkins ?? 0}
                </Text>
                <Text style={{ color: theme.textSecondary, fontSize: 12.5 }}>
                  New Members: {data?.monthly?.new_members ?? 0}
                </Text>
              </View>
            </View>

            {/* 7-Day Revenue vs Expense Chart */}
            <View style={[styles.card, { backgroundColor: theme.surface, borderColor: theme.border }]}>
              <Text style={{ color: theme.text, fontWeight: '700', marginBottom: 14 }}>
                Last 7 Days: Income (Green) vs Expense (Red)
              </Text>
              <View style={styles.chartRow}>
                {days.map((d: any) => (
                  <View key={d.date} style={styles.barGroup}>
                    <View style={styles.barsWrap}>
                      <View style={[styles.bar, { height: Math.max(4, (d.income / maxMoney) * 90), backgroundColor: theme.success }]} />
                      <View style={[styles.bar, { height: Math.max(4, (d.expense / maxMoney) * 90), backgroundColor: theme.danger }]} />
                    </View>
                    <Text style={{ color: theme.textMuted, fontSize: 10.5, marginTop: 6 }}>{d.label}</Text>
                  </View>
                ))}
              </View>
            </View>

            {/* 7-Day Attendance Chart */}
            <View style={[styles.card, { backgroundColor: theme.surface, borderColor: theme.border }]}>
              <Text style={{ color: theme.text, fontWeight: '700', marginBottom: 14 }}>
                Last 7 Days Check-Ins
              </Text>
              <View style={styles.chartRow}>
                {days.map((d: any) => (
                  <View key={d.date} style={styles.barGroup}>
                    <Text style={{ color: theme.primary, fontSize: 10, marginBottom: 4 }}>{d.checkins}</Text>
                    <View style={[styles.barWide, { height: Math.max(6, (d.checkins / maxCheckins) * 80), backgroundColor: theme.primary }]} />
                    <Text style={{ color: theme.textMuted, fontSize: 10.5, marginTop: 6 }}>{d.label}</Text>
                  </View>
                ))}
              </View>
            </View>
          </>
        )}
      </ScrollView>
    </SafeAreaView>
  );
}

// ─── 4. CRM PIPELINE SCREEN (STATUS + 1-TAP CONVERT TO MEMBER) ────────────────

export function CrmPipelineScreen() {
  const { branding, theme } = useAuth();
  const [enquiries, setEnquiries] = useState<any[]>([]);
  const [filter, setFilter] = useState<string>('all');
  const [loading, setLoading] = useState(true);
  const [refreshing, setRefreshing] = useState(false);

  const load = useCallback(async () => {
    try {
      const res = await apiRequest('/owner/enquiries');
      setEnquiries(res.enquiries || []);
    } finally {
      setLoading(false);
      setRefreshing(false);
    }
  }, []);

  useEffect(() => {
    load();
  }, [load]);

  const changeStatus = async (id: number, status: string) => {
    try {
      await apiRequest(`/owner/enquiries/${id}/status`, { method: 'POST', body: { status } });
      await hapticSuccess();
      load();
    } catch (err: any) {
      await hapticError();
      Alert.alert('Failed', err?.message || 'Could not update status.');
    }
  };

  const convertLead = (lead: any) => {
    Alert.alert(
      'Convert to Member',
      `Create a member account for ${lead.name}?`,
      [
        { text: 'Cancel', style: 'cancel' },
        {
          text: 'Convert Now',
          onPress: async () => {
            try {
              const res = await apiRequest<{ message: string }>(`/owner/enquiries/${lead.id}/convert`, { method: 'POST' });
              await hapticSuccess();
              Alert.alert('Converted!', res.message);
              load();
            } catch (err: any) {
              await hapticError();
              Alert.alert('Could Not Convert', err?.message || 'Conversion failed.');
            }
          },
        },
      ]
    );
  };

  const filtered = filter === 'all' ? enquiries : enquiries.filter((e) => (e.status || 'new') === filter);

  return (
    <SafeAreaView style={[styles.safe, { backgroundColor: theme.bg }]}>
      <View style={{ paddingHorizontal: 18, paddingTop: 14 }}>
        <ScrollView horizontal showsHorizontalScrollIndicator={false} contentContainerStyle={{ gap: 8, paddingBottom: 8 }}>
          {['all', 'new', 'follow_up', 'converted', 'lost'].map((st) => (
            <TouchableOpacity
              key={st}
              style={[
                styles.chip,
                {
                  backgroundColor: filter === st ? theme.primary : theme.surface,
                  borderColor: filter === st ? theme.primary : theme.border,
                },
              ]}
              onPress={() => { hapticTap(); setFilter(st); }}
            >
              <Text style={{ color: filter === st ? theme.primaryInk : theme.textSecondary, fontWeight: '700', fontSize: 12, textTransform: 'uppercase' }}>
                {st.replace('_', ' ')}
              </Text>
            </TouchableOpacity>
          ))}
        </ScrollView>
      </View>

      <ScrollView
        contentContainerStyle={styles.scroll}
        refreshControl={
          <RefreshControl refreshing={refreshing} onRefresh={() => { setRefreshing(true); load(); }} tintColor={theme.primary} />
        }
      >
        {loading ? (
          <ListSkeleton theme={theme} />
        ) : filtered.length === 0 ? (
          <Text style={{ color: theme.textMuted, textAlign: 'center', marginTop: 24 }}>No leads in this stage.</Text>
        ) : (
          filtered.map((e) => (
            <View key={e.id} style={[styles.row, { backgroundColor: theme.surface, borderColor: theme.border }]}>
              <View style={styles.rowBetween}>
                <Text style={{ color: theme.text, fontWeight: '700', fontSize: 15 }}>{e.name}</Text>
                <Text style={{ color: theme.primary, fontSize: 11, fontWeight: '700', textTransform: 'uppercase' }}>
                  {(e.status || 'new').replace('_', ' ')}
                </Text>
              </View>
              <Text style={{ color: theme.textSecondary, fontSize: 12.5, marginTop: 2 }}>
                {e.contact_number || e.email || '—'} &middot; {e.source || 'Enquiry'}
              </Text>
              <Text style={{ color: theme.textMuted, fontSize: 12, marginTop: 2 }}>{e.subject}</Text>

              <View style={[styles.chipRow, { marginTop: 10 }]}>
                {e.contact_number ? (
                  <TouchableOpacity
                    style={[styles.miniBtn, { borderColor: theme.success }]}
                    onPress={() => openWhatsApp(e.contact_number, `Hi ${e.name}, following up from ${branding.name}!`)}
                  >
                    <Text style={{ color: theme.success, fontSize: 11.5, fontWeight: '700' }}>💬 WhatsApp</Text>
                  </TouchableOpacity>
                ) : null}
                {e.status !== 'follow_up' ? (
                  <TouchableOpacity
                    style={[styles.miniBtn, { borderColor: theme.border }]}
                    onPress={() => changeStatus(e.id, 'follow_up')}
                  >
                    <Text style={{ color: theme.textSecondary, fontSize: 11.5, fontWeight: '600' }}>Mark Follow-Up</Text>
                  </TouchableOpacity>
                ) : null}
                {e.status !== 'converted' ? (
                  <TouchableOpacity
                    style={[styles.miniBtn, { borderColor: theme.primary, backgroundColor: 'rgba(247,172,43,0.14)' }]}
                    onPress={() => convertLead(e)}
                  >
                    <Text style={{ color: theme.primary, fontSize: 11.5, fontWeight: '700' }}>⚡ Convert Member</Text>
                  </TouchableOpacity>
                ) : null}
              </View>
            </View>
          ))
        )}
      </ScrollView>
    </SafeAreaView>
  );
}

const styles = StyleSheet.create({
  safe: { flex: 1 },
  scroll: { padding: 18, paddingBottom: 40 },
  primaryBtn: { borderRadius: 12, paddingVertical: 13, alignItems: 'center', marginBottom: 14 },
  card: { borderRadius: 14, borderWidth: 1, padding: 16, marginBottom: 14 },
  eyebrow: { fontSize: 11, fontWeight: '700', letterSpacing: 1.1, marginBottom: 8 },
  row: { borderRadius: 12, borderWidth: 1, padding: 14, marginBottom: 10 },
  rowBetween: { flexDirection: 'row', justifyContent: 'space-between', alignItems: 'center' },
  kpiRow: { flexDirection: 'row', justifyContent: 'space-between' },
  kpiCol: { alignItems: 'center', flex: 1 },
  chartRow: { flexDirection: 'row', justifyContent: 'space-between', alignItems: 'flex-end', height: 118 },
  barGroup: { alignItems: 'center', flex: 1 },
  barsWrap: { flexDirection: 'row', alignItems: 'flex-end', gap: 3 },
  bar: { width: 9, borderRadius: 4 },
  barWide: { width: 18, borderRadius: 5 },
  chipRow: { flexDirection: 'row', flexWrap: 'wrap', gap: 8 },
  chip: { paddingHorizontal: 12, paddingVertical: 7, borderRadius: 999, borderWidth: 1 },
  miniBtn: { paddingHorizontal: 10, paddingVertical: 6, borderRadius: 8, borderWidth: 1 },
  modalOverlay: { flex: 1, backgroundColor: 'rgba(0,0,0,0.68)', justifyContent: 'flex-end' },
  modalSheet: { borderTopLeftRadius: 22, borderTopRightRadius: 22, borderWidth: 1, padding: 20, paddingBottom: 32 },
  modalTitle: { fontSize: 18, fontWeight: '700', marginBottom: 12 },
  label: { fontSize: 12.5, fontWeight: '600', marginTop: 10, marginBottom: 5 },
  input: { borderWidth: 1, borderRadius: 10, paddingHorizontal: 13, paddingVertical: 10, fontSize: 14.5 },
});
