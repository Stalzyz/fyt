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
import { useToast } from '../../context/ToastContext';
import { hapticError, hapticSuccess, hapticTap } from '../../utils/whatsapp';

const DAYS = ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday'];

// ─── 1. WORKOUT PLAN BUILDER (COACH & OWNER) ──────────────────────────────────

export function WorkoutBuilderScreen() {
  const { theme } = useAuth();
  const { showToast } = useToast();
  const [workouts, setWorkouts] = useState<any[]>([]);
  const [members, setMembers] = useState<any[]>([]);
  const [loading, setLoading] = useState(true);
  const [refreshing, setRefreshing] = useState(false);

  const [modalOpen, setModalOpen] = useState(false);
  const [memberId, setMemberId] = useState<number | null>(null);
  const [notes, setNotes] = useState('');
  const [exercises, setExercises] = useState<
    Array<{ day: string; activity: string; sets: string; reps: string; weight: string; rest: string }>
  >([{ day: 'Monday', activity: 'Bench Press', sets: '4', reps: '10', weight: '40 kg', rest: '60s' }]);
  const [saving, setSaving] = useState(false);

  const load = useCallback(async () => {
    try {
      const [wRes, mRes] = await Promise.all([apiRequest('/workouts'), apiRequest('/coach/members')]);
      setWorkouts(wRes.workouts || []);
      setMembers(mRes.members || []);
      if (!memberId && mRes.members?.length) setMemberId(mRes.members[0].id);
    } finally {
      setLoading(false);
      setRefreshing(false);
    }
  }, [memberId]);

  useEffect(() => {
    load();
  }, [load]);

  const addExerciseRow = () => {
    hapticTap();
    setExercises((prev) => [...prev, { day: 'Monday', activity: '', sets: '3', reps: '12', weight: '', rest: '60s' }]);
  };

  const updateExercise = (idx: number, field: string, value: string) => {
    setExercises((prev) => prev.map((row, i) => (i === idx ? { ...row, [field]: value } : row)));
  };

  const removeExercise = (idx: number) => {
    setExercises((prev) => prev.filter((_, i) => i !== idx));
  };

  const handleSave = async () => {
    const valid = exercises.filter((e) => e.activity.trim() !== '');
    if (!memberId || valid.length === 0) {
      showToast('Select a member and add at least one exercise.', 'error');
      return;
    }
    setSaving(true);
    try {
      await apiRequest('/workouts', {
        method: 'POST',
        body: { assign_id: memberId, notes: notes.trim(), exercises: valid },
      });
      await hapticSuccess();
      showToast('Workout plan assigned!');
      setModalOpen(false);
      setNotes('');
      setExercises([{ day: 'Monday', activity: '', sets: '3', reps: '12', weight: '', rest: '60s' }]);
      load();
    } catch (err: any) {
      await hapticError();
      showToast(err?.message || 'Could not assign workout.', 'error');
    } finally {
      setSaving(false);
    }
  };

  const handleDelete = (w: any) => {
    Alert.alert('Delete Workout Plan', `Delete plan for ${w.member_name}?`, [
      { text: 'Cancel', style: 'cancel' },
      {
        text: 'Delete',
        style: 'destructive',
        onPress: async () => {
          try {
            await apiRequest(`/workouts/${w.id}`, { method: 'DELETE' });
            await hapticSuccess();
            showToast('Workout plan deleted.');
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
        refreshControl={<RefreshControl refreshing={refreshing} onRefresh={() => { setRefreshing(true); load(); }} tintColor={theme.primary} />}
      >
        <TouchableOpacity
          style={[styles.primaryBtn, { backgroundColor: theme.primary }]}
          onPress={() => { hapticTap(); setModalOpen(true); }}
        >
          <Text style={{ color: theme.primaryInk, fontWeight: '700', fontSize: 14.5 }}>+ Build &amp; Assign Workout Plan</Text>
        </TouchableOpacity>

        {loading ? (
          <ListSkeleton theme={theme} />
        ) : workouts.length === 0 ? (
          <Text style={{ color: theme.textMuted, textAlign: 'center', marginTop: 24 }}>No workout plans assigned yet.</Text>
        ) : (
          workouts.map((w) => (
            <View key={w.id} style={[styles.row, { backgroundColor: theme.surface, borderColor: theme.border }]}>
              <View style={styles.rowBetween}>
                <Text style={{ color: theme.text, fontWeight: '700', fontSize: 15.5 }}>{w.member_name}</Text>
                <TouchableOpacity onPress={() => handleDelete(w)}>
                  <Text style={{ color: theme.danger, fontSize: 12, fontWeight: '700' }}>Delete</Text>
                </TouchableOpacity>
              </View>
              <Text style={{ color: theme.textMuted, fontSize: 12, marginTop: 2, marginBottom: 8 }}>
                {w.start_date} &rarr; {w.end_date} &middot; {(w.exercises || []).length} exercise(s)
              </Text>
              {(w.exercises || []).slice(0, 5).map((ex: any, i: number) => (
                <Text key={i} style={{ color: theme.textSecondary, fontSize: 12.5, marginBottom: 3 }}>
                  • {ex.day}: <Text style={{ color: theme.text, fontWeight: '600' }}>{ex.activity}</Text>
                  {ex.sets ? ` (${ex.sets}×${ex.reps || '-'})` : ''}
                  {ex.weight ? ` • ${ex.weight}` : ''}
                </Text>
              ))}
            </View>
          ))
        )}
      </ScrollView>

      <Modal visible={modalOpen} transparent animationType="slide" onRequestClose={() => setModalOpen(false)}>
        <KeyboardAvoidingView behavior={Platform.OS === 'ios' ? 'padding' : undefined} style={styles.modalOverlay}>
          <View style={[styles.modalSheet, { backgroundColor: theme.surface, borderColor: theme.border }]}>
            <View style={styles.rowBetween}>
              <Text style={[styles.modalTitle, { color: theme.text }]}>Build Workout Plan</Text>
              <TouchableOpacity onPress={() => setModalOpen(false)}>
                <Text style={{ color: theme.textMuted, fontWeight: '600' }}>Close</Text>
              </TouchableOpacity>
            </View>
            <ScrollView style={{ maxHeight: 440 }} showsVerticalScrollIndicator={false}>
              <Text style={[styles.label, { color: theme.textSecondary }]}>Assign to Member *</Text>
              <ScrollView horizontal showsHorizontalScrollIndicator={false} contentContainerStyle={{ gap: 8, paddingVertical: 4 }}>
                {members.map((m) => (
                  <TouchableOpacity
                    key={m.id}
                    style={[styles.chip, { backgroundColor: memberId === m.id ? theme.primary : theme.bg, borderColor: memberId === m.id ? theme.primary : theme.border }]}
                    onPress={() => setMemberId(m.id)}
                  >
                    <Text style={{ color: memberId === m.id ? theme.primaryInk : theme.textSecondary, fontSize: 12, fontWeight: '600' }}>
                      {m.name}
                    </Text>
                  </TouchableOpacity>
                ))}
              </ScrollView>

              <Text style={[styles.label, { color: theme.textSecondary }]}>Coach Notes</Text>
              <TextInput
                style={[styles.input, { backgroundColor: theme.bg, borderColor: theme.border, color: theme.text }]}
                value={notes}
                onChangeText={setNotes}
                placeholder="e.g. Hypertrophy Split — 4 weeks"
                placeholderTextColor={theme.textMuted}
              />

              <Text style={[styles.label, { color: theme.primary, marginTop: 14 }]}>EXERCISES ({exercises.length})</Text>
              {exercises.map((ex, idx) => (
                <View key={idx} style={[styles.exCard, { backgroundColor: theme.bg, borderColor: theme.border }]}>
                  <View style={styles.rowBetween}>
                    <ScrollView horizontal showsHorizontalScrollIndicator={false} contentContainerStyle={{ gap: 6 }}>
                      {DAYS.map((d) => (
                        <TouchableOpacity
                          key={d}
                          style={[styles.dayPill, { backgroundColor: ex.day === d ? theme.primary : theme.surface }]}
                          onPress={() => updateExercise(idx, 'day', d)}
                        >
                          <Text style={{ color: ex.day === d ? theme.primaryInk : theme.textMuted, fontSize: 11, fontWeight: '700' }}>
                            {d.slice(0, 3)}
                          </Text>
                        </TouchableOpacity>
                      ))}
                    </ScrollView>
                    {exercises.length > 1 ? (
                      <TouchableOpacity onPress={() => removeExercise(idx)} style={{ paddingLeft: 8 }}>
                        <Text style={{ color: theme.danger, fontSize: 12, fontWeight: '700' }}>✕</Text>
                      </TouchableOpacity>
                    ) : null}
                  </View>
                  <TextInput
                    style={[styles.input, { backgroundColor: theme.surface, borderColor: theme.border, color: theme.text, marginTop: 8 }]}
                    value={ex.activity}
                    onChangeText={(v) => updateExercise(idx, 'activity', v)}
                    placeholder="Exercise name (e.g. Barbell Squat)"
                    placeholderTextColor={theme.textMuted}
                  />
                  <View style={{ flexDirection: 'row', gap: 6, marginTop: 8 }}>
                    <TextInput style={[styles.smallInput, { backgroundColor: theme.surface, borderColor: theme.border, color: theme.text }]} value={ex.sets} onChangeText={(v) => updateExercise(idx, 'sets', v)} placeholder="Sets" placeholderTextColor={theme.textMuted} />
                    <TextInput style={[styles.smallInput, { backgroundColor: theme.surface, borderColor: theme.border, color: theme.text }]} value={ex.reps} onChangeText={(v) => updateExercise(idx, 'reps', v)} placeholder="Reps" placeholderTextColor={theme.textMuted} />
                    <TextInput style={[styles.smallInput, { backgroundColor: theme.surface, borderColor: theme.border, color: theme.text }]} value={ex.weight} onChangeText={(v) => updateExercise(idx, 'weight', v)} placeholder="Weight" placeholderTextColor={theme.textMuted} />
                    <TextInput style={[styles.smallInput, { backgroundColor: theme.surface, borderColor: theme.border, color: theme.text }]} value={ex.rest} onChangeText={(v) => updateExercise(idx, 'rest', v)} placeholder="Rest" placeholderTextColor={theme.textMuted} />
                  </View>
                </View>
              ))}

              <TouchableOpacity
                style={[styles.addExBtn, { borderColor: theme.primary }]}
                onPress={addExerciseRow}
              >
                <Text style={{ color: theme.primary, fontWeight: '700', fontSize: 13 }}>+ Add Another Exercise</Text>
              </TouchableOpacity>
            </ScrollView>

            <TouchableOpacity
              style={[styles.primaryBtn, { backgroundColor: theme.primary, marginTop: 14, marginBottom: 0, opacity: saving ? 0.6 : 1 }]}
              onPress={handleSave}
              disabled={saving}
            >
              {saving ? <ActivityIndicator color={theme.primaryInk} /> : (
                <Text style={{ color: theme.primaryInk, fontWeight: '700', fontSize: 15 }}>Assign Workout Plan</Text>
              )}
            </TouchableOpacity>
          </View>
        </KeyboardAvoidingView>
      </Modal>
    </SafeAreaView>
  );
}

// ─── 2. DIET / NUTRITION PLAN BUILDER (COACH & OWNER) ─────────────────────────

export function DietBuilderScreen() {
  const { theme } = useAuth();
  const { showToast } = useToast();
  const [plans, setPlans] = useState<any[]>([]);
  const [members, setMembers] = useState<any[]>([]);
  const [loading, setLoading] = useState(true);
  const [refreshing, setRefreshing] = useState(false);

  const [modalOpen, setModalOpen] = useState(false);
  const [memberId, setMemberId] = useState<number | null>(null);
  const [breakfast, setBreakfast] = useState('');
  const [lunch, setLunch] = useState('');
  const [preWorkout, setPreWorkout] = useState('');
  const [postWorkout, setPostWorkout] = useState('');
  const [dinner, setDinner] = useState('');
  const [saving, setSaving] = useState(false);

  const load = useCallback(async () => {
    try {
      const [nRes, mRes] = await Promise.all([apiRequest('/nutrition'), apiRequest('/coach/members')]);
      setPlans(nRes.plans || []);
      setMembers(mRes.members || []);
      if (!memberId && mRes.members?.length) setMemberId(mRes.members[0].id);
    } finally {
      setLoading(false);
      setRefreshing(false);
    }
  }, [memberId]);

  useEffect(() => {
    load();
  }, [load]);

  const handleSave = async () => {
    if (!memberId) {
      showToast('Select a member first.', 'error');
      return;
    }
    const meals = {
      breakfast,
      lunch,
      pre_workout: preWorkout,
      post_workout: postWorkout,
      dinner,
    };
    const hasAny = Object.values(meals).some((v) => v.trim() !== '');
    if (!hasAny) {
      showToast('Enter at least one meal plan item.', 'error');
      return;
    }
    setSaving(true);
    try {
      await apiRequest('/nutrition', {
        method: 'POST',
        body: { user_id: memberId, days: ['All'], meals },
      });
      await hapticSuccess();
      showToast('Diet plan assigned!');
      setModalOpen(false);
      setBreakfast('');
      setLunch('');
      setPreWorkout('');
      setPostWorkout('');
      setDinner('');
      load();
    } catch (err: any) {
      await hapticError();
      showToast(err?.message || 'Could not assign diet plan.', 'error');
    } finally {
      setSaving(false);
    }
  };

  const handleDelete = (p: any) => {
    Alert.alert('Delete Diet Plan', `Delete diet plan for ${p.member_name}?`, [
      { text: 'Cancel', style: 'cancel' },
      {
        text: 'Delete',
        style: 'destructive',
        onPress: async () => {
          try {
            await apiRequest(`/nutrition/${p.id}`, { method: 'DELETE' });
            await hapticSuccess();
            showToast('Diet plan deleted.');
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
        refreshControl={<RefreshControl refreshing={refreshing} onRefresh={() => { setRefreshing(true); load(); }} tintColor={theme.primary} />}
      >
        <TouchableOpacity
          style={[styles.primaryBtn, { backgroundColor: theme.primary }]}
          onPress={() => { hapticTap(); setModalOpen(true); }}
        >
          <Text style={{ color: theme.primaryInk, fontWeight: '700', fontSize: 14.5 }}>+ Build &amp; Assign Diet Plan</Text>
        </TouchableOpacity>

        {loading ? (
          <ListSkeleton theme={theme} />
        ) : plans.length === 0 ? (
          <Text style={{ color: theme.textMuted, textAlign: 'center', marginTop: 24 }}>No diet plans assigned yet.</Text>
        ) : (
          plans.map((p) => (
            <View key={p.id} style={[styles.row, { backgroundColor: theme.surface, borderColor: theme.border }]}>
              <View style={styles.rowBetween}>
                <Text style={{ color: theme.text, fontWeight: '700', fontSize: 15.5 }}>{p.member_name}</Text>
                <TouchableOpacity onPress={() => handleDelete(p)}>
                  <Text style={{ color: theme.danger, fontSize: 12, fontWeight: '700' }}>Delete</Text>
                </TouchableOpacity>
              </View>
              <Text style={{ color: theme.textMuted, fontSize: 12, marginTop: 2, marginBottom: 8 }}>
                {p.start_date} &rarr; {p.end_date}
              </Text>
              {(p.meals || []).map((m: any, i: number) => (
                <Text key={i} style={{ color: theme.textSecondary, fontSize: 12.5, marginBottom: 4 }}>
                  <Text style={{ color: theme.primary, fontWeight: '700' }}>{m.meal}: </Text>
                  {m.description}
                </Text>
              ))}
            </View>
          ))
        )}
      </ScrollView>

      <Modal visible={modalOpen} transparent animationType="slide" onRequestClose={() => setModalOpen(false)}>
        <KeyboardAvoidingView behavior={Platform.OS === 'ios' ? 'padding' : undefined} style={styles.modalOverlay}>
          <View style={[styles.modalSheet, { backgroundColor: theme.surface, borderColor: theme.border }]}>
            <View style={styles.rowBetween}>
              <Text style={[styles.modalTitle, { color: theme.text }]}>Build Diet Plan</Text>
              <TouchableOpacity onPress={() => setModalOpen(false)}>
                <Text style={{ color: theme.textMuted, fontWeight: '600' }}>Close</Text>
              </TouchableOpacity>
            </View>
            <ScrollView style={{ maxHeight: 420 }} showsVerticalScrollIndicator={false}>
              <Text style={[styles.label, { color: theme.textSecondary }]}>Assign to Member *</Text>
              <ScrollView horizontal showsHorizontalScrollIndicator={false} contentContainerStyle={{ gap: 8, paddingVertical: 4 }}>
                {members.map((m) => (
                  <TouchableOpacity
                    key={m.id}
                    style={[styles.chip, { backgroundColor: memberId === m.id ? theme.primary : theme.bg, borderColor: memberId === m.id ? theme.primary : theme.border }]}
                    onPress={() => setMemberId(m.id)}
                  >
                    <Text style={{ color: memberId === m.id ? theme.primaryInk : theme.textSecondary, fontSize: 12, fontWeight: '600' }}>
                      {m.name}
                    </Text>
                  </TouchableOpacity>
                ))}
              </ScrollView>

              <Text style={[styles.label, { color: theme.textSecondary }]}>Breakfast</Text>
              <TextInput style={[styles.input, { backgroundColor: theme.bg, borderColor: theme.border, color: theme.text }]} value={breakfast} onChangeText={setBreakfast} placeholder="e.g. 4 egg whites, oats, banana" placeholderTextColor={theme.textMuted} />
              <Text style={[styles.label, { color: theme.textSecondary }]}>Lunch</Text>
              <TextInput style={[styles.input, { backgroundColor: theme.bg, borderColor: theme.border, color: theme.text }]} value={lunch} onChangeText={setLunch} placeholder="e.g. 150g grilled chicken, brown rice, salad" placeholderTextColor={theme.textMuted} />
              <Text style={[styles.label, { color: theme.textSecondary }]}>Pre-Workout</Text>
              <TextInput style={[styles.input, { backgroundColor: theme.bg, borderColor: theme.border, color: theme.text }]} value={preWorkout} onChangeText={setPreWorkout} placeholder="e.g. Black coffee + 1 apple" placeholderTextColor={theme.textMuted} />
              <Text style={[styles.label, { color: theme.textSecondary }]}>Post-Workout</Text>
              <TextInput style={[styles.input, { backgroundColor: theme.bg, borderColor: theme.border, color: theme.text }]} value={postWorkout} onChangeText={setPostWorkout} placeholder="e.g. 1 scoop whey protein" placeholderTextColor={theme.textMuted} />
              <Text style={[styles.label, { color: theme.textSecondary }]}>Dinner</Text>
              <TextInput style={[styles.input, { backgroundColor: theme.bg, borderColor: theme.border, color: theme.text }]} value={dinner} onChangeText={setDinner} placeholder="e.g. Paneer / fish + stir-fried veggies" placeholderTextColor={theme.textMuted} />
            </ScrollView>
            <TouchableOpacity
              style={[styles.primaryBtn, { backgroundColor: theme.primary, marginTop: 14, marginBottom: 0, opacity: saving ? 0.6 : 1 }]}
              onPress={handleSave}
              disabled={saving}
            >
              {saving ? <ActivityIndicator color={theme.primaryInk} /> : (
                <Text style={{ color: theme.primaryInk, fontWeight: '700', fontSize: 15 }}>Assign Diet Plan</Text>
              )}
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
  primaryBtn: { borderRadius: 12, paddingVertical: 13, alignItems: 'center', marginBottom: 14 },
  row: { borderRadius: 12, borderWidth: 1, padding: 14, marginBottom: 10 },
  rowBetween: { flexDirection: 'row', justifyContent: 'space-between', alignItems: 'center' },
  chip: { paddingHorizontal: 12, paddingVertical: 7, borderRadius: 999, borderWidth: 1 },
  exCard: { borderRadius: 12, borderWidth: 1, padding: 10, marginTop: 8 },
  dayPill: { paddingHorizontal: 8, paddingVertical: 4, borderRadius: 6 },
  addExBtn: { marginTop: 12, paddingVertical: 10, borderRadius: 10, borderWidth: 1.2, alignItems: 'center' },
  modalOverlay: { flex: 1, backgroundColor: 'rgba(0,0,0,0.68)', justifyContent: 'flex-end' },
  modalSheet: { borderTopLeftRadius: 22, borderTopRightRadius: 22, borderWidth: 1, padding: 20, paddingBottom: 32 },
  modalTitle: { fontSize: 18, fontWeight: '700', marginBottom: 12 },
  label: { fontSize: 12.5, fontWeight: '600', marginTop: 10, marginBottom: 5 },
  input: { borderWidth: 1, borderRadius: 10, paddingHorizontal: 12, paddingVertical: 9, fontSize: 14 },
  smallInput: { flex: 1, borderWidth: 1, borderRadius: 8, paddingHorizontal: 8, paddingVertical: 7, fontSize: 12.5 },
});
