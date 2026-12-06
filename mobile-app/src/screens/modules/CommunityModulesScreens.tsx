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
import { apiRequest } from '../../api/client';
import { ListSkeleton } from '../../components/SkeletonCard';
import { useAuth } from '../../context/AuthContext';
import { useToast } from '../../context/ToastContext';
import { hapticError, hapticSuccess, hapticTap } from '../../utils/whatsapp';

// ─── 1. HEALTH & BODY MEASUREMENTS TRACKER ────────────────────────────────────

export function HealthTrackerScreen() {
  const { user, theme } = useAuth();
  const { showToast } = useToast();
  const isCoachOrOwner = user?.role !== 'member';
  const [records, setRecords] = useState<any[]>([]);
  const [members, setMembers] = useState<any[]>([]);
  const [targetUserId, setTargetUserId] = useState<number | null>(null);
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
      if (isCoachOrOwner) {
        apiRequest('/coach/members')
          .then((mRes) => {
            setMembers(mRes.members || []);
            if (!targetUserId && mRes.members?.length) setTargetUserId(mRes.members[0].id);
          })
          .catch(() => {});
      }
    } finally {
      setLoading(false);
      setRefreshing(false);
    }
  }, [isCoachOrOwner, targetUserId]);

  useEffect(() => {
    load();
  }, [load]);

  const handleSave = async () => {
    if (!weight && !height && !waist && !chest && !fat) {
      showToast('Enter at least one measurement (e.g. Weight).', 'error');
      return;
    }
    setSaving(true);
    try {
      await apiRequest('/health', {
        method: 'POST',
        body: {
          user_id: isCoachOrOwner && targetUserId ? targetUserId : undefined,
          weight,
          height,
          waist,
          chest,
          fat,
          notes,
        },
      });
      await hapticSuccess();
      showToast('Measurement saved!');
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
      showToast(err?.message || 'Could not save measurement.', 'error');
    } finally {
      setSaving(false);
    }
  };

  const handleDeleteHealth = (r: any) => {
    Alert.alert('Delete Measurement', `Remove measurement from ${r.date}?`, [
      { text: 'Cancel', style: 'cancel' },
      {
        text: 'Delete',
        style: 'destructive',
        onPress: async () => {
          try {
            await apiRequest(`/health/${r.id}`, { method: 'DELETE' });
            await hapticSuccess();
            showToast('Measurement deleted.');
            load();
          } catch (err: any) {
            showToast(err?.message || 'Delete failed.', 'error');
          }
        },
      },
    ]);
  };

  // Extract numeric weight trend (oldest -> newest, up to 7 points)
  const weightPoints = records
    .map((r) => {
      const wMetric = (r.metrics || []).find((m: any) => String(m.type).toLowerCase() === 'weight');
      const num = wMetric ? parseFloat(String(wMetric.result).replace(/[^\d.]/g, '')) : NaN;
      return { date: String(r.date || '').slice(5), value: num };
    })
    .filter((p) => !Number.isNaN(p.value) && p.value > 0)
    .slice(0, 7)
    .reverse();

  const maxW = Math.max(1, ...weightPoints.map((p) => p.value));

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
          <>
            {weightPoints.length >= 2 ? (
              <View style={[styles.row, { backgroundColor: theme.surface, borderColor: theme.primary }]}>
                <View style={[styles.rowBetween, { marginBottom: 12 }]}>
                  <Text style={{ color: theme.text, fontWeight: '700', fontSize: 14 }}>Weight Progress Trend</Text>
                  <Text style={{ color: theme.primary, fontWeight: '700', fontSize: 12.5 }}>
                    Latest: {weightPoints[weightPoints.length - 1].value} kg
                  </Text>
                </View>
                <View style={{ flexDirection: 'row', alignItems: 'flex-end', justifyContent: 'space-between', height: 96 }}>
                  {weightPoints.map((pt, idx) => (
                    <View key={idx} style={{ alignItems: 'center', flex: 1 }}>
                      <Text style={{ color: theme.textSecondary, fontSize: 10, marginBottom: 4 }}>{pt.value}</Text>
                      <View
                        style={{
                          width: 18,
                          height: Math.max(12, (pt.value / maxW) * 62),
                          borderRadius: 5,
                          backgroundColor: theme.primary,
                        }}
                      />
                      <Text style={{ color: theme.textMuted, fontSize: 9.5, marginTop: 5 }}>{pt.date}</Text>
                    </View>
                  ))}
                </View>
              </View>
            ) : null}

            {records.map((r) => (
              <View key={r.id} style={[styles.row, { backgroundColor: theme.surface, borderColor: theme.border }]}>
                <View style={styles.rowBetween}>
                  <Text style={{ color: theme.text, fontWeight: '700' }}>{r.member_name}</Text>
                  <View style={{ flexDirection: 'row', alignItems: 'center', gap: 10 }}>
                    <Text style={{ color: theme.primary, fontSize: 12.5, fontWeight: '600' }}>{r.date}</Text>
                    <TouchableOpacity onPress={() => handleDeleteHealth(r)}>
                      <Text style={{ color: theme.danger, fontSize: 11.5, fontWeight: '700' }}>Delete</Text>
                    </TouchableOpacity>
                  </View>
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
            ))}
          </>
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
              {isCoachOrOwner && members.length > 0 ? (
                <>
                  <Text style={[styles.label, { color: theme.textSecondary }]}>Member *</Text>
                  <ScrollView horizontal showsHorizontalScrollIndicator={false} contentContainerStyle={{ gap: 8, paddingVertical: 4 }}>
                    {members.map((m) => (
                      <TouchableOpacity
                        key={m.id}
                        style={[
                          styles.pill,
                          {
                            backgroundColor: targetUserId === m.id ? theme.primary : theme.bg,
                            borderColor: targetUserId === m.id ? theme.primary : theme.border,
                            paddingVertical: 7,
                            paddingHorizontal: 11,
                          },
                        ]}
                        onPress={() => setTargetUserId(m.id)}
                      >
                        <Text style={{ color: targetUserId === m.id ? theme.primaryInk : theme.textSecondary, fontSize: 12, fontWeight: '600' }}>
                          {m.name}
                        </Text>
                      </TouchableOpacity>
                    ))}
                  </ScrollView>
                </>
              ) : null}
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

