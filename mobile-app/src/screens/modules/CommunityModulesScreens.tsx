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
import { apiRequest } from '../../api/client';
import { ListSkeleton } from '../../components/SkeletonCard';
import { useAuth } from '../../context/AuthContext';
import { hapticError, hapticSuccess, hapticTap } from '../../utils/whatsapp';

// ─── 1. HEALTH & BODY MEASUREMENTS TRACKER ────────────────────────────────────

export function HealthTrackerScreen() {
  const { theme } = useAuth();
  const [records, setRecords] = useState<any[]>([]);
  const [loading, setLoading] = useState(true);
  const [refreshing, setRefreshing] = useState(false);

  const [modalOpen, setModalOpen] = useState(false);
  const [weight, setWeight] = useState('');
  const [height, setHeight] = useState('');
  const [waist, setWaist] = useState('');
  const [chest, setChest] = useState('');
  const [fat, setFat] = useState('');
  const [notes, setNotes] = useState('');
  const [saving, setSaving] = useState(false);

  const load = useCallback(async () => {
    try {
      const res = await apiRequest('/health');
      setRecords(res.records || []);
    } finally {
      setLoading(false);
      setRefreshing(false);
    }
  }, []);

  useEffect(() => {
    load();
  }, [load]);

  const handleSave = async () => {
    if (!weight && !height && !waist && !chest && !fat) {
      Alert.alert('Enter Measurement', 'Please enter at least one measurement (e.g. Weight).');
      return;
    }
    setSaving(true);
    try {
      await apiRequest('/health', {
        method: 'POST',
        body: { weight, height, waist, chest, fat, notes },
      });
      await hapticSuccess();
      setModalOpen(false);
      setWeight('');
      setHeight('');
      setWaist('');
      setChest('');
      setFat('');
      setNotes('');
      load();
    } catch (err: any) {
      await hapticError();
      Alert.alert('Failed', err?.message || 'Could not save measurement.');
    } finally {
      setSaving(false);
    }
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
          onPress={() => { hapticTap(); setModalOpen(true); }}
        >
          <Text style={{ color: theme.primaryInk, fontWeight: '700', fontSize: 14.5 }}>+ Log Body Measurement</Text>
        </TouchableOpacity>

        {loading ? (
          <ListSkeleton theme={theme} />
        ) : records.length === 0 ? (
          <Text style={{ color: theme.textMuted, textAlign: 'center', marginTop: 24 }}>
            No health measurements recorded yet.
          </Text>
        ) : (
          records.map((r) => (
            <View key={r.id} style={[styles.row, { backgroundColor: theme.surface, borderColor: theme.border }]}>
              <View style={styles.rowBetween}>
                <Text style={{ color: theme.text, fontWeight: '700' }}>{r.member_name}</Text>
                <Text style={{ color: theme.primary, fontSize: 12.5, fontWeight: '600' }}>{r.date}</Text>
              </View>
              <View style={styles.pillRow}>
                {(r.metrics || []).map((m: any, i: number) => (
                  <View key={i} style={[styles.pill, { backgroundColor: theme.bg, borderColor: theme.border }]}>
                    <Text style={{ color: theme.textMuted, fontSize: 11 }}>{m.type}: </Text>
                    <Text style={{ color: theme.text, fontSize: 12, fontWeight: '700' }}>{m.result}</Text>
                  </View>
                ))}
              </View>
              {r.notes ? <Text style={{ color: theme.textMuted, fontSize: 12, marginTop: 6 }}>{r.notes}</Text> : null}
            </View>
          ))
        )}
      </ScrollView>

      <Modal visible={modalOpen} transparent animationType="slide" onRequestClose={() => setModalOpen(false)}>
        <KeyboardAvoidingView behavior={Platform.OS === 'ios' ? 'padding' : undefined} style={styles.modalOverlay}>
          <View style={[styles.modalSheet, { backgroundColor: theme.surface, borderColor: theme.border }]}>
            <View style={styles.rowBetween}>
              <Text style={[styles.modalTitle, { color: theme.text }]}>Log Measurement</Text>
              <TouchableOpacity onPress={() => setModalOpen(false)}>
                <Text style={{ color: theme.textMuted, fontWeight: '600' }}>Close</Text>
              </TouchableOpacity>
            </View>
            <ScrollView style={{ maxHeight: 380 }}>
              <Text style={[styles.label, { color: theme.textSecondary }]}>Weight (e.g. 72 kg)</Text>
              <TextInput style={[styles.input, { backgroundColor: theme.bg, borderColor: theme.border, color: theme.text }]} value={weight} onChangeText={setWeight} placeholder="72 kg" placeholderTextColor={theme.textMuted} />
              <Text style={[styles.label, { color: theme.textSecondary }]}>Height (e.g. 175 cm)</Text>
              <TextInput style={[styles.input, { backgroundColor: theme.bg, borderColor: theme.border, color: theme.text }]} value={height} onChangeText={setHeight} placeholder="175 cm" placeholderTextColor={theme.textMuted} />
              <Text style={[styles.label, { color: theme.textSecondary }]}>Waist / Chest / Body Fat</Text>
              <View style={{ flexDirection: 'row', gap: 8 }}>
                <TextInput style={[styles.input, { flex: 1, backgroundColor: theme.bg, borderColor: theme.border, color: theme.text }]} value={waist} onChangeText={setWaist} placeholder="Waist" placeholderTextColor={theme.textMuted} />
                <TextInput style={[styles.input, { flex: 1, backgroundColor: theme.bg, borderColor: theme.border, color: theme.text }]} value={chest} onChangeText={setChest} placeholder="Chest" placeholderTextColor={theme.textMuted} />
                <TextInput style={[styles.input, { flex: 1, backgroundColor: theme.bg, borderColor: theme.border, color: theme.text }]} value={fat} onChangeText={setFat} placeholder="Fat %" placeholderTextColor={theme.textMuted} />
              </View>
              <Text style={[styles.label, { color: theme.textSecondary }]}>Notes</Text>
              <TextInput style={[styles.input, { backgroundColor: theme.bg, borderColor: theme.border, color: theme.text }]} value={notes} onChangeText={setNotes} placeholder="Feeling stronger!" placeholderTextColor={theme.textMuted} />
            </ScrollView>
            <TouchableOpacity
              style={[styles.primaryBtn, { backgroundColor: theme.primary, marginTop: 16, opacity: saving ? 0.6 : 1 }]}
              onPress={handleSave}
              disabled={saving}
            >
              {saving ? <ActivityIndicator color={theme.primaryInk} /> : (
                <Text style={{ color: theme.primaryInk, fontWeight: '700' }}>Save Measurement</Text>
              )}
            </TouchableOpacity>
          </View>
        </KeyboardAvoidingView>
      </Modal>
    </SafeAreaView>
  );
}

