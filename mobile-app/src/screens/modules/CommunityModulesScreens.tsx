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
import { Ionicons } from '@expo/vector-icons';
import { apiRequest } from '../../api/client';
import { ListSkeleton } from '../../components/SkeletonCard';
import {
  ActionEmptyState,
  FabButton,
  formatHumanDate,
  PopupCardModal,
  QuickDateChips,
  SearchableMemberPicker,
} from '../../components/UiPrimitives';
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
        contentContainerStyle={[styles.scroll, { paddingBottom: 96 }]}
        refreshControl={
          <RefreshControl refreshing={refreshing} onRefresh={() => { setRefreshing(true); load(); }} tintColor={theme.primary} />
        }
      >
        {loading ? (
          <ListSkeleton theme={theme} />
        ) : records.length === 0 ? (
          <ActionEmptyState
            icon="fitness-outline"
            title="No Measurements Logged"
            subtitle="Track weight, waist, chest, and body fat progress over time."
            actionLabel="Log Measurement"
            onAction={() => setModalOpen(true)}
            theme={theme}
          />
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

      <FabButton onPress={() => setModalOpen(true)} theme={theme} />

      <PopupCardModal visible={modalOpen} title="Log Measurement" onClose={() => setModalOpen(false)} theme={theme}>
        {isCoachOrOwner && members.length > 0 ? (
          <>
            <Text style={[styles.label, { color: theme.textSecondary }]}>Member</Text>
            <SearchableMemberPicker
              members={members}
              selectedId={targetUserId}
              onSelect={setTargetUserId}
              theme={theme}
              placeholder="Search & select member"
            />
          </>
        ) : null}
        <Text style={[styles.label, { color: theme.textSecondary }]}>Weight (e.g. 72 kg)</Text>
        <TextInput style={[styles.input, { backgroundColor: theme.surfaceElevated, borderColor: 'transparent', color: theme.text }]} value={weight} onChangeText={setWeight} placeholder="72 kg" placeholderTextColor={theme.textMuted} />
        <Text style={[styles.label, { color: theme.textSecondary }]}>Height (e.g. 175 cm)</Text>
        <TextInput style={[styles.input, { backgroundColor: theme.surfaceElevated, borderColor: 'transparent', color: theme.text }]} value={height} onChangeText={setHeight} placeholder="175 cm" placeholderTextColor={theme.textMuted} />
        <Text style={[styles.label, { color: theme.textSecondary }]}>Waist / Chest / Body Fat</Text>
        <View style={{ flexDirection: 'row', gap: 8 }}>
          <TextInput style={[styles.input, { flex: 1, backgroundColor: theme.surfaceElevated, borderColor: 'transparent', color: theme.text }]} value={waist} onChangeText={setWaist} placeholder="Waist" placeholderTextColor={theme.textMuted} />
          <TextInput style={[styles.input, { flex: 1, backgroundColor: theme.surfaceElevated, borderColor: 'transparent', color: theme.text }]} value={chest} onChangeText={setChest} placeholder="Chest" placeholderTextColor={theme.textMuted} />
          <TextInput style={[styles.input, { flex: 1, backgroundColor: theme.surfaceElevated, borderColor: 'transparent', color: theme.text }]} value={fat} onChangeText={setFat} placeholder="Fat %" placeholderTextColor={theme.textMuted} />
        </View>
        <Text style={[styles.label, { color: theme.textSecondary }]}>Notes</Text>
        <TextInput style={[styles.input, { backgroundColor: theme.surfaceElevated, borderColor: 'transparent', color: theme.text }]} value={notes} onChangeText={setNotes} placeholder="Feeling stronger!" placeholderTextColor={theme.textMuted} />
        <TouchableOpacity
          style={[styles.primaryBtn, { backgroundColor: theme.primary, marginTop: 18, marginBottom: 4, opacity: saving ? 0.6 : 1 }]}
          onPress={handleSave}
          disabled={saving}
        >
          {saving ? <ActivityIndicator color={theme.primaryInk} /> : (
            <Text style={{ color: theme.primaryInk, fontWeight: '700', fontSize: 15 }}>Save Measurement</Text>
          )}
        </TouchableOpacity>
      </PopupCardModal>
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
        <View style={{ flex: 1, flexDirection: 'row', backgroundColor: theme.surface, borderRadius: 10, padding: 3 }}>
          {(['classes', 'events'] as const).map((t) => (
            <TouchableOpacity
              key={t}
              style={{
                flex: 1,
                paddingVertical: 8,
                borderRadius: 8,
                alignItems: 'center',
                backgroundColor: tab === t ? theme.surfaceElevated : 'transparent',
              }}
              onPress={() => { hapticTap(); setTab(t); }}
            >
              <Text style={{ color: tab === t ? theme.text : theme.textSecondary, fontWeight: tab === t ? '600' : '500', fontSize: 13.5 }}>
                {t === 'classes' ? 'Gym Classes' : 'Events'}
              </Text>
            </TouchableOpacity>
          ))}
        </View>
      </View>

      <ScrollView
        contentContainerStyle={[styles.scroll, { paddingBottom: 96 }]}
        refreshControl={<RefreshControl refreshing={refreshing} onRefresh={() => { setRefreshing(true); load(); }} tintColor={theme.primary} />}
      >
        {loading ? (
          <ListSkeleton theme={theme} />
        ) : tab === 'classes' ? (
          (data?.classes || []).length === 0 ? (
            <ActionEmptyState
              icon="calendar-outline"
              title="No Classes Yet"
              subtitle="Create group classes like HIIT, Yoga, Zumba, or CrossFit."
              actionLabel={isOwner ? 'Create Class' : undefined}
              onAction={isOwner ? () => openClassForm() : undefined}
              theme={theme}
            />
          ) : (
            data.classes.map((c: any) => (
              <TouchableOpacity
                key={c.id}
                disabled={!isOwner}
                onPress={() => openClassForm(c)}
                style={[styles.row, { backgroundColor: theme.surface, borderColor: 'transparent', flexDirection: 'row', alignItems: 'center' }]}
              >
                <View style={{ flex: 1 }}>
                  <Text style={{ color: theme.text, fontWeight: '600', fontSize: 15.5 }}>{c.title}</Text>
                  <Text style={{ color: theme.textSecondary, fontSize: 12.5, marginTop: 2 }}>
                    {c.notes || 'Group training session'}
                  </Text>
                </View>
                {c.fees ? (
                  <Text style={{ color: theme.primary, fontWeight: '700', marginRight: 6 }}>
                    {branding.currency_symbol}{c.fees}
                  </Text>
                ) : null}
                {isOwner ? <Ionicons name="chevron-forward" size={16} color={theme.textMuted} /> : null}
              </TouchableOpacity>
            ))
          )
        ) : (data?.events || []).length === 0 ? (
          <ActionEmptyState
            icon="trophy-outline"
            title="No Events Scheduled"
            subtitle="Plan workshops, challenges, or community fitness events."
            actionLabel={isOwner ? 'Create Event' : undefined}
            onAction={isOwner ? () => openEventForm() : undefined}
            theme={theme}
          />
        ) : (
          data.events.map((ev: any) => (
            <TouchableOpacity
              key={ev.id}
              disabled={!isOwner}
              onPress={() => openEventForm(ev)}
              style={[styles.row, { backgroundColor: theme.surface, borderColor: 'transparent', flexDirection: 'row', alignItems: 'center' }]}
            >
              <View style={{ flex: 1 }}>
                <Text style={{ color: theme.text, fontWeight: '600', fontSize: 15.5 }}>{ev.title}</Text>
                <Text style={{ color: theme.textSecondary, fontSize: 12.5, marginTop: 2 }}>
                  {formatHumanDate(ev.start_date)} &middot; {ev.status}
                </Text>
              </View>
              {isOwner ? <Ionicons name="chevron-forward" size={16} color={theme.textMuted} /> : null}
            </TouchableOpacity>
          ))
        )}
      </ScrollView>

      {isOwner ? (
        <FabButton onPress={() => (tab === 'classes' ? openClassForm() : openEventForm())} theme={theme} />
      ) : null}

      {/* Class Popup Card */}
      <PopupCardModal
        visible={classModal}
        title={editClass ? 'Edit Class' : 'New Class'}
        onClose={() => setClassModal(false)}
        theme={theme}
      >
        <Text style={[styles.label, { color: theme.textSecondary }]}>Class Title</Text>
        <TextInput style={[styles.input, { backgroundColor: theme.surfaceElevated, borderColor: 'transparent', color: theme.text }]} value={cTitle} onChangeText={setCTitle} placeholder="Morning HIIT / Yoga" placeholderTextColor={theme.textMuted} />
        <Text style={[styles.label, { color: theme.textSecondary }]}>Fees ({branding.currency_symbol})</Text>
        <TextInput style={[styles.input, { backgroundColor: theme.surfaceElevated, borderColor: 'transparent', color: theme.text }]} keyboardType="numeric" value={cFees} onChangeText={setCFees} placeholder="0 for included" placeholderTextColor={theme.textMuted} />
        <Text style={[styles.label, { color: theme.textSecondary }]}>Schedule / Notes</Text>
        <TextInput style={[styles.input, { backgroundColor: theme.surfaceElevated, borderColor: 'transparent', color: theme.text }]} value={cNotes} onChangeText={setCNotes} placeholder="Mon-Fri 7:00 AM" placeholderTextColor={theme.textMuted} />
        <TouchableOpacity style={[styles.primaryBtn, { backgroundColor: theme.primary, marginTop: 18, marginBottom: 4, opacity: savingClass ? 0.6 : 1 }]} onPress={saveClass} disabled={savingClass}>
          {savingClass ? <ActivityIndicator color={theme.primaryInk} /> : <Text style={{ color: theme.primaryInk, fontWeight: '700', fontSize: 15 }}>{editClass ? 'Save Changes' : 'Create Class'}</Text>}
        </TouchableOpacity>
        {editClass ? (
          <TouchableOpacity style={{ paddingVertical: 11, alignItems: 'center', marginTop: 4 }} onPress={() => deleteClass(editClass)}>
            <Text style={{ color: theme.danger, fontWeight: '600' }}>Delete Class</Text>
          </TouchableOpacity>
        ) : null}
      </PopupCardModal>

      {/* Event Popup Card */}
      <PopupCardModal
        visible={eventModal}
        title={editEvent ? 'Edit Event' : 'New Event'}
        onClose={() => setEventModal(false)}
        theme={theme}
      >
        <Text style={[styles.label, { color: theme.textSecondary }]}>Event Name</Text>
        <TextInput style={[styles.input, { backgroundColor: theme.surfaceElevated, borderColor: 'transparent', color: theme.text }]} value={eTitle} onChangeText={setETitle} placeholder="Sunday Deadlifts Challenge" placeholderTextColor={theme.textMuted} />
        <Text style={[styles.label, { color: theme.textSecondary }]}>Event Date</Text>
        <QuickDateChips value={eDate} onChange={setEDate} theme={theme} />
        <TextInput style={[styles.input, { backgroundColor: theme.surfaceElevated, borderColor: 'transparent', color: theme.text }]} value={eDate} onChangeText={setEDate} placeholder="YYYY-MM-DD" placeholderTextColor={theme.textMuted} />
        <Text style={[styles.label, { color: theme.textSecondary }]}>Description</Text>
        <TextInput style={[styles.input, { backgroundColor: theme.surfaceElevated, borderColor: 'transparent', color: theme.text, height: 74, textAlignVertical: 'top' }]} multiline value={eDesc} onChangeText={setEDesc} placeholder="Details & rules..." placeholderTextColor={theme.textMuted} />
        <TouchableOpacity style={[styles.primaryBtn, { backgroundColor: theme.primary, marginTop: 18, marginBottom: 4, opacity: savingEvent ? 0.6 : 1 }]} onPress={saveEvent} disabled={savingEvent}>
          {savingEvent ? <ActivityIndicator color={theme.primaryInk} /> : <Text style={{ color: theme.primaryInk, fontWeight: '700', fontSize: 15 }}>{editEvent ? 'Save Changes' : 'Create Event'}</Text>}
        </TouchableOpacity>
        {editEvent ? (
          <TouchableOpacity style={{ paddingVertical: 11, alignItems: 'center', marginTop: 4 }} onPress={() => deleteEvent(editEvent)}>
            <Text style={{ color: theme.danger, fontWeight: '600' }}>Delete Event</Text>
          </TouchableOpacity>
        ) : null}
      </PopupCardModal>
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
      <ScrollView contentContainerStyle={[styles.scroll, { paddingBottom: 96 }]}>
        {loading ? (
          <ListSkeleton theme={theme} />
        ) : notices.length === 0 ? (
          <ActionEmptyState
            icon="megaphone-outline"
            title="No Notices Posted"
            subtitle="Share gym timings, holiday updates, or special offers with members."
            actionLabel={isOwner ? 'Post Notice' : undefined}
            onAction={isOwner ? () => openForm() : undefined}
            theme={theme}
          />
        ) : (
          notices.map((n) => (
            <TouchableOpacity
              key={n.id}
              disabled={!isOwner}
              onPress={() => openForm(n)}
              style={[styles.row, { backgroundColor: theme.surface, borderColor: 'transparent' }]}
            >
              <View style={styles.rowBetween}>
                <Text style={{ color: theme.text, fontWeight: '600', fontSize: 15.5, flex: 1 }}>{n.title}</Text>
                {isOwner ? <Ionicons name="chevron-forward" size={16} color={theme.textMuted} /> : null}
              </View>
              <Text style={{ color: theme.textSecondary, fontSize: 13.5, lineHeight: 20, marginTop: 4 }}>{n.description}</Text>
            </TouchableOpacity>
          ))
        )}
      </ScrollView>

      {isOwner ? <FabButton onPress={() => openForm()} theme={theme} /> : null}

      <PopupCardModal
        visible={modalOpen}
        title={editing ? 'Edit Notice' : 'New Notice'}
        onClose={() => setModalOpen(false)}
        theme={theme}
      >
        <Text style={[styles.label, { color: theme.textSecondary }]}>Title</Text>
        <TextInput style={[styles.input, { backgroundColor: theme.surfaceElevated, borderColor: 'transparent', color: theme.text }]} value={title} onChangeText={setTitle} placeholder="New Morning Yoga Batch" placeholderTextColor={theme.textMuted} />
        <Text style={[styles.label, { color: theme.textSecondary }]}>Details</Text>
        <TextInput style={[styles.input, { backgroundColor: theme.surfaceElevated, borderColor: 'transparent', color: theme.text, height: 90, textAlignVertical: 'top' }]} multiline value={description} onChangeText={setDescription} placeholder="Write details for all members..." placeholderTextColor={theme.textMuted} />
        {!editing ? (
          <View style={[styles.rowBetween, { marginTop: 14 }]}>
            <Text style={{ color: theme.text, fontWeight: '500', fontSize: 14 }}>Also send Push Notification</Text>
            <Switch value={sendPush} onValueChange={setSendPush} trackColor={{ false: theme.surfaceElevated, true: theme.primary }} thumbColor="#FFF" />
          </View>
        ) : null}
        <TouchableOpacity style={[styles.primaryBtn, { backgroundColor: theme.primary, marginTop: 18, marginBottom: 4, opacity: saving ? 0.6 : 1 }]} onPress={handleSave} disabled={saving}>
          {saving ? <ActivityIndicator color={theme.primaryInk} /> : <Text style={{ color: theme.primaryInk, fontWeight: '700', fontSize: 15 }}>{editing ? 'Save Changes' : 'Publish Notice'}</Text>}
        </TouchableOpacity>
        {editing ? (
          <TouchableOpacity style={{ paddingVertical: 11, alignItems: 'center', marginTop: 4 }} onPress={() => handleDelete(editing)}>
            <Text style={{ color: theme.danger, fontWeight: '600' }}>Delete Notice</Text>
          </TouchableOpacity>
        ) : null}
      </PopupCardModal>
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
      <ScrollView contentContainerStyle={[styles.scroll, { paddingBottom: 96 }]}>
        {loading ? (
          <ListSkeleton theme={theme} />
        ) : products.length === 0 ? (
          <ActionEmptyState
            icon="bag-handle-outline"
            title="Store is Empty"
            subtitle="Add supplements, shakers, or gym merchandise to your catalog."
            actionLabel={isOwner ? 'Add Product' : undefined}
            onAction={isOwner ? () => openForm() : undefined}
            theme={theme}
          />
        ) : (
          products.map((p) => (
            <TouchableOpacity
              key={p.id}
              disabled={!isOwner}
              onPress={() => openForm(p)}
              style={[styles.row, { backgroundColor: theme.surface, borderColor: 'transparent', flexDirection: 'row', alignItems: 'center' }]}
            >
              <View style={{ flex: 1 }}>
                <Text style={{ color: theme.text, fontWeight: '600', fontSize: 15.5 }}>{p.title}</Text>
                {p.description ? <Text style={{ color: theme.textSecondary, fontSize: 12.5, marginTop: 2 }}>{p.description}</Text> : null}
              </View>
              <Text style={{ color: theme.primary, fontWeight: '700', fontSize: 15.5, marginRight: 6 }}>
                {branding.currency_symbol}{p.price}
              </Text>
              {isOwner ? <Ionicons name="chevron-forward" size={16} color={theme.textMuted} /> : null}
            </TouchableOpacity>
          ))
        )}
      </ScrollView>

      {isOwner ? <FabButton onPress={() => openForm()} theme={theme} /> : null}

      <PopupCardModal
        visible={modalOpen}
        title={editing ? 'Edit Product' : 'New Product'}
        onClose={() => setModalOpen(false)}
        theme={theme}
      >
        <Text style={[styles.label, { color: theme.textSecondary }]}>Product Name</Text>
        <TextInput style={[styles.input, { backgroundColor: theme.surfaceElevated, borderColor: 'transparent', color: theme.text }]} value={title} onChangeText={setTitle} placeholder="Whey Protein 1kg" placeholderTextColor={theme.textMuted} />
        <Text style={[styles.label, { color: theme.textSecondary }]}>Price ({branding.currency_symbol})</Text>
        <TextInput style={[styles.input, { backgroundColor: theme.surfaceElevated, borderColor: 'transparent', color: theme.text }]} keyboardType="numeric" value={price} onChangeText={setPrice} placeholder="2500" placeholderTextColor={theme.textMuted} />
        <Text style={[styles.label, { color: theme.textSecondary }]}>Description</Text>
        <TextInput style={[styles.input, { backgroundColor: theme.surfaceElevated, borderColor: 'transparent', color: theme.text }]} value={description} onChangeText={setDescription} placeholder="Flavor / size details" placeholderTextColor={theme.textMuted} />
        <TouchableOpacity style={[styles.primaryBtn, { backgroundColor: theme.primary, marginTop: 18, marginBottom: 4, opacity: saving ? 0.6 : 1 }]} onPress={handleSave} disabled={saving}>
          {saving ? <ActivityIndicator color={theme.primaryInk} /> : <Text style={{ color: theme.primaryInk, fontWeight: '700', fontSize: 15 }}>{editing ? 'Save Changes' : 'Add Product'}</Text>}
        </TouchableOpacity>
        {editing ? (
          <TouchableOpacity style={{ paddingVertical: 11, alignItems: 'center', marginTop: 4 }} onPress={() => handleDelete(editing)}>
            <Text style={{ color: theme.danger, fontWeight: '600' }}>Delete Product</Text>
          </TouchableOpacity>
        ) : null}
      </PopupCardModal>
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
      <ScrollView contentContainerStyle={[styles.scroll, { paddingBottom: 96 }]}>
        <Text style={{ color: theme.textSecondary, fontSize: 12.5, marginBottom: 12 }}>
          {lockers.filter((l) => l.available).length} Available &middot; {lockers.filter((l) => !l.available).length} Occupied &middot; Tap to toggle, hold to delete
        </Text>

        {loading ? (
          <ListSkeleton theme={theme} />
        ) : lockers.length === 0 ? (
          <ActionEmptyState
            icon="lock-closed-outline"
            title="No Lockers Configured"
            subtitle="Tap + to add lockers and manage member availability."
            actionLabel="Add Locker"
            onAction={addLocker}
            theme={theme}
          />
        ) : (
          <View style={styles.lockerGrid}>
            {lockers.map((l) => (
              <TouchableOpacity
                key={l.id}
                onPress={() => toggleLocker(l)}
                onLongPress={() => confirmDelete(l)}
                style={[styles.lockerCard, { backgroundColor: theme.surface, borderColor: 'transparent' }]}
              >
                <Text style={{ color: theme.text, fontWeight: '600', fontSize: 15 }}>{l.label}</Text>
                <Text style={{ color: l.available ? theme.success : theme.danger, fontSize: 12.5, fontWeight: '600', marginTop: 4 }}>
                  {l.available ? 'Available' : 'Occupied'}
                </Text>
              </TouchableOpacity>
            ))}
          </View>
        )}
      </ScrollView>

      <FabButton onPress={addLocker} theme={theme} disabled={adding} />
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
