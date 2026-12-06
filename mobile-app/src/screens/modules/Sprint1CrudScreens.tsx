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
  Share,
  StyleSheet,
  Switch,
  Text,
  TextInput,
  TouchableOpacity,
  View,
} from 'react-native';
import { Ionicons } from '@expo/vector-icons';
import { apiRequest } from '../../api/client';
import { ListSkeleton } from '../../components/SkeletonCard';
import { ActionEmptyState, FabButton, InitialsAvatar, PopupCardModal } from '../../components/UiPrimitives';
import { useAuth } from '../../context/AuthContext';
import { useToast } from '../../context/ToastContext';
import { hapticError, hapticSuccess, hapticTap, openWhatsApp } from '../../utils/whatsapp';

const PACKAGES = [
  { key: 'monthly', label: 'Monthly' },
  { key: 'quarterly', label: 'Quarterly' },
  { key: 'half_yearly', label: 'Half-Yearly' },
  { key: 'yearly', label: 'Yearly' },
  { key: 'lifetime', label: 'Lifetime' },
];

// ─── 1. MEMBERSHIP PLANS (FULL CRUD) ──────────────────────────────────────────

export function PlansScreen() {
  const { branding, theme } = useAuth();
  const { showToast } = useToast();
  const [plans, setPlans] = useState<any[]>([]);
  const [loading, setLoading] = useState(true);
  const [refreshing, setRefreshing] = useState(false);

  const [modalOpen, setModalOpen] = useState(false);
  const [editing, setEditing] = useState<any>(null);
  const [title, setTitle] = useState('');
  const [pkg, setPkg] = useState('monthly');
  const [amount, setAmount] = useState('');
  const [notes, setNotes] = useState('');
  const [saving, setSaving] = useState(false);

  const load = useCallback(async () => {
    try {
      const res = await apiRequest('/owner/plans');
      setPlans(res.plans || []);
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
    setPkg('monthly');
    setAmount('');
    setNotes('');
    setModalOpen(true);
  };

  const openEdit = (p: any) => {
    hapticTap();
    setEditing(p);
    setTitle(p.title || '');
    setPkg(p.package || 'monthly');
    setAmount(String(p.amount ?? ''));
    setNotes(p.notes || '');
    setModalOpen(true);
  };

  const handleSave = async () => {
    if (!title.trim() || amount === '') {
      showToast('Enter plan title and price.', 'error');
      return;
    }
    setSaving(true);
    try {
      const body = { title: title.trim(), package: pkg, amount: parseFloat(amount) || 0, notes: notes.trim() };
      if (editing) {
        await apiRequest(`/owner/plans/${editing.id}`, { method: 'PUT', body });
        showToast('Plan updated!');
      } else {
        await apiRequest('/owner/plans', { method: 'POST', body });
        showToast('Membership plan created!');
      }
      await hapticSuccess();
      setModalOpen(false);
      load();
    } catch (err: any) {
      await hapticError();
      showToast(err?.message || 'Could not save plan.', 'error');
    } finally {
      setSaving(false);
    }
  };

  const handleDelete = (p: any) => {
    Alert.alert('Delete Plan', `Delete "${p.title}"?`, [
      { text: 'Cancel', style: 'cancel' },
      {
        text: 'Delete',
        style: 'destructive',
        onPress: async () => {
          try {
            await apiRequest(`/owner/plans/${p.id}`, { method: 'DELETE' });
            await hapticSuccess();
            showToast('Plan deleted.');
            setModalOpen(false);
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
        contentContainerStyle={[styles.scroll, { paddingBottom: 96 }]}
        refreshControl={<RefreshControl refreshing={refreshing} onRefresh={() => { setRefreshing(true); load(); }} tintColor={theme.primary} />}
      >
        {loading ? (
          <ListSkeleton theme={theme} />
        ) : plans.length === 0 ? (
          <ActionEmptyState
            icon="ribbon-outline"
            title="No Membership Plans"
            subtitle="Create your first monthly, quarterly, or annual gym plan."
            actionLabel="Create Plan"
            onAction={openCreate}
            theme={theme}
          />
        ) : (
          plans.map((p) => (
            <TouchableOpacity
              key={p.id}
              activeOpacity={0.7}
              style={[styles.row, { backgroundColor: theme.surface, borderColor: 'transparent', flexDirection: 'row', alignItems: 'center' }]}
              onPress={() => openEdit(p)}
            >
              <View style={{ flex: 1 }}>
                <Text style={{ color: theme.text, fontWeight: '600', fontSize: 15.5 }}>{p.title}</Text>
                <Text style={{ color: theme.textSecondary, fontSize: 12.5, marginTop: 2, textTransform: 'capitalize' }}>
                  {String(p.package || '').replace('_', ' ')}
                </Text>
              </View>
              <Text style={{ color: theme.primary, fontWeight: '700', fontSize: 16, marginRight: 8, fontVariant: ['tabular-nums'] }}>
                {branding.currency_symbol}{p.amount}
              </Text>
              <Ionicons name="chevron-forward" size={16} color={theme.textMuted} />
            </TouchableOpacity>
          ))
        )}
      </ScrollView>

      <FabButton onPress={openCreate} theme={theme} />

      <PopupCardModal
        visible={modalOpen}
        title={editing ? 'Edit Plan' : 'New Membership Plan'}
        onClose={() => setModalOpen(false)}
        theme={theme}
      >
        <Text style={[styles.label, { color: theme.textSecondary }]}>Plan Name</Text>
        <TextInput style={[styles.input, { backgroundColor: theme.surfaceElevated, borderColor: 'transparent', color: theme.text }]} value={title} onChangeText={setTitle} placeholder="Gold Monthly" placeholderTextColor={theme.textMuted} />
        <Text style={[styles.label, { color: theme.textSecondary }]}>Duration</Text>
        <View style={styles.chipRow}>
          {PACKAGES.map((item) => (
            <TouchableOpacity
              key={item.key}
              style={[styles.chip, { backgroundColor: pkg === item.key ? theme.primary : theme.surfaceElevated, borderColor: 'transparent' }]}
              onPress={() => setPkg(item.key)}
            >
              <Text style={{ color: pkg === item.key ? theme.primaryInk : theme.textSecondary, fontWeight: '600', fontSize: 12.5 }}>{item.label}</Text>
            </TouchableOpacity>
          ))}
        </View>
        <Text style={[styles.label, { color: theme.textSecondary }]}>Price ({branding.currency_symbol})</Text>
        <TextInput style={[styles.input, { backgroundColor: theme.surfaceElevated, borderColor: 'transparent', color: theme.text }]} keyboardType="numeric" value={amount} onChangeText={setAmount} placeholder="1500" placeholderTextColor={theme.textMuted} />
        <TouchableOpacity style={[styles.primaryBtn, { backgroundColor: theme.primary, marginTop: 18, marginBottom: 4, opacity: saving ? 0.6 : 1 }]} onPress={handleSave} disabled={saving}>
          {saving ? <ActivityIndicator color={theme.primaryInk} /> : <Text style={{ color: theme.primaryInk, fontWeight: '700', fontSize: 15 }}>{editing ? 'Save Changes' : 'Create Plan'}</Text>}
        </TouchableOpacity>
        {editing ? (
          <TouchableOpacity style={{ paddingVertical: 11, alignItems: 'center', marginTop: 4 }} onPress={() => handleDelete(editing)}>
            <Text style={{ color: theme.danger, fontWeight: '600' }}>Delete Plan</Text>
          </TouchableOpacity>
        ) : null}
      </PopupCardModal>
    </SafeAreaView>
  );
}

// ─── 2. COACHES / TRAINERS (FULL CRUD) ────────────────────────────────────────

export function CoachesScreen() {
  const { branding, theme } = useAuth();
  const { showToast } = useToast();
  const [coaches, setCoaches] = useState<any[]>([]);
  const [loading, setLoading] = useState(true);
  const [refreshing, setRefreshing] = useState(false);

  const [modalOpen, setModalOpen] = useState(false);
  const [editing, setEditing] = useState<any>(null);
  const [name, setName] = useState('');
  const [email, setEmail] = useState('');
  const [phone, setPhone] = useState('');
  const [qualification, setQualification] = useState('');
  const [saving, setSaving] = useState(false);

  const load = useCallback(async () => {
    try {
      const res = await apiRequest('/owner/coaches');
      setCoaches(res.coaches || []);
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
    setName('');
    setEmail('');
    setPhone('');
    setQualification('');
    setModalOpen(true);
  };

  const openEdit = (c: any) => {
    hapticTap();
    setEditing(c);
    setName(c.name || '');
    setEmail(c.email || '');
    setPhone(c.phone || '');
    setQualification(c.qualification || '');
    setModalOpen(true);
  };

  const handleSave = async () => {
    if (!name.trim() || (!editing && !email.trim())) {
      showToast('Enter coach name and email.', 'error');
      return;
    }
    setSaving(true);
    try {
      if (editing) {
        await apiRequest(`/owner/coaches/${editing.id}`, {
          method: 'PUT',
          body: { name: name.trim(), phone_number: phone.trim(), qualification: qualification.trim() },
        });
        showToast('Coach updated!');
      } else {
        await apiRequest('/owner/coaches', {
          method: 'POST',
          body: { name: name.trim(), email: email.trim(), phone_number: phone.trim(), qualification: qualification.trim() },
        });
        showToast('Coach added (password: 123456)!');
      }
      await hapticSuccess();
      setModalOpen(false);
      load();
    } catch (err: any) {
      await hapticError();
      showToast(err?.message || 'Could not save coach.', 'error');
    } finally {
      setSaving(false);
    }
  };

  const handleDelete = (c: any) => {
    Alert.alert('Remove Coach', `Remove ${c.name}?`, [
      { text: 'Cancel', style: 'cancel' },
      {
        text: 'Remove',
        style: 'destructive',
        onPress: async () => {
          try {
            await apiRequest(`/owner/coaches/${c.id}`, { method: 'DELETE' });
            await hapticSuccess();
            showToast('Coach removed.');
            setModalOpen(false);
            load();
          } catch (err: any) {
            showToast(err?.message || 'Could not remove coach.', 'error');
          }
        },
      },
    ]);
  };

  return (
    <SafeAreaView style={[styles.safe, { backgroundColor: theme.bg }]}>
      <ScrollView
        contentContainerStyle={[styles.scroll, { paddingBottom: 96 }]}
        refreshControl={<RefreshControl refreshing={refreshing} onRefresh={() => { setRefreshing(true); load(); }} tintColor={theme.primary} />}
      >
        {loading ? (
          <ListSkeleton theme={theme} />
        ) : coaches.length === 0 ? (
          <ActionEmptyState
            icon="people-outline"
            title="No Coaches Yet"
            subtitle="Add your gym trainers to assign members, workouts, and diet plans."
            actionLabel="Add Coach"
            onAction={openCreate}
            theme={theme}
          />
        ) : (
          coaches.map((c) => (
            <TouchableOpacity
              key={c.id}
              activeOpacity={0.7}
              style={[styles.row, { backgroundColor: theme.surface, borderColor: 'transparent', flexDirection: 'row', alignItems: 'center' }]}
              onPress={() => openEdit(c)}
            >
              <InitialsAvatar name={c.name} size={40} />
              <View style={{ flex: 1, marginLeft: 12 }}>
                <Text style={{ color: theme.text, fontWeight: '600', fontSize: 15.5 }}>{c.name}</Text>
                <Text style={{ color: theme.textSecondary, fontSize: 12.5, marginTop: 1 }}>
                  {c.assigned_members} member(s){c.qualification ? ` · ${c.qualification}` : ''}
                </Text>
              </View>
              {c.phone ? (
                <TouchableOpacity
                  style={{ padding: 8 }}
                  onPress={() => openWhatsApp(c.phone, `Hi Coach ${c.name}, from ${branding.name}`)}
                >
                  <Ionicons name="logo-whatsapp" size={19} color={theme.success} />
                </TouchableOpacity>
              ) : null}
              <Ionicons name="chevron-forward" size={16} color={theme.textMuted} />
            </TouchableOpacity>
          ))
        )}
      </ScrollView>

      <FabButton onPress={openCreate} theme={theme} />

      <PopupCardModal
        visible={modalOpen}
        title={editing ? 'Edit Coach' : 'New Coach'}
        onClose={() => setModalOpen(false)}
        theme={theme}
      >
        <Text style={[styles.label, { color: theme.textSecondary }]}>Full Name</Text>
        <TextInput style={[styles.input, { backgroundColor: theme.surfaceElevated, borderColor: 'transparent', color: theme.text }]} value={name} onChangeText={setName} placeholder="Coach Vikram" placeholderTextColor={theme.textMuted} />
        {!editing ? (
          <>
            <Text style={[styles.label, { color: theme.textSecondary }]}>Email</Text>
            <TextInput style={[styles.input, { backgroundColor: theme.surfaceElevated, borderColor: 'transparent', color: theme.text }]} keyboardType="email-address" autoCapitalize="none" value={email} onChangeText={setEmail} placeholder="vikram@gym.com" placeholderTextColor={theme.textMuted} />
          </>
        ) : null}
        <Text style={[styles.label, { color: theme.textSecondary }]}>Phone</Text>
        <TextInput style={[styles.input, { backgroundColor: theme.surfaceElevated, borderColor: 'transparent', color: theme.text }]} keyboardType="phone-pad" value={phone} onChangeText={setPhone} placeholder="+91 98765 43210" placeholderTextColor={theme.textMuted} />
        <Text style={[styles.label, { color: theme.textSecondary }]}>Specialty</Text>
        <TextInput style={[styles.input, { backgroundColor: theme.surfaceElevated, borderColor: 'transparent', color: theme.text }]} value={qualification} onChangeText={setQualification} placeholder="Strength & Conditioning" placeholderTextColor={theme.textMuted} />
        <TouchableOpacity style={[styles.primaryBtn, { backgroundColor: theme.primary, marginTop: 18, marginBottom: 4, opacity: saving ? 0.6 : 1 }]} onPress={handleSave} disabled={saving}>
          {saving ? <ActivityIndicator color={theme.primaryInk} /> : <Text style={{ color: theme.primaryInk, fontWeight: '700', fontSize: 15 }}>{editing ? 'Save Changes' : 'Add Coach'}</Text>}
        </TouchableOpacity>
        {editing ? (
          <TouchableOpacity style={{ paddingVertical: 11, alignItems: 'center', marginTop: 4 }} onPress={() => handleDelete(editing)}>
            <Text style={{ color: theme.danger, fontWeight: '600' }}>Remove Coach</Text>
          </TouchableOpacity>
        ) : null}
      </PopupCardModal>
    </SafeAreaView>
  );
}

// ─── 3. OUTLETS & QR CHECK-IN SHARING (FULL CRUD) ─────────────────────────────

export function OutletsScreen() {
  const { branding, theme } = useAuth();
  const { showToast } = useToast();
  const [outlets, setOutlets] = useState<any[]>([]);
  const [loading, setLoading] = useState(true);
  const [refreshing, setRefreshing] = useState(false);

  const [modalOpen, setModalOpen] = useState(false);
  const [editing, setEditing] = useState<any>(null);
  const [name, setName] = useState('');
  const [city, setCity] = useState('');
  const [phone, setPhone] = useState('');
  const [isActive, setIsActive] = useState(true);
  const [saving, setSaving] = useState(false);

  const load = useCallback(async () => {
    try {
      const res = await apiRequest('/owner/outlets');
      setOutlets(res.outlets || []);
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
    setName('');
    setCity('');
    setPhone('');
    setIsActive(true);
    setModalOpen(true);
  };

  const openEdit = (o: any) => {
    hapticTap();
    setEditing(o);
    setName(o.name || '');
    setCity(o.city || '');
    setPhone(o.phone || '');
    setIsActive(!!o.is_active);
    setModalOpen(true);
  };

  const handleSave = async () => {
    if (!name.trim()) {
      showToast('Enter outlet name.', 'error');
      return;
    }
    setSaving(true);
    try {
      const body = { name: name.trim(), city: city.trim(), phone: phone.trim(), is_active: isActive };
      if (editing) {
        await apiRequest(`/owner/outlets/${editing.id}`, { method: 'PUT', body });
        showToast('Outlet updated!');
      } else {
        await apiRequest('/owner/outlets', { method: 'POST', body });
        showToast('New outlet created!');
      }
      await hapticSuccess();
      setModalOpen(false);
      load();
    } catch (err: any) {
      await hapticError();
      showToast(err?.message || 'Could not save outlet.', 'error');
    } finally {
      setSaving(false);
    }
  };

  const handleDelete = (o: any) => {
    Alert.alert('Delete Outlet', `Delete "${o.name}"?`, [
      { text: 'Cancel', style: 'cancel' },
      {
        text: 'Delete',
        style: 'destructive',
        onPress: async () => {
          try {
            await apiRequest(`/owner/outlets/${o.id}`, { method: 'DELETE' });
            await hapticSuccess();
            showToast('Outlet deleted.');
            setModalOpen(false);
            load();
          } catch (err: any) {
            showToast(err?.message || 'Delete failed.', 'error');
          }
        },
      },
    ]);
  };

  const shareQr = async (o: any) => {
    hapticTap();
    await Share.share({
      message: `${branding.name} — ${o.name} Check-In QR Link:\n${o.checkin_url}`,
    });
  };

  return (
    <SafeAreaView style={[styles.safe, { backgroundColor: theme.bg }]}>
      <ScrollView
        contentContainerStyle={[styles.scroll, { paddingBottom: 96 }]}
        refreshControl={<RefreshControl refreshing={refreshing} onRefresh={() => { setRefreshing(true); load(); }} tintColor={theme.primary} />}
      >
        {loading ? (
          <ListSkeleton theme={theme} />
        ) : (
          outlets.map((o) => (
            <View key={o.id} style={[styles.row, { backgroundColor: theme.surface, borderColor: 'transparent' }]}>
              <TouchableOpacity activeOpacity={0.7} onPress={() => openEdit(o)}>
                <View style={styles.rowBetween}>
                  <Text style={{ color: theme.text, fontWeight: '600', fontSize: 15.5 }}>{o.name}</Text>
                  <Text style={{ color: o.is_active ? theme.success : theme.danger, fontSize: 12, fontWeight: '600' }}>
                    {o.is_active ? 'Active' : 'Paused'}
                  </Text>
                </View>
                <Text style={{ color: theme.textSecondary, fontSize: 12.5, marginTop: 3 }}>
                  {o.city || 'Primary Branch'}{o.phone ? ` · ${o.phone}` : ''}
                </Text>
              </TouchableOpacity>
              <View style={[styles.chipRow, { marginTop: 12 }]}>
                <TouchableOpacity
                  style={[styles.smallBtn, { backgroundColor: theme.surfaceElevated, borderColor: 'transparent', flexDirection: 'row', alignItems: 'center', gap: 5 }]}
                  onPress={() => shareQr(o)}
                >
                  <Ionicons name="share-outline" size={14} color={theme.primary} />
                  <Text style={{ color: theme.primary, fontSize: 12, fontWeight: '600' }}>Share QR Link</Text>
                </TouchableOpacity>
                <TouchableOpacity
                  style={[styles.smallBtn, { backgroundColor: theme.surfaceElevated, borderColor: 'transparent' }]}
                  onPress={() => Linking.openURL(o.checkin_url)}
                >
                  <Text style={{ color: theme.textSecondary, fontSize: 12, fontWeight: '500' }}>Open Link</Text>
                </TouchableOpacity>
              </View>
            </View>
          ))
        )}
      </ScrollView>

      <FabButton onPress={openCreate} theme={theme} />

      <PopupCardModal
        visible={modalOpen}
        title={editing ? 'Edit Outlet' : 'New Outlet'}
        onClose={() => setModalOpen(false)}
        theme={theme}
      >
        <Text style={[styles.label, { color: theme.textSecondary }]}>Branch Name</Text>
        <TextInput style={[styles.input, { backgroundColor: theme.surfaceElevated, borderColor: 'transparent', color: theme.text }]} value={name} onChangeText={setName} placeholder="Anna Nagar Branch" placeholderTextColor={theme.textMuted} />
        <Text style={[styles.label, { color: theme.textSecondary }]}>City</Text>
        <TextInput style={[styles.input, { backgroundColor: theme.surfaceElevated, borderColor: 'transparent', color: theme.text }]} value={city} onChangeText={setCity} placeholder="Chennai" placeholderTextColor={theme.textMuted} />
        <Text style={[styles.label, { color: theme.textSecondary }]}>Phone</Text>
        <TextInput style={[styles.input, { backgroundColor: theme.surfaceElevated, borderColor: 'transparent', color: theme.text }]} keyboardType="phone-pad" value={phone} onChangeText={setPhone} placeholder="+91 98431 99556" placeholderTextColor={theme.textMuted} />
        {editing ? (
          <View style={[styles.rowBetween, { marginTop: 14 }]}>
            <Text style={{ color: theme.text, fontWeight: '500' }}>QR Check-In Active</Text>
            <Switch value={isActive} onValueChange={setIsActive} trackColor={{ false: theme.surfaceElevated, true: theme.primary }} thumbColor="#FFF" />
          </View>
        ) : null}
        <TouchableOpacity style={[styles.primaryBtn, { backgroundColor: theme.primary, marginTop: 18, marginBottom: 4, opacity: saving ? 0.6 : 1 }]} onPress={handleSave} disabled={saving}>
          {saving ? <ActivityIndicator color={theme.primaryInk} /> : <Text style={{ color: theme.primaryInk, fontWeight: '700', fontSize: 15 }}>{editing ? 'Save Changes' : 'Create Outlet'}</Text>}
        </TouchableOpacity>
        {editing ? (
          <TouchableOpacity style={{ paddingVertical: 11, alignItems: 'center', marginTop: 4 }} onPress={() => handleDelete(editing)}>
            <Text style={{ color: theme.danger, fontWeight: '600' }}>Delete Outlet</Text>
          </TouchableOpacity>
        ) : null}
      </PopupCardModal>
    </SafeAreaView>
  );
}

const styles = StyleSheet.create({
  safe: { flex: 1 },
  scroll: { padding: 18, paddingBottom: 40 },
  primaryBtn: { borderRadius: 12, paddingVertical: 13, alignItems: 'center', marginBottom: 14 },
  deleteBtn: { borderRadius: 12, paddingVertical: 12, alignItems: 'center', borderWidth: 1.2, marginTop: 4 },
  row: { borderRadius: 12, borderWidth: 1, padding: 14, marginBottom: 10 },
  rowBetween: { flexDirection: 'row', justifyContent: 'space-between', alignItems: 'center' },
  chipRow: { flexDirection: 'row', flexWrap: 'wrap', gap: 8 },
  chip: { paddingHorizontal: 11, paddingVertical: 7, borderRadius: 999, borderWidth: 1 },
  smallBtn: { paddingHorizontal: 10, paddingVertical: 6, borderRadius: 8, borderWidth: 1 },
  modalOverlay: { flex: 1, backgroundColor: 'rgba(0,0,0,0.68)', justifyContent: 'flex-end' },
  modalSheet: { borderTopLeftRadius: 22, borderTopRightRadius: 22, borderWidth: 1, padding: 20, paddingBottom: 32 },
  modalTitle: { fontSize: 18, fontWeight: '700', marginBottom: 12 },
  label: { fontSize: 12.5, fontWeight: '600', marginTop: 10, marginBottom: 5 },
  input: { borderWidth: 1, borderRadius: 10, paddingHorizontal: 13, paddingVertical: 10, fontSize: 14.5 },
});