// ─── 2. CLASSES & EVENTS SCREEN ───────────────────────────────────────────────

export function ClassesEventsScreen() {
  const { branding, theme } = useAuth();
  const [tab, setTab] = useState<'classes' | 'events'>('classes');
  const [data, setData] = useState<any>(null);
  const [loading, setLoading] = useState(true);

  useEffect(() => {
    apiRequest('/classes-events')
      .then(setData)
      .finally(() => setLoading(false));
  }, []);

  return (
    <SafeAreaView style={[styles.safe, { backgroundColor: theme.bg }]}>
      <View style={styles.tabBar}>
        {(['classes', 'events'] as const).map((t) => (
          <TouchableOpacity
            key={t}
            style={[
              styles.tabBtn,
              { backgroundColor: tab === t ? theme.primary : theme.surface, borderColor: tab === t ? theme.primary : theme.border },
            ]}
            onPress={() => { hapticTap(); setTab(t); }}
          >
            <Text style={{ color: tab === t ? theme.primaryInk : theme.textSecondary, fontWeight: '700' }}>
              {t === 'classes' ? 'Gym Classes' : 'Upcoming Events'}
            </Text>
          </TouchableOpacity>
        ))}
      </View>

      <ScrollView contentContainerStyle={styles.scroll}>
        {loading ? (
          <ListSkeleton theme={theme} />
        ) : tab === 'classes' ? (
          (data?.classes || []).length === 0 ? (
            <Text style={{ color: theme.textMuted, textAlign: 'center', marginTop: 24 }}>No classes listed yet.</Text>
          ) : (
            data.classes.map((c: any) => (
              <View key={c.id} style={[styles.row, { backgroundColor: theme.surface, borderColor: theme.border }]}>
                <View style={styles.rowBetween}>
                  <Text style={{ color: theme.text, fontWeight: '700', fontSize: 15 }}>{c.title}</Text>
                  {c.fees ? (
                    <Text style={{ color: theme.primary, fontWeight: '700' }}>
                      {branding.currency_symbol}{c.fees}
                    </Text>
                  ) : null}
                </View>
                <Text style={{ color: theme.textMuted, fontSize: 12.5, marginTop: 3 }}>{c.notes || 'Group training session'}</Text>
              </View>
            ))
          )
        ) : (data?.events || []).length === 0 ? (
          <Text style={{ color: theme.textMuted, textAlign: 'center', marginTop: 24 }}>No events scheduled yet.</Text>
        ) : (
          data.events.map((ev: any) => (
            <View key={ev.id} style={[styles.row, { backgroundColor: theme.surface, borderColor: theme.border }]}>
              <View style={styles.rowBetween}>
                <Text style={{ color: theme.text, fontWeight: '700', fontSize: 15 }}>{ev.title}</Text>
                <Text style={{ color: theme.primary, fontSize: 11.5, fontWeight: '700' }}>{ev.status}</Text>
              </View>
              <Text style={{ color: theme.textSecondary, fontSize: 12.5, marginTop: 2 }}>
                {ev.type} &middot; {ev.start_date}
              </Text>
              {ev.description ? <Text style={{ color: theme.textMuted, fontSize: 12, marginTop: 4 }}>{ev.description}</Text> : null}
            </View>
          ))
        )}
      </ScrollView>
    </SafeAreaView>
  );
}