// ─── 2. CLASSES & EVENTS SCREEN (FULL CRUD FOR OWNER/STAFF) ───────────────────

export function ClassesEventsScreen() {
  const { user, branding, theme } = useAuth();
  const { showToast } = useToast();
  const isOwner = user?.role === 'owner' || user?.role === 'super_admin';

  const [tab, setTab] = useState<'classes' | 'events'>('classes');
  const [data, setData] = useState<any>(null);
  const [loading, setLoading] = useState(true);
  const [refreshing, setRefreshing] = useState(false);

  // Class modal
  const [classModal, setClassModal] = useState(false);
  const [editClass, setEditClass] = useState<any>(null);
  const [cTitle, setCTitle] = useState('');
  const [cFees, setCFees] = useState('');
  const [cNotes, setCNotes] = useState('');
  const [savingClass, setSavingClass] = useState(false);

  // Event modal
  const [eventModal, setEventModal] = useState(false);
  const [editEvent, setEditEvent] = useState<any>(null);
  const [eTitle, setETitle] = useState('');
  const [eDate, setEDate] = useState('');
  const [eDesc, setEDesc] = useState('');
  const [savingEvent, setSavingEvent] = useState(false);

  const load = useCallback(async () => {
    try {
      const res = await apiRequest('/classes-events');
      setData(res);
    } finally {
      setLoading(false);
      setRefreshing(false);
    }
  }, []);

  useEffect(() => {
    load();
  }, [load]);

  const openClassForm = (cls?: any) => {
    hapticTap();
    setEditClass(cls || null);
    setCTitle(cls?.title || '');
    setCFees(cls?.fees ? String(cls.fees) : '');
    setCNotes(cls?.notes || '');
    setClassModal(true);
  };

  const saveClass = async () => {
    if (!cTitle.trim()) {
      showToast('Enter a class title.', 'error');
      return;
    }
    setSavingClass(true);
    try {
      const body = { title: cTitle.trim(), fees: parseFloat(cFees) || 0, notes: cNotes.trim() };
      if (editClass) {
        await apiRequest(`/owner/classes/${editClass.id}`, { method: 'PUT', body });
        showToast('Class updated!');
      } else {
        await apiRequest('/owner/classes', { method: 'POST', body });
        showToast('Class created!');
      }
      await hapticSuccess();
      setClassModal(false);
      load();
    } catch (err: any) {
      await hapticError();
      showToast(err?.message || 'Could not save class.', 'error');
    } finally {
      setSavingClass(false);
    }
  };

  const deleteClass = (cls: any) => {
    Alert.alert('Delete Class', `Delete "${cls.title}"?`, [
      { text: 'Cancel', style: 'cancel' },
      {
        text: 'Delete',
        style: 'destructive',
        onPress: async () => {
          try {
            await apiRequest(`/owner/classes/${cls.id}`, { method: 'DELETE' });
            await hapticSuccess();
            showToast('Class deleted.');
            setClassModal(false);
            load();
          } catch (err: any) {
            showToast(err?.message || 'Delete failed.', 'error');
          }
        },
      },
    ]);
  };

  const openEventForm = (ev?: any) => {
    hapticTap();
    setEditEvent(ev || null);
    setETitle(ev?.title || '');
    setEDate(ev?.start_date || new Date().toISOString().slice(0, 10));
    setEDesc(ev?.description || '');
    setEventModal(true);
  };

  const saveEvent = async () => {
    if (!eTitle.trim()) {
      showToast('Enter an event title.', 'error');
      return;
    }
    setSavingEvent(true);
    try {
      const body = { title: eTitle.trim(), start_date: eDate.trim() || undefined, description: eDesc.trim() };
      if (editEvent) {
        await apiRequest(`/owner/events/${editEvent.id}`, { method: 'PUT', body });
        showToast('Event updated!');
      } else {
        await apiRequest('/owner/events', { method: 'POST', body });
        showToast('Event created!');
      }
      await hapticSuccess();
      setEventModal(false);
      load();
    } catch (err: any) {
      await hapticError();
      showToast(err?.message || 'Could not save event.', 'error');
    } finally {
      setSavingEvent(false);
    }
  };

  const deleteEvent = (ev: any) => {
    Alert.alert('Delete Event', `Delete "${ev.title}"?`, [
      { text: 'Cancel', style: 'cancel' },
      {
        text: 'Delete',
        style: 'destructive',
        onPress: async () => {
          try {
            await apiRequest(`/owner/events/${ev.id}`, { method: 'DELETE' });
            await hapticSuccess();
            showToast('Event deleted.');
            setEventModal(false);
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

      <ScrollView
        contentContainerStyle={styles.scroll}
        refreshControl={<RefreshControl refreshing={refreshing} onRefresh={() => { setRefreshing(true); load(); }} tintColor={theme.primary} />}
      >
        {isOwner ? (
          <TouchableOpacity
            style={[styles.primaryBtn, { backgroundColor: theme.primary }]}
            onPress={() => (tab === 'classes' ? openClassForm() : openEventForm())}
          >
            <Text style={{ color: theme.primaryInk, fontWeight: '700', fontSize: 14.5 }}>
              {tab === 'classes' ? '+ Create Gym Class' : '+ Create Gym Event'}
            </Text>
          </TouchableOpacity>
        ) : null}

        {loading ? (
          <ListSkeleton theme={theme} />
        ) : tab === 'classes' ? (
          (data?.classes || []).length === 0 ? (
            <Text style={{ color: theme.textMuted, textAlign: 'center', marginTop: 24 }}>No classes listed yet.</Text>
          ) : (
            data.classes.map((c: any) => (
              <TouchableOpacity
                key={c.id}
                disabled={!isOwner}
                onPress={() => openClassForm(c)}
                style={[styles.row, { backgroundColor: theme.surface, borderColor: theme.border }]}
              >
                <View style={styles.rowBetween}>
                  <Text style={{ color: theme.text, fontWeight: '700', fontSize: 15 }}>{c.title}</Text>
                  {c.fees ? (
                    <Text style={{ color: theme.primary, fontWeight: '700' }}>
                      {branding.currency_symbol}{c.fees}
                    </Text>
                  ) : null}
                </View>
                <Text style={{ color: theme.textMuted, fontSize: 12.5, marginTop: 3 }}>
                  {c.notes || 'Group training session'} {isOwner ? '• Tap to edit' : ''}
                </Text>
              </TouchableOpacity>
            ))
          )
        ) : (data?.events || []).length === 0 ? (
          <Text style={{ color: theme.textMuted, textAlign: 'center', marginTop: 24 }}>No events scheduled yet.</Text>
        ) : (
          data.events.map((ev: any) => (
            <TouchableOpacity
              key={ev.id}
              disabled={!isOwner}
              onPress={() => openEventForm(ev)}
              style={[styles.row, { backgroundColor: theme.surface, borderColor: theme.border }]}
            >
              <View style={styles.rowBetween}>
                <Text style={{ color: theme.text, fontWeight: '700', fontSize: 15 }}>{ev.title}</Text>
                <Text style={{ color: theme.primary, fontSize: 11.5, fontWeight: '700' }}>{ev.status}</Text>
              </View>
              <Text style={{ color: theme.textSecondary, fontSize: 12.5, marginTop: 2 }}>
                {ev.type} &middot; {ev.start_date} {isOwner ? '• Tap to edit' : ''}
              </Text>
              {ev.description ? <Text style={{ color: theme.textMuted, fontSize: 12, marginTop: 4 }}>{ev.description}</Text> : null}
            </TouchableOpacity>
          ))
        )}
      </ScrollView>

      {/* Class Modal */}
      <Modal visible={classModal} transparent animationType="slide" onRequestClose={() => setClassModal(false)}>
        <KeyboardAvoidingView behavior={Platform.OS === 'ios' ? 'padding' : undefined} style={styles.modalOverlay}>
          <View style={[styles.modalSheet, { backgroundColor: theme.surface, borderColor: theme.border }]}>
            <View style={styles.rowBetween}>
              <Text style={[styles.modalTitle, { color: theme.text }]}>{editClass ? 'Edit Class' : 'Create Class'}</Text>
              <TouchableOpacity onPress={() => setClassModal(false)}>
                <Text style={{ color: theme.textMuted, fontWeight: '600' }}>Close</Text>
              </TouchableOpacity>
            </View>
            <Text style={[styles.label, { color: theme.textSecondary }]}>Class Title *</Text>
            <TextInput style={[styles.input, { backgroundColor: theme.bg, borderColor: theme.border, color: theme.text }]} value={cTitle} onChangeText={setCTitle} placeholder="e.g. Morning HIIT / Yoga" placeholderTextColor={theme.textMuted} />
            <Text style={[styles.label, { color: theme.textSecondary }]}>Fees ({branding.currency_symbol})</Text>
            <TextInput style={[styles.input, { backgroundColor: theme.bg, borderColor: theme.border, color: theme.text }]} keyboardType="numeric" value={cFees} onChangeText={setCFees} placeholder="0 for included" placeholderTextColor={theme.textMuted} />
            <Text style={[styles.label, { color: theme.textSecondary }]}>Schedule / Notes</Text>
            <TextInput style={[styles.input, { backgroundColor: theme.bg, borderColor: theme.border, color: theme.text }]} value={cNotes} onChangeText={setCNotes} placeholder="Mon-Fri 7:00 AM" placeholderTextColor={theme.textMuted} />
            <TouchableOpacity style={[styles.primaryBtn, { backgroundColor: theme.primary, marginTop: 18, opacity: savingClass ? 0.6 : 1 }]} onPress={saveClass} disabled={savingClass}>
              {savingClass ? <ActivityIndicator color={theme.primaryInk} /> : <Text style={{ color: theme.primaryInk, fontWeight: '700' }}>{editClass ? 'Save Changes' : 'Create Class'}</Text>}
            </TouchableOpacity>
            {editClass ? (
              <TouchableOpacity style={[styles.deleteBtn, { borderColor: theme.danger }]} onPress={() => deleteClass(editClass)}>
                <Text style={{ color: theme.danger, fontWeight: '700' }}>Delete Class</Text>
              </TouchableOpacity>
            ) : null}
          </View>
        </KeyboardAvoidingView>
      </Modal>

      {/* Event Modal */}
      <Modal visible={eventModal} transparent animationType="slide" onRequestClose={() => setEventModal(false)}>
        <KeyboardAvoidingView behavior={Platform.OS === 'ios' ? 'padding' : undefined} style={styles.modalOverlay}>
          <View style={[styles.modalSheet, { backgroundColor: theme.surface, borderColor: theme.border }]}>
            <View style={styles.rowBetween}>
              <Text style={[styles.modalTitle, { color: theme.text }]}>{editEvent ? 'Edit Event' : 'Create Event'}</Text>
              <TouchableOpacity onPress={() => setEventModal(false)}>
                <Text style={{ color: theme.textMuted, fontWeight: '600' }}>Close</Text>
              </TouchableOpacity>
            </View>
            <Text style={[styles.label, { color: theme.textSecondary }]}>Event Name *</Text>
            <TextInput style={[styles.input, { backgroundColor: theme.bg, borderColor: theme.border, color: theme.text }]} value={eTitle} onChangeText={setETitle} placeholder="e.g. Sunday Deadlifts Challenge" placeholderTextColor={theme.textMuted} />
            <Text style={[styles.label, { color: theme.textSecondary }]}>Date (YYYY-MM-DD)</Text>
            <TextInput style={[styles.input, { backgroundColor: theme.bg, borderColor: theme.border, color: theme.text }]} value={eDate} onChangeText={setEDate} placeholder="2026-12-15" placeholderTextColor={theme.textMuted} />
            <Text style={[styles.label, { color: theme.textSecondary }]}>Description</Text>
            <TextInput style={[styles.input, { backgroundColor: theme.bg, borderColor: theme.border, color: theme.text, height: 74, textAlignVertical: 'top' }]} multiline value={eDesc} onChangeText={setEDesc} placeholder="Details & rules..." placeholderTextColor={theme.textMuted} />
            <TouchableOpacity style={[styles.primaryBtn, { backgroundColor: theme.primary, marginTop: 18, opacity: savingEvent ? 0.6 : 1 }]} onPress={saveEvent} disabled={savingEvent}>
              {savingEvent ? <ActivityIndicator color={theme.primaryInk} /> : <Text style={{ color: theme.primaryInk, fontWeight: '700' }}>{editEvent ? 'Save Changes' : 'Create Event'}</Text>}
            </TouchableOpacity>
            {editEvent ? (
              <TouchableOpacity style={[styles.deleteBtn, { borderColor: theme.danger }]} onPress={() => deleteEvent(editEvent)}>
                <Text style={{ color: theme.danger, fontWeight: '700' }}>Delete Event</Text>
              </TouchableOpacity>
            ) : null}
          </View>
        </KeyboardAvoidingView>
      </Modal>
    </SafeAreaView>
  );
}

// ─── 3. NOTICE BOARD SCREEN (FULL CRUD + PUSH TOGGLE) ─────────────────────────

export function NoticeBoardScreen() {
  const { user, theme } = useAuth();
  const { showToast } = useToast();
  const isOwner = user?.role === 'owner' || user?.role === 'super_admin';
  const [notices, setNotices] = useState<any[]>([]);
  const [loading, setLoading] = useState(true);
  const [modalOpen, setModalOpen] = useState(false);
  const [editing, setEditing] = useState<any>(null);
  const [title, setTitle] = useState('');
  const [description, setDescription] = useState('');
  const [sendPush, setSendPush] = useState(true);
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

  const openForm = (n?: any) => {
    hapticTap();
    setEditing(n || null);
    setTitle(n?.title || '');
    setDescription(n?.description || '');
    setSendPush(!n);
    setModalOpen(true);
  };

  const handleSave = async () => {
    if (!title.trim() || !description.trim()) {
      showToast('Enter a notice title and description.', 'error');
      return;
    }
    setSaving(true);
    try {
      if (editing) {
        await apiRequest(`/notices/${editing.id}`, {
          method: 'PUT',
          body: { title: title.trim(), description: description.trim() },
        });
        showToast('Notice updated!');
      } else {
        const res = await apiRequest<{ message: string }>('/notices', {
          method: 'POST',
          body: { title: title.trim(), description: description.trim(), send_push: sendPush },
        });
        showToast(res.message);
      }
      await hapticSuccess();
      setModalOpen(false);
      load();
    } catch (err: any) {
      await hapticError();
      showToast(err?.message || 'Unable to save notice.', 'error');
    } finally {
      setSaving(false);
    }
  };

  const handleDelete = (n: any) => {
    Alert.alert('Delete Notice', `Delete "${n.title}"?`, [
      { text: 'Cancel', style: 'cancel' },
      {
        text: 'Delete',
        style: 'destructive',
        onPress: async () => {
          try {
            await apiRequest(`/notices/${n.id}`, { method: 'DELETE' });
            await hapticSuccess();
            showToast('Notice deleted.');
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
      <ScrollView contentContainerStyle={styles.scroll}>
        {isOwner ? (
          <TouchableOpacity style={[styles.primaryBtn, { backgroundColor: theme.primary }]} onPress={() => openForm()}>
            <Text style={{ color: theme.primaryInk, fontWeight: '700', fontSize: 14.5 }}>+ Post Gym Notice</Text>
          </TouchableOpacity>
        ) : null}

        {loading ? (
          <ListSkeleton theme={theme} />
        ) : notices.length === 0 ? (
          <Text style={{ color: theme.textMuted, textAlign: 'center', marginTop: 24 }}>No gym notices posted yet.</Text>
        ) : (
          notices.map((n) => (
            <TouchableOpacity
              key={n.id}
              disabled={!isOwner}
              onPress={() => openForm(n)}
              style={[styles.row, { backgroundColor: theme.surface, borderColor: theme.border }]}
            >
              <Text style={{ color: theme.primary, fontWeight: '700', fontSize: 15, marginBottom: 4 }}>{n.title}</Text>
              <Text style={{ color: theme.textSecondary, fontSize: 13.5, lineHeight: 20 }}>{n.description}</Text>
              {isOwner ? <Text style={{ color: theme.textMuted, fontSize: 11.5, marginTop: 6 }}>Tap to edit or delete</Text> : null}
            </TouchableOpacity>
          ))
        )}
      </ScrollView>

      <Modal visible={modalOpen} transparent animationType="slide" onRequestClose={() => setModalOpen(false)}>
        <KeyboardAvoidingView behavior={Platform.OS === 'ios' ? 'padding' : undefined} style={styles.modalOverlay}>
          <View style={[styles.modalSheet, { backgroundColor: theme.surface, borderColor: theme.border }]}>
            <View style={styles.rowBetween}>
              <Text style={[styles.modalTitle, { color: theme.text }]}>{editing ? 'Edit Notice' : 'Post Notice'}</Text>
              <TouchableOpacity onPress={() => setModalOpen(false)}>
                <Text style={{ color: theme.textMuted, fontWeight: '600' }}>Close</Text>
              </TouchableOpacity>
            </View>
            <Text style={[styles.label, { color: theme.textSecondary }]}>Title *</Text>
            <TextInput style={[styles.input, { backgroundColor: theme.bg, borderColor: theme.border, color: theme.text }]} value={title} onChangeText={setTitle} placeholder="e.g. New Morning Yoga Batch" placeholderTextColor={theme.textMuted} />
            <Text style={[styles.label, { color: theme.textSecondary }]}>Details *</Text>
            <TextInput style={[styles.input, { backgroundColor: theme.bg, borderColor: theme.border, color: theme.text, height: 90, textAlignVertical: 'top' }]} multiline value={description} onChangeText={setDescription} placeholder="Write details for all members..." placeholderTextColor={theme.textMuted} />
            {!editing ? (
              <View style={[styles.rowBetween, { marginTop: 14 }]}>
                <Text style={{ color: theme.text, fontWeight: '600', fontSize: 13.5 }}>Also send as Push Notification</Text>
                <Switch value={sendPush} onValueChange={setSendPush} trackColor={{ false: theme.border, true: theme.primary }} thumbColor="#FFF" />
              </View>
            ) : null}
            <TouchableOpacity style={[styles.primaryBtn, { backgroundColor: theme.primary, marginTop: 16, opacity: saving ? 0.6 : 1 }]} onPress={handleSave} disabled={saving}>
              {saving ? <ActivityIndicator color={theme.primaryInk} /> : <Text style={{ color: theme.primaryInk, fontWeight: '700' }}>{editing ? 'Save Changes' : 'Publish Notice'}</Text>}
            </TouchableOpacity>
            {editing ? (
              <TouchableOpacity style={[styles.deleteBtn, { borderColor: theme.danger }]} onPress={() => handleDelete(editing)}>
                <Text style={{ color: theme.danger, fontWeight: '700' }}>Delete Notice</Text>
              </TouchableOpacity>
            ) : null}
          </View>
        </KeyboardAvoidingView>
      </Modal>
    </SafeAreaView>
  );
}

// ─── 4. PRODUCTS & SUPPLEMENTS CATALOG (FULL CRUD) ────────────────────────────

export function ProductsScreen() {
  const { user, branding, theme } = useAuth();
  const { showToast } = useToast();
  const isOwner = user?.role === 'owner' || user?.role === 'super_admin';

  const [products, setProducts] = useState<any[]>([]);
  const [loading, setLoading] = useState(true);
  const [modalOpen, setModalOpen] = useState(false);
  const [editing, setEditing] = useState<any>(null);
  const [title, setTitle] = useState('');
  const [price, setPrice] = useState('');
  const [description, setDescription] = useState('');
  const [saving, setSaving] = useState(false);

  const load = useCallback(async () => {
    try {
      const res = await apiRequest('/products');
      setProducts(res.products || []);
    } finally {
      setLoading(false);
    }
  }, []);

  useEffect(() => {
    load();
  }, [load]);

  const openForm = (p?: any) => {
    hapticTap();
    setEditing(p || null);
    setTitle(p?.title || '');
    setPrice(p?.price !== undefined ? String(p.price) : '');
    setDescription(p?.description || '');
    setModalOpen(true);
  };

  const handleSave = async () => {
    if (!title.trim() || price === '') {
      showToast('Enter product name and price.', 'error');
      return;
    }
    setSaving(true);
    try {
      const body = { title: title.trim(), price: parseFloat(price) || 0, description: description.trim() };
      if (editing) {
        await apiRequest(`/owner/products/${editing.id}`, { method: 'PUT', body });
        showToast('Product updated!');
      } else {
        await apiRequest('/owner/products', { method: 'POST', body });
        showToast('Product added!');
      }
      await hapticSuccess();
      setModalOpen(false);
      load();
    } catch (err: any) {
      await hapticError();
      showToast(err?.message || 'Could not save product.', 'error');
    } finally {
      setSaving(false);
    }
  };

  const handleDelete = (p: any) => {
    Alert.alert('Delete Product', `Delete "${p.title}"?`, [
      { text: 'Cancel', style: 'cancel' },
      {
        text: 'Delete',
        style: 'destructive',
        onPress: async () => {
          try {
            await apiRequest(`/owner/products/${p.id}`, { method: 'DELETE' });
            await hapticSuccess();
            showToast('Product deleted.');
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
      <ScrollView contentContainerStyle={styles.scroll}>
        {isOwner ? (
          <TouchableOpacity style={[styles.primaryBtn, { backgroundColor: theme.primary }]} onPress={() => openForm()}>
            <Text style={{ color: theme.primaryInk, fontWeight: '700', fontSize: 14.5 }}>+ Add Store Product</Text>
          </TouchableOpacity>
        ) : null}

        {loading ? (
          <ListSkeleton theme={theme} />
        ) : products.length === 0 ? (
          <Text style={{ color: theme.textMuted, textAlign: 'center', marginTop: 24 }}>No products added yet.</Text>
        ) : (
          products.map((p) => (
            <TouchableOpacity
              key={p.id}
              disabled={!isOwner}
              onPress={() => openForm(p)}
              style={[styles.row, { backgroundColor: theme.surface, borderColor: theme.border }]}
            >
              <View style={styles.rowBetween}>
                <Text style={{ color: theme.text, fontWeight: '700', fontSize: 15 }}>{p.title}</Text>
                <Text style={{ color: theme.primary, fontWeight: '800', fontSize: 15 }}>
                  {branding.currency_symbol}{p.price}
                </Text>
              </View>
              {p.description ? <Text style={{ color: theme.textMuted, fontSize: 12.5, marginTop: 4 }}>{p.description}</Text> : null}
            </TouchableOpacity>
          ))
        )}
      </ScrollView>

      <Modal visible={modalOpen} transparent animationType="slide" onRequestClose={() => setModalOpen(false)}>
        <KeyboardAvoidingView behavior={Platform.OS === 'ios' ? 'padding' : undefined} style={styles.modalOverlay}>
          <View style={[styles.modalSheet, { backgroundColor: theme.surface, borderColor: theme.border }]}>
            <View style={styles.rowBetween}>
              <Text style={[styles.modalTitle, { color: theme.text }]}>{editing ? 'Edit Product' : 'Add Product'}</Text>
              <TouchableOpacity onPress={() => setModalOpen(false)}>
                <Text style={{ color: theme.textMuted, fontWeight: '600' }}>Close</Text>
              </TouchableOpacity>
            </View>
            <Text style={[styles.label, { color: theme.textSecondary }]}>Product Name *</Text>
            <TextInput style={[styles.input, { backgroundColor: theme.bg, borderColor: theme.border, color: theme.text }]} value={title} onChangeText={setTitle} placeholder="e.g. Whey Protein 1kg" placeholderTextColor={theme.textMuted} />
            <Text style={[styles.label, { color: theme.textSecondary }]}>Price ({branding.currency_symbol}) *</Text>
            <TextInput style={[styles.input, { backgroundColor: theme.bg, borderColor: theme.border, color: theme.text }]} keyboardType="numeric" value={price} onChangeText={setPrice} placeholder="2500" placeholderTextColor={theme.textMuted} />
            <Text style={[styles.label, { color: theme.textSecondary }]}>Description</Text>
            <TextInput style={[styles.input, { backgroundColor: theme.bg, borderColor: theme.border, color: theme.text }]} value={description} onChangeText={setDescription} placeholder="Flavor / size details" placeholderTextColor={theme.textMuted} />
            <TouchableOpacity style={[styles.primaryBtn, { backgroundColor: theme.primary, marginTop: 18, opacity: saving ? 0.6 : 1 }]} onPress={handleSave} disabled={saving}>
              {saving ? <ActivityIndicator color={theme.primaryInk} /> : <Text style={{ color: theme.primaryInk, fontWeight: '700' }}>{editing ? 'Save Changes' : 'Add Product'}</Text>}
            </TouchableOpacity>
            {editing ? (
              <TouchableOpacity style={[styles.deleteBtn, { borderColor: theme.danger }]} onPress={() => handleDelete(editing)}>
                <Text style={{ color: theme.danger, fontWeight: '700' }}>Delete Product</Text>
              </TouchableOpacity>
            ) : null}
          </View>
        </KeyboardAvoidingView>
      </Modal>
    </SafeAreaView>
  );
}

// ─── 5. LOCKERS SCREEN (CREATE / 1-TAP TOGGLE AVAILABLE / DELETE) ─────────────

export function LockersScreen() {
  const { theme } = useAuth();
  const { showToast } = useToast();
  const [lockers, setLockers] = useState<any[]>([]);
  const [loading, setLoading] = useState(true);
  const [adding, setAdding] = useState(false);

  const load = useCallback(async () => {
    try {
      const res = await apiRequest('/owner/lockers');
      setLockers(res.lockers || []);
    } finally {
      setLoading(false);
    }
  }, []);

  useEffect(() => {
    load();
  }, [load]);

  const addLocker = async () => {
    setAdding(true);
    try {
      const res = await apiRequest<{ message: string }>('/owner/lockers', { method: 'POST' });
      await hapticSuccess();
      showToast(res.message);
      load();
    } catch (err: any) {
      showToast(err?.message || 'Could not add locker.', 'error');
    } finally {
      setAdding(false);
    }
  };

  const toggleLocker = async (l: any) => {
    hapticTap();
    try {
      const res = await apiRequest<{ message: string }>(`/owner/lockers/${l.id}`, {
        method: 'PUT',
        body: { available: !l.available },
      });
      await hapticSuccess();
      showToast(res.message, 'info');
      load();
    } catch (err: any) {
      showToast(err?.message || 'Update failed.', 'error');
    }
  };

  const confirmDelete = (l: any) => {
    Alert.alert('Delete Locker', `Delete ${l.label}?`, [
      { text: 'Cancel', style: 'cancel' },
      {
        text: 'Delete',
        style: 'destructive',
        onPress: async () => {
          try {
            await apiRequest(`/owner/lockers/${l.id}`, { method: 'DELETE' });
            await hapticSuccess();
            showToast('Locker deleted.');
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
      <ScrollView contentContainerStyle={styles.scroll}>
        <TouchableOpacity
          style={[styles.primaryBtn, { backgroundColor: theme.primary, opacity: adding ? 0.6 : 1 }]}
          onPress={addLocker}
          disabled={adding}
        >
          {adding ? <ActivityIndicator color={theme.primaryInk} /> : (
            <Text style={{ color: theme.primaryInk, fontWeight: '700', fontSize: 14.5 }}>+ Add New Locker</Text>
          )}
        </TouchableOpacity>
        <Text style={{ color: theme.textMuted, fontSize: 12, marginBottom: 12 }}>
          Tap any locker to toggle Available / Occupied. Long-press to delete.
        </Text>

        {loading ? (
          <ListSkeleton theme={theme} />
        ) : lockers.length === 0 ? (
          <Text style={{ color: theme.textMuted, textAlign: 'center', marginTop: 24 }}>No lockers configured yet.</Text>
        ) : (
          <View style={styles.lockerGrid}>
            {lockers.map((l) => (
              <TouchableOpacity
                key={l.id}
                onPress={() => toggleLocker(l)}
                onLongPress={() => confirmDelete(l)}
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
                  {l.available ? '✓ Available' : '● Occupied'}
                </Text>
              </TouchableOpacity>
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
  deleteBtn: { borderRadius: 12, paddingVertical: 12, alignItems: 'center', borderWidth: 1.2, marginTop: 4 },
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
