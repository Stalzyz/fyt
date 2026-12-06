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
import { Ionicons } from '@expo/vector-icons';
import { apiRequest } from '../../api/client';
import { ListSkeleton } from '../../components/SkeletonCard';
import {
  ActionEmptyState,
  FabButton,
  formatHumanDate,
  formatTime12h,
  InitialsAvatar,
  PopupCardModal,
} from '../../components/UiPrimitives';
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
    setTypeId(Number(ex.expense_type || 0));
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
        contentContainerStyle={[styles.scroll, { paddingBottom: 96 }]}
        refreshControl={
          <RefreshControl refreshing={refreshing} onRefresh={() => { setRefreshing(true); load(); }} tintColor={theme.primary} />
        }
      >
        {loading ? (
          <ListSkeleton theme={theme} />
        ) : (
          <>
            {s ? (
              <View style={[styles.statStrip, { backgroundColor: theme.surface }]}>
                <View style={styles.statCol}>
                  <Text style={[styles.statVal, { color: s.today_net >= 0 ? theme.success : theme.danger }]}>
                    {branding.currency_symbol}{s.today_net}
                  </Text>
                  <Text style={[styles.statLbl, { color: theme.textSecondary }]}>Today Net</Text>
                </View>
                <View style={[styles.statDivider, { backgroundColor: theme.border }]} />
                <View style={styles.statCol}>
                  <Text style={[styles.statVal, { color: theme.text }]}>
                    {branding.currency_symbol}{s.month_income}
                  </Text>
                  <Text style={[styles.statLbl, { color: theme.textSecondary }]}>Month In</Text>
                </View>
                <View style={[styles.statDivider, { backgroundColor: theme.border }]} />
                <View style={styles.statCol}>
                  <Text style={[styles.statVal, { color: theme.danger }]}>
                    {branding.currency_symbol}{s.month_expense}
                  </Text>
                  <Text style={[styles.statLbl, { color: theme.textSecondary }]}>Month Out</Text>
                </View>
              </View>
            ) : null}

            {(data?.expenses || []).length === 0 ? (
              <ActionEmptyState
                icon="wallet-outline"
                title="No Expenses Yet"
                subtitle="Tap + to log rent, utilities, salaries, or daily gym supplies."
                actionLabel="Log First Expense"
                onAction={openCreate}
                theme={theme}
              />
            ) : (
              data.expenses.map((ex: any) => (
                <TouchableOpacity
                  key={ex.id}
                  activeOpacity={0.7}
                  style={[styles.cleanRow, { backgroundColor: theme.surface }]}
                  onPress={() => openEdit(ex)}
                >
                  <View style={{ flex: 1 }}>
                    <Text style={{ color: theme.text, fontWeight: '600', fontSize: 15.5 }}>{ex.title}</Text>
                    <Text style={{ color: theme.textSecondary, fontSize: 12.5, marginTop: 2 }}>
                      {ex.category} &middot; {formatHumanDate(ex.date)}
                    </Text>
                  </View>
                  <Text style={{ color: theme.danger, fontWeight: '700', fontSize: 15, marginRight: 6, fontVariant: ['tabular-nums'] }}>
                    -{branding.currency_symbol}{ex.amount}
                  </Text>
                  <Ionicons name="chevron-forward" size={16} color={theme.textMuted} />
                </TouchableOpacity>
              ))
            )}
          </>
        )}
      </ScrollView>

      <FabButton onPress={openCreate} theme={theme} />

      <PopupCardModal
        visible={modalOpen}
        title={editing ? 'Edit Expense' : 'New Expense'}
        onClose={() => setModalOpen(false)}
        theme={theme}
      >
        {(data?.types || []).length > 0 ? (
          <>
            <Text style={[styles.label, { color: theme.textSecondary }]}>Category</Text>
            <View style={styles.chipRow}>
              {data.types.map((t: any) => (
                <TouchableOpacity
                  key={t.id}
                  style={[styles.chip, { backgroundColor: typeId === t.id ? theme.primary : theme.surfaceElevated, borderColor: 'transparent' }]}
                  onPress={() => setTypeId(t.id)}
                >
                  <Text style={{ color: typeId === t.id ? theme.primaryInk : theme.textSecondary, fontSize: 12.5, fontWeight: '600' }}>{t.title}</Text>
                </TouchableOpacity>
              ))}
            </View>
          </>
        ) : null}
        <Text style={[styles.label, { color: theme.textSecondary }]}>Title</Text>
        <TextInput
          style={[styles.input, { backgroundColor: theme.surfaceElevated, borderColor: 'transparent', color: theme.text }]}
          placeholder="Electricity Bill / Cleaning"
          placeholderTextColor={theme.textMuted}
          value={title}
          onChangeText={setTitle}
        />
        <Text style={[styles.label, { color: theme.textSecondary }]}>Amount ({branding.currency_symbol})</Text>
        <TextInput
          style={[styles.input, { backgroundColor: theme.surfaceElevated, borderColor: 'transparent', color: theme.text }]}
          keyboardType="numeric"
          placeholder="500"
          placeholderTextColor={theme.textMuted}
          value={amount}
          onChangeText={setAmount}
        />
        <Text style={[styles.label, { color: theme.textSecondary }]}>Notes</Text>
        <TextInput
          style={[styles.input, { backgroundColor: theme.surfaceElevated, borderColor: 'transparent', color: theme.text }]}
          placeholder="Optional receipt notes"
          placeholderTextColor={theme.textMuted}
          value={notes}
          onChangeText={setNotes}
        />
        <TouchableOpacity
          style={[styles.primaryBtn, { backgroundColor: theme.primary, marginTop: 18, marginBottom: 4, opacity: saving ? 0.6 : 1 }]}
          onPress={handleSave}
          disabled={saving}
        >
          {saving ? <ActivityIndicator color={theme.primaryInk} /> : (
            <Text style={{ color: theme.primaryInk, fontWeight: '700', fontSize: 15 }}>{editing ? 'Save Changes' : 'Save Expense'}</Text>
          )}
        </TouchableOpacity>
        {editing ? (
          <TouchableOpacity
            style={{ borderRadius: 12, paddingVertical: 12, alignItems: 'center', marginTop: 6 }}
            onPress={() => handleDelete(editing)}
          >
            <Text style={{ color: theme.danger, fontWeight: '600', fontSize: 14.5 }}>Delete Expense</Text>
          </TouchableOpacity>
        ) : null}
      </PopupCardModal>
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
  const [visitFilter, setVisitFilter] = useState<'all' | 'in' | 'out'>('all');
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
      const res = await apiRequest(`/coach/members?q=${encodeURIComponent(q)}`);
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

  const allRecords = data?.records || [];
  const inGymCount = allRecords.filter((r: any) => !r.checked_out_time).length;
  const visibleRecords = allRecords.filter((r: any) => {
    if (visitFilter === 'in') return !r.checked_out_time;
    if (visitFilter === 'out') return !!r.checked_out_time;
    return true;
  });

  const openRowMenu = (r: any) => {
    hapticTap();
    const actions: any[] = [
      { text: 'View Member Profile', onPress: () => navigation.navigate('MemberDetail', { memberId: r.user_id }) },
    ];
    if (!r.checked_out_time) {
      actions.push({ text: 'Mark Check-Out', onPress: () => checkoutRecord(r) });
    }
    if (isOwner) {
      actions.push({ text: 'Delete Check-In', style: 'destructive', onPress: () => deleteRecord(r) });
    }
    actions.push({ text: 'Cancel', style: 'cancel' });
    Alert.alert(r.member_name, `Checked in at ${formatTime12h(r.checked_in_time)}`, actions);
  };

  return (
    <SafeAreaView style={[styles.safe, { backgroundColor: theme.bg }]}>
      <ScrollView
        contentContainerStyle={[styles.scroll, { paddingBottom: 96 }]}
        refreshControl={
          <RefreshControl refreshing={refreshing} onRefresh={() => { setRefreshing(true); load(); }} tintColor={theme.primary} />
        }
      >
        {/* Top 2-Stat Gym Floor Pulse */}
        <View style={[styles.statStrip, { backgroundColor: theme.surface }]}>
          <View style={styles.statCol}>
            <Text style={[styles.statVal, { color: theme.success }]}>{inGymCount}</Text>
            <Text style={[styles.statLbl, { color: theme.textSecondary }]}>In Gym Now</Text>
          </View>
          <View style={[styles.statDivider, { backgroundColor: theme.border }]} />
          <View style={styles.statCol}>
            <Text style={[styles.statVal, { color: theme.text }]}>{allRecords.length}</Text>
            <Text style={[styles.statLbl, { color: theme.textSecondary }]}>Total Today</Text>
          </View>
          <View style={[styles.statDivider, { backgroundColor: theme.border }]} />
          <View style={styles.statCol}>
            <Text style={[styles.statVal, { color: theme.primary, fontSize: 15 }]}>
              {formatHumanDate(data?.date || new Date().toISOString().slice(0, 10))}
            </Text>
            <Text style={[styles.statLbl, { color: theme.textSecondary }]}>Date</Text>
          </View>
        </View>

        {/* Filter Segmented Control */}
        <View style={[styles.segTrack, { backgroundColor: theme.surface }]}>
          {(
            [
              ['all', `All (${allRecords.length})`],
              ['in', `In Gym (${inGymCount})`],
              ['out', `Checked Out (${allRecords.length - inGymCount})`],
            ] as const
          ).map(([key, label]) => (
            <TouchableOpacity
              key={key}
              style={[styles.segThumb, visitFilter === key && { backgroundColor: theme.surfaceElevated }]}
              onPress={() => { hapticTap(); setVisitFilter(key); }}
            >
              <Text style={{ color: visitFilter === key ? theme.text : theme.textSecondary, fontSize: 12.5, fontWeight: visitFilter === key ? '600' : '500' }}>
                {label}
              </Text>
            </TouchableOpacity>
          ))}
        </View>

        {loading ? (
          <ListSkeleton theme={theme} />
        ) : visibleRecords.length === 0 ? (
          <ActionEmptyState
            icon="checkmark-circle-outline"
            title={visitFilter === 'all' ? 'No Check-Ins Yet Today' : 'No Matching Visits'}
            subtitle="Tap the + button below to manually check in a walk-in member."
            actionLabel="Manual Check-In"
            onAction={() => setPickOpen(true)}
            theme={theme}
          />
        ) : (
          visibleRecords.map((r: any) => (
            <View key={r.id} style={[styles.cleanRow, { backgroundColor: theme.surface }]}>
              <TouchableOpacity
                activeOpacity={0.7}
                style={{ flexDirection: 'row', alignItems: 'center', flex: 1 }}
                onPress={() => navigation.navigate('MemberDetail', { memberId: r.user_id })}
              >
                <InitialsAvatar name={r.member_name} size={40} />
                <View style={{ marginLeft: 12, flex: 1 }}>
                  <Text style={{ color: theme.text, fontWeight: '600', fontSize: 15.5 }} numberOfLines={1}>
                    {r.member_name}
                  </Text>
                  <Text style={{ color: theme.textSecondary, fontSize: 12.5, marginTop: 2 }}>
                    In {formatTime12h(r.checked_in_time)}
                    {r.checked_out_time ? ` · Out ${formatTime12h(r.checked_out_time)}` : ''}
                  </Text>
                </View>
              </TouchableOpacity>
              {!r.checked_out_time ? (
                <TouchableOpacity
                  style={[styles.softPillBtn, { backgroundColor: theme.surfaceElevated }]}
                  onPress={() => checkoutRecord(r)}
                >
                  <Text style={{ color: theme.primary, fontSize: 12, fontWeight: '600' }}>Check Out</Text>
                </TouchableOpacity>
              ) : null}
              <TouchableOpacity style={{ padding: 6, marginLeft: 4 }} onPress={() => openRowMenu(r)}>
                <Ionicons name="ellipsis-horizontal" size={18} color={theme.textMuted} />
              </TouchableOpacity>
            </View>
          ))
        )}
      </ScrollView>

      <FabButton onPress={() => setPickOpen(true)} theme={theme} />

      <PopupCardModal visible={pickOpen} title="Manual Check-In" onClose={() => setPickOpen(false)} theme={theme}>
        <View style={[styles.searchWrap, { backgroundColor: theme.surfaceElevated }]}>
          <Ionicons name="search" size={16} color={theme.textMuted} />
          <TextInput
            style={{ flex: 1, color: theme.text, fontSize: 15, paddingVertical: 8 }}
            placeholder="Search member name or phone..."
            placeholderTextColor={theme.textMuted}
            value={query}
            onChangeText={setQuery}
          />
        </View>
        {members.length === 0 ? (
          <Text style={{ color: theme.textMuted, textAlign: 'center', paddingVertical: 20 }}>No members found.</Text>
        ) : (
          members.map((m) => (
            <TouchableOpacity
              key={m.id}
              style={[styles.cleanRow, { backgroundColor: theme.surfaceElevated, marginBottom: 8 }]}
              onPress={() => checkInMember(m)}
            >
              <InitialsAvatar name={m.name} size={34} />
              <View style={{ marginLeft: 10, flex: 1 }}>
                <Text style={{ color: theme.text, fontWeight: '600', fontSize: 14.5 }}>{m.name}</Text>
                <Text style={{ color: theme.textSecondary, fontSize: 12 }}>
                  {m.plan} {m.phone ? `· ${m.phone}` : ''}
                </Text>
              </View>
              <Ionicons name="add-circle" size={22} color={theme.primary} />
            </TouchableOpacity>
          ))
        )}
      </PopupCardModal>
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
  const { showToast } = useToast();
  const [enquiries, setEnquiries] = useState<any[]>([]);
  const [filter, setFilter] = useState<string>('all');
  const [loading, setLoading] = useState(true);
  const [refreshing, setRefreshing] = useState(false);

  // New Lead Popup state
  const [leadModalOpen, setLeadModalOpen] = useState(false);
  const [lName, setLName] = useState('');
  const [lPhone, setLPhone] = useState('');
  const [lEmail, setLEmail] = useState('');
  const [lSubject, setLSubject] = useState('Gym Membership Enquiry');
  const [lMessage, setLMessage] = useState('');
  const [savingLead, setSavingLead] = useState(false);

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

  const handleCreateLead = async () => {
    if (!lName.trim() || !lPhone.trim()) {
      showToast('Enter lead name and phone number.', 'error');
      return;
    }
    setSavingLead(true);
    try {
      await apiRequest('/owner/enquiries', {
        method: 'POST',
        body: {
          name: lName.trim(),
          contact_number: lPhone.trim(),
          email: lEmail.trim() || undefined,
          subject: lSubject.trim() || 'Walk-in Enquiry',
          message: lMessage.trim() || undefined,
        },
      });
      await hapticSuccess();
      setLeadModalOpen(false);
      setLName('');
      setLPhone('');
      setLEmail('');
      setLMessage('');
      showToast('Lead added!');
      load();
    } catch (err: any) {
      await hapticError();
      showToast(err?.message || 'Could not add lead.', 'error');
    } finally {
      setSavingLead(false);
    }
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
        contentContainerStyle={[styles.scroll, { paddingBottom: 96 }]}
        refreshControl={
          <RefreshControl refreshing={refreshing} onRefresh={() => { setRefreshing(true); load(); }} tintColor={theme.primary} />
        }
      >
        {loading ? (
          <ListSkeleton theme={theme} />
        ) : filtered.length === 0 ? (
          <ActionEmptyState
            icon="funnel-outline"
            title="No Leads Here"
            subtitle="Tap + below to log a walk-in, phone enquiry, or trial lead."
            actionLabel="Add New Lead"
            onAction={() => setLeadModalOpen(true)}
            theme={theme}
          />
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

      <FabButton onPress={() => setLeadModalOpen(true)} theme={theme} />

      <PopupCardModal
        visible={leadModalOpen}
        title="New Lead"
        onClose={() => setLeadModalOpen(false)}
        theme={theme}
      >
        <Text style={[styles.label, { color: theme.textSecondary }]}>Full Name</Text>
        <TextInput
          style={[styles.input, { backgroundColor: theme.surfaceElevated, borderColor: 'transparent', color: theme.text }]}
          placeholder="Priya Sharma"
          placeholderTextColor={theme.textMuted}
          value={lName}
          onChangeText={setLName}
        />
        <Text style={[styles.label, { color: theme.textSecondary }]}>Phone Number</Text>
        <TextInput
          style={[styles.input, { backgroundColor: theme.surfaceElevated, borderColor: 'transparent', color: theme.text }]}
          placeholder="+91 98765 43210"
          placeholderTextColor={theme.textMuted}
          keyboardType="phone-pad"
          value={lPhone}
          onChangeText={setLPhone}
        />
        <Text style={[styles.label, { color: theme.textSecondary }]}>Email (Optional)</Text>
        <TextInput
          style={[styles.input, { backgroundColor: theme.surfaceElevated, borderColor: 'transparent', color: theme.text }]}
          placeholder="priya@example.com"
          placeholderTextColor={theme.textMuted}
          keyboardType="email-address"
          autoCapitalize="none"
          value={lEmail}
          onChangeText={setLEmail}
        />
        <Text style={[styles.label, { color: theme.textSecondary }]}>Interest</Text>
        <TextInput
          style={[styles.input, { backgroundColor: theme.surfaceElevated, borderColor: 'transparent', color: theme.text }]}
          value={lSubject}
          onChangeText={setLSubject}
        />
        <Text style={[styles.label, { color: theme.textSecondary }]}>Notes</Text>
        <TextInput
          style={[styles.input, { backgroundColor: theme.surfaceElevated, borderColor: 'transparent', color: theme.text, height: 74, textAlignVertical: 'top' }]}
          multiline
          placeholder="Preferred timing or follow-up note..."
          placeholderTextColor={theme.textMuted}
          value={lMessage}
          onChangeText={setLMessage}
        />
        <TouchableOpacity
          style={[styles.primaryBtn, { backgroundColor: theme.primary, marginTop: 18, marginBottom: 4, opacity: savingLead ? 0.6 : 1 }]}
          onPress={handleCreateLead}
          disabled={savingLead}
        >
          {savingLead ? <ActivityIndicator color={theme.primaryInk} /> : (
            <Text style={{ color: theme.primaryInk, fontWeight: '700', fontSize: 15 }}>Save Lead</Text>
          )}
        </TouchableOpacity>
      </PopupCardModal>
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
  statStrip: {
    flexDirection: 'row',
    alignItems: 'center',
    borderRadius: 14,
    paddingVertical: 14,
    paddingHorizontal: 10,
    marginBottom: 14,
  },
  statCol: { flex: 1, alignItems: 'center' },
  statVal: { fontSize: 18, fontWeight: '700', fontVariant: ['tabular-nums'] },
  statLbl: { fontSize: 11.5, marginTop: 2 },
  statDivider: { width: StyleSheet.hairlineWidth, height: 28 },
  segTrack: { flexDirection: 'row', borderRadius: 10, padding: 3, marginBottom: 14 },
  segThumb: { flex: 1, paddingVertical: 7, borderRadius: 8, alignItems: 'center' },
  cleanRow: {
    flexDirection: 'row',
    alignItems: 'center',
    borderRadius: 13,
    padding: 13,
    marginBottom: 10,
  },
  softPillBtn: { paddingHorizontal: 11, paddingVertical: 6, borderRadius: 8 },
  searchWrap: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: 8,
    borderRadius: 10,
    paddingHorizontal: 12,
    marginBottom: 12,
  },
});