// ─── 3. NOTICE BOARD SCREEN ───────────────────────────────────────────────────

export function NoticeBoardScreen() {
  const { user, theme } = useAuth();
  const isOwner = user?.role === 'owner' || user?.role === 'super_admin';
  const [notices, setNotices] = useState<any[]>([]);
  const [loading, setLoading] = useState(true);
  const [modalOpen, setModalOpen] = useState(false);
  const [title, setTitle] = useState('');
  const [description, setDescription] = useState('');
  const [saving, setSaving] = useState(false);

  const load = useCallback(async () => {
    try {
      const res = await apiRequest('/notices');
      setNotices(res.notices || []);
    } finally {
      setLoading(false);
    }
  }, []);

  useEffect(() => {
    load();
  }, [load]);

  const handlePost = async () => {
    if (!title.trim() || !description.trim()) {
      Alert.alert('Missing Details', 'Enter a notice title and description.');
      return;
    }
    setSaving(true);
    try {
      await apiRequest('/notices', { method: 'POST', body: { title: title.trim(), description: description.trim() } });
      await hapticSuccess();
      setModalOpen(false);
      setTitle('');
      setDescription('');
      load();
    } catch (err: any) {
      await hapticError();
      Alert.alert('Failed', err?.message || 'Unable to post notice.');
    } finally {
      setSaving(false);
    }
  };

  return (
    <SafeAreaView style={[styles.safe, { backgroundColor: theme.bg }]}>
      <ScrollView contentContainerStyle={styles.scroll}>
        {isOwner ? (
          <TouchableOpacity
            style={[styles.primaryBtn, { backgroundColor: theme.primary }]}
            onPress={() => { hapticTap(); setModalOpen(true); }}
          >
            <Text style={{ color: theme.primaryInk, fontWeight: '700', fontSize: 14.5 }}>+ Post Gym Notice</Text>
          </TouchableOpacity>
        ) : null}

        {loading ? (
          <ListSkeleton theme={theme} />
        ) : notices.length === 0 ? (
          <Text style={{ color: theme.textMuted, textAlign: 'center', marginTop: 24 }}>No gym notices posted yet.</Text>
        ) : (
          notices.map((n) => (
            <View key={n.id} style={[styles.row, { backgroundColor: theme.surface, borderColor: theme.border }]}>
              <Text style={{ color: theme.primary, fontWeight: '700', fontSize: 15, marginBottom: 4 }}>{n.title}</Text>
              <Text style={{ color: theme.textSecondary, fontSize: 13.5, lineHeight: 20 }}>{n.description}</Text>
            </View>
          ))
        )}
      </ScrollView>

      <Modal visible={modalOpen} transparent animationType="slide" onRequestClose={() => setModalOpen(false)}>
        <KeyboardAvoidingView behavior={Platform.OS === 'ios' ? 'padding' : undefined} style={styles.modalOverlay}>
          <View style={[styles.modalSheet, { backgroundColor: theme.surface, borderColor: theme.border }]}>
            <View style={styles.rowBetween}>
              <Text style={[styles.modalTitle, { color: theme.text }]}>Post Notice</Text>
              <TouchableOpacity onPress={() => setModalOpen(false)}>
                <Text style={{ color: theme.textMuted, fontWeight: '600' }}>Close</Text>
              </TouchableOpacity>
            </View>
            <Text style={[styles.label, { color: theme.textSecondary }]}>Title *</Text>
            <TextInput style={[styles.input, { backgroundColor: theme.bg, borderColor: theme.border, color: theme.text }]} value={title} onChangeText={setTitle} placeholder="e.g. New Morning Yoga Batch" placeholderTextColor={theme.textMuted} />
            <Text style={[styles.label, { color: theme.textSecondary }]}>Details *</Text>
            <TextInput style={[styles.input, { backgroundColor: theme.bg, borderColor: theme.border, color: theme.text, height: 90, textAlignVertical: 'top' }]} multiline value={description} onChangeText={setDescription} placeholder="Write details for all members..." placeholderTextColor={theme.textMuted} />
            <TouchableOpacity style={[styles.primaryBtn, { backgroundColor: theme.primary, marginTop: 16, opacity: saving ? 0.6 : 1 }]} onPress={handlePost} disabled={saving}>
              {saving ? <ActivityIndicator color={theme.primaryInk} /> : <Text style={{ color: theme.primaryInk, fontWeight: '700' }}>Publish Notice</Text>}
            </TouchableOpacity>
          </View>
        </KeyboardAvoidingView>
      </Modal>
    </SafeAreaView>
  );
}

// ─── 4. PRODUCTS & SUPPLEMENTS CATALOG ────────────────────────────────────────

export function ProductsScreen() {
  const { branding, theme } = useAuth();
  const [products, setProducts] = useState<any[]>([]);
  const [loading, setLoading] = useState(true);

  useEffect(() => {
    apiRequest('/products')
      .then((res) => setProducts(res.products || []))
      .finally(() => setLoading(false));
  }, []);

  return (
    <SafeAreaView style={[styles.safe, { backgroundColor: theme.bg }]}>
      <ScrollView contentContainerStyle={styles.scroll}>
        {loading ? (
          <ListSkeleton theme={theme} />
        ) : products.length === 0 ? (
          <Text style={{ color: theme.textMuted, textAlign: 'center', marginTop: 24 }}>No products added yet.</Text>
        ) : (
          products.map((p) => (
            <View key={p.id} style={[styles.row, { backgroundColor: theme.surface, borderColor: theme.border }]}>
              <View style={styles.rowBetween}>
                <Text style={{ color: theme.text, fontWeight: '700', fontSize: 15 }}>{p.title}</Text>
                <Text style={{ color: theme.primary, fontWeight: '800', fontSize: 15 }}>
                  {branding.currency_symbol}{p.price}
                </Text>
              </View>
              {p.description ? <Text style={{ color: theme.textMuted, fontSize: 12.5, marginTop: 4 }}>{p.description}</Text> : null}
            </View>
          ))
        )}
      </ScrollView>
    </SafeAreaView>
  );
}

// ─── 5. LOCKERS SCREEN ────────────────────────────────────────────────────────

export function LockersScreen() {
  const { theme } = useAuth();
  const [lockers, setLockers] = useState<any[]>([]);
  const [loading, setLoading] = useState(true);

  useEffect(() => {
    apiRequest('/owner/lockers')
      .then((res) => setLockers(res.lockers || []))
      .finally(() => setLoading(false));
  }, []);

  return (
    <SafeAreaView style={[styles.safe, { backgroundColor: theme.bg }]}>
      <ScrollView contentContainerStyle={styles.scroll}>
        {loading ? (
          <ListSkeleton theme={theme} />
        ) : lockers.length === 0 ? (
          <Text style={{ color: theme.textMuted, textAlign: 'center', marginTop: 24 }}>No lockers configured yet.</Text>
        ) : (
          <View style={styles.lockerGrid}>
            {lockers.map((l) => (
              <View
                key={l.id}
                style={[
                  styles.lockerCard,
                  {
                    backgroundColor: theme.surface,
                    borderColor: l.available ? theme.success : theme.danger,
                  },
                ]}
              >
                <Text style={{ color: theme.text, fontWeight: '700', fontSize: 14.5 }}>{l.label}</Text>
                <Text style={{ color: l.available ? theme.success : theme.danger, fontSize: 12, fontWeight: '600', marginTop: 4 }}>
                  {l.available ? 'Available' : 'Occupied'}
                </Text>
              </View>
            ))}
          </View>
        )}
      </ScrollView>
    </SafeAreaView>
  );
}

const styles = StyleSheet.create({
  safe: { flex: 1 },
  scroll: { padding: 18, paddingBottom: 40 },
  primaryBtn: { borderRadius: 12, paddingVertical: 13, alignItems: 'center', marginBottom: 14 },
  row: { borderRadius: 12, borderWidth: 1, padding: 14, marginBottom: 10 },
  rowBetween: { flexDirection: 'row', justifyContent: 'space-between', alignItems: 'center' },
  pillRow: { flexDirection: 'row', flexWrap: 'wrap', gap: 6, marginTop: 8 },
  pill: { flexDirection: 'row', paddingHorizontal: 9, paddingVertical: 4, borderRadius: 8, borderWidth: 1 },
  tabBar: { flexDirection: 'row', gap: 10, paddingHorizontal: 18, paddingTop: 14 },
  tabBtn: { flex: 1, paddingVertical: 10, borderRadius: 10, borderWidth: 1, alignItems: 'center' },
  lockerGrid: { flexDirection: 'row', flexWrap: 'wrap', gap: 10 },
  lockerCard: { width: '47.5%', borderRadius: 12, borderWidth: 1.2, padding: 14 },
  modalOverlay: { flex: 1, backgroundColor: 'rgba(0,0,0,0.68)', justifyContent: 'flex-end' },
  modalSheet: { borderTopLeftRadius: 22, borderTopRightRadius: 22, borderWidth: 1, padding: 20, paddingBottom: 32 },
  modalTitle: { fontSize: 18, fontWeight: '700', marginBottom: 12 },
  label: { fontSize: 12.5, fontWeight: '600', marginTop: 10, marginBottom: 5 },
  input: { borderWidth: 1, borderRadius: 10, paddingHorizontal: 13, paddingVertical: 10, fontSize: 14.5 },
});
