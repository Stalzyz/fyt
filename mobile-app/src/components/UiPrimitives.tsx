import React, { useMemo, useState } from 'react';
import {
  KeyboardAvoidingView,
  Modal,
  Platform,
  ScrollView,
  StyleSheet,
  Text,
  TextInput,
  TouchableOpacity,
  View,
} from 'react-native';
import { Ionicons } from '@expo/vector-icons';
import { hapticTap } from '../utils/whatsapp';

export function formatTime12h(raw?: string | null): string {
  if (!raw) return '';
  const parts = String(raw).split(':');
  if (parts.length < 2) return String(raw);
  const h = parseInt(parts[0], 10);
  const m = parts[1].padStart(2, '0');
  if (Number.isNaN(h)) return String(raw);
  const suffix = h >= 12 ? 'PM' : 'AM';
  const h12 = h % 12 === 0 ? 12 : h % 12;
  return `${h12}:${m} ${suffix}`;
}

export function formatHumanDate(raw?: string | null): string {
  if (!raw) return '';
  const todayIso = new Date().toISOString().slice(0, 10);
  const parsed = new Date(`${String(raw).slice(0, 10)}T00:00:00`);
  if (Number.isNaN(parsed.getTime())) return String(raw);
  const short = parsed.toLocaleDateString('en-US', { month: 'short', day: 'numeric' });
  if (String(raw).slice(0, 10) === todayIso) return `Today, ${short}`;
  return parsed.toLocaleDateString('en-US', { month: 'short', day: 'numeric', year: 'numeric' });
}

export function FabButton({
  onPress,
  theme,
  icon = 'add',
  disabled = false,
}: {
  onPress: () => void;
  theme: any;
  icon?: keyof typeof Ionicons.glyphMap;
  disabled?: boolean;
}) {
  return (
    <TouchableOpacity
      activeOpacity={0.85}
      disabled={disabled}
      style={[
        styles.fab,
        {
          backgroundColor: theme.primary,
          opacity: disabled ? 0.6 : 1,
        },
      ]}
      onPress={() => {
        hapticTap();
        onPress();
      }}
    >
      <Ionicons name={icon} size={26} color={theme.primaryInk} />
    </TouchableOpacity>
  );
}

export function PopupCardModal({
  visible,
  title,
  onClose,
  theme,
  children,
}: {
  visible: boolean;
  title: string;
  onClose: () => void;
  theme: any;
  children: React.ReactNode;
}) {
  return (
    <Modal visible={visible} transparent animationType="fade" onRequestClose={onClose}>
      <KeyboardAvoidingView
        behavior={Platform.OS === 'ios' ? 'padding' : undefined}
        style={styles.popupBackdrop}
      >
        <View style={[styles.popupCard, { backgroundColor: theme.surface, borderColor: theme.border }]}>
          <View style={styles.popupHeader}>
            <Text style={[styles.popupTitle, { color: theme.text }]}>{title}</Text>
            <TouchableOpacity
              style={[styles.popupClose, { backgroundColor: theme.surfaceElevated }]}
              onPress={onClose}
            >
              <Ionicons name="close" size={18} color={theme.textSecondary} />
            </TouchableOpacity>
          </View>
          <ScrollView style={{ maxHeight: 460 }} showsVerticalScrollIndicator={false} keyboardShouldPersistTaps="handled">
            {children}
          </ScrollView>
        </View>
      </KeyboardAvoidingView>
    </Modal>
  );
}

const AVATAR_PALETTE = [
  { bg: 'rgba(247,172,43,0.18)', fg: '#F7AC2B' },
  { bg: 'rgba(34,201,133,0.18)', fg: '#22C985' },
  { bg: 'rgba(96,165,250,0.18)', fg: '#60A5FA' },
  { bg: 'rgba(192,132,252,0.18)', fg: '#C084FC' },
  { bg: 'rgba(251,146,60,0.18)', fg: '#FB923C' },
];

export function InitialsAvatar({
  name,
  size = 40,
}: {
  name?: string | null;
  size?: number;
}) {
  const clean = (name || 'U').trim();
  const parts = clean.split(/\s+/);
  const initials =
    parts.length >= 2
      ? `${parts[0][0]}${parts[1][0]}`.toUpperCase()
      : clean.slice(0, 2).toUpperCase();
  const hash = clean.split('').reduce((acc, ch) => acc + ch.charCodeAt(0), 0);
  const tone = AVATAR_PALETTE[hash % AVATAR_PALETTE.length];

  return (
    <View
      style={{
        width: size,
        height: size,
        borderRadius: size / 2,
        backgroundColor: tone.bg,
        justifyContent: 'center',
        alignItems: 'center',
      }}
    >
      <Text style={{ color: tone.fg, fontWeight: '800', fontSize: size * 0.36 }}>
        {initials}
      </Text>
    </View>
  );
}

export function StatusPill({
  label,
  tone = 'neutral',
}: {
  label: string;
  tone?: 'success' | 'warning' | 'danger' | 'neutral';
}) {
  const map = {
    success: { bg: 'rgba(34,201,133,0.16)', fg: '#22C985' },
    warning: { bg: 'rgba(247,172,43,0.16)', fg: '#F7AC2B' },
    danger: { bg: 'rgba(239,68,68,0.16)', fg: '#EF4444' },
    neutral: { bg: 'rgba(148,163,184,0.16)', fg: '#94A3B8' },
  }[tone];

  return (
    <View style={[styles.pill, { backgroundColor: map.bg }]}>
      <Text style={{ color: map.fg, fontSize: 11, fontWeight: '700', textTransform: 'uppercase' }}>
        {label}
      </Text>
    </View>
  );
}

export function ActionEmptyState({
  icon,
  title,
  subtitle,
  actionLabel,
  onAction,
  theme,
}: {
  icon: keyof typeof Ionicons.glyphMap;
  title: string;
  subtitle: string;
  actionLabel?: string;
  onAction?: () => void;
  theme: any;
}) {
  return (
    <View style={[styles.emptyCard, { backgroundColor: theme.surface, borderColor: theme.border }]}>
      <View style={[styles.emptyIcon, { backgroundColor: 'rgba(247,172,43,0.12)' }]}>
        <Ionicons name={icon} size={28} color={theme.primary} />
      </View>
      <Text style={[styles.emptyTitle, { color: theme.text }]}>{title}</Text>
      <Text style={[styles.emptySub, { color: theme.textMuted }]}>{subtitle}</Text>
      {actionLabel && onAction ? (
        <TouchableOpacity
          style={[styles.emptyBtn, { backgroundColor: theme.primary }]}
          onPress={() => {
            hapticTap();
            onAction();
          }}
        >
          <Text style={{ color: theme.primaryInk, fontWeight: '700', fontSize: 13.5 }}>{actionLabel}</Text>
        </TouchableOpacity>
      ) : null}
    </View>
  );
}

export function SearchableMemberPicker({
  members,
  selectedId,
  onSelect,
  theme,
  placeholder = 'Select member',
}: {
  members: Array<{ id: number; name: string; email?: string; phone?: string | null; phone_number?: string | null }>;
  selectedId: number | null;
  onSelect: (id: number) => void;
  theme: any;
  placeholder?: string;
}) {
  const [open, setOpen] = useState(false);
  const [q, setQ] = useState('');

  const selected = useMemo(
    () => members.find((m) => m.id === selectedId) || null,
    [members, selectedId]
  );

  const filtered = useMemo(() => {
    const term = q.trim().toLowerCase();
    if (!term) return members;
    return members.filter(
      (m) =>
        m.name.toLowerCase().includes(term) ||
        (m.email || '').toLowerCase().includes(term) ||
        (m.phone || m.phone_number || '').toLowerCase().includes(term)
    );
  }, [members, q]);

  return (
    <>
      <TouchableOpacity
        style={[styles.pickerBtn, { backgroundColor: theme.bg, borderColor: theme.border }]}
        onPress={() => {
          hapticTap();
          setQ('');
          setOpen(true);
        }}
      >
        <View style={{ flexDirection: 'row', alignItems: 'center', gap: 10, flex: 1 }}>
          {selected ? <InitialsAvatar name={selected.name} size={30} /> : null}
          <Text style={{ color: selected ? theme.text : theme.textMuted, fontSize: 14.5, fontWeight: selected ? '600' : '400' }}>
            {selected ? selected.name : placeholder}
          </Text>
        </View>
        <Ionicons name="chevron-down" size={18} color={theme.textMuted} />
      </TouchableOpacity>

      <Modal visible={open} transparent animationType="slide" onRequestClose={() => setOpen(false)}>
        <View style={styles.modalOverlay}>
          <View style={[styles.modalSheet, { backgroundColor: theme.surface, borderColor: theme.border }]}>
            <View style={styles.rowBetween}>
              <Text style={[styles.modalTitle, { color: theme.text }]}>Choose Member</Text>
              <TouchableOpacity onPress={() => setOpen(false)}>
                <Text style={{ color: theme.textMuted, fontWeight: '600' }}>Close</Text>
              </TouchableOpacity>
            </View>
            <View style={[styles.searchBox, { backgroundColor: theme.bg, borderColor: theme.border }]}>
              <Ionicons name="search-outline" size={18} color={theme.textMuted} />
              <TextInput
                style={{ flex: 1, color: theme.text, fontSize: 14.5, paddingVertical: 8 }}
                placeholder="Search by name, phone or email..."
                placeholderTextColor={theme.textMuted}
                value={q}
                onChangeText={setQ}
              />
            </View>
            <ScrollView style={{ maxHeight: 340 }} showsVerticalScrollIndicator={false}>
              {filtered.length === 0 ? (
                <Text style={{ color: theme.textMuted, textAlign: 'center', paddingVertical: 24 }}>
                  No matching members.
                </Text>
              ) : (
                filtered.map((m) => {
                  const active = m.id === selectedId;
                  return (
                    <TouchableOpacity
                      key={m.id}
                      style={[
                        styles.memberRow,
                        {
                          backgroundColor: active ? 'rgba(247,172,43,0.12)' : theme.bg,
                          borderColor: active ? theme.primary : theme.border,
                        },
                      ]}
                      onPress={() => {
                        hapticTap();
                        onSelect(m.id);
                        setOpen(false);
                      }}
                    >
                      <InitialsAvatar name={m.name} size={36} />
                      <View style={{ flex: 1, marginLeft: 10 }}>
                        <Text style={{ color: theme.text, fontWeight: '600', fontSize: 14.5 }}>{m.name}</Text>
                        <Text style={{ color: theme.textMuted, fontSize: 12 }}>
                          {m.phone || m.phone_number || m.email || 'Member'}
                        </Text>
                      </View>
                      {active ? <Ionicons name="checkmark-circle" size={20} color={theme.primary} /> : null}
                    </TouchableOpacity>
                  );
                })
              )}
            </ScrollView>
          </View>
        </View>
      </Modal>
    </>
  );
}

export function QuickDateChips({
  value,
  onChange,
  theme,
}: {
  value: string;
  onChange: (isoDate: string) => void;
  theme: any;
}) {
  const makeDate = (offsetDays: number) => {
    const d = new Date();
    d.setDate(d.getDate() + offsetDays);
    return d.toISOString().slice(0, 10);
  };

  const presets = [
    { label: 'Today', date: makeDate(0) },
    { label: 'Tomorrow', date: makeDate(1) },
    { label: '+7 Days', date: makeDate(7) },
    { label: '+30 Days', date: makeDate(30) },
  ];

  return (
    <View style={{ flexDirection: 'row', flexWrap: 'wrap', gap: 8, marginBottom: 8 }}>
      {presets.map((p) => {
        const active = value === p.date;
        return (
          <TouchableOpacity
            key={p.label}
            style={[
              styles.dateChip,
              {
                backgroundColor: active ? theme.primary : theme.bg,
                borderColor: active ? theme.primary : theme.border,
              },
            ]}
            onPress={() => {
              hapticTap();
              onChange(p.date);
            }}
          >
            <Text style={{ color: active ? theme.primaryInk : theme.textSecondary, fontSize: 12, fontWeight: '600' }}>
              {p.label}
            </Text>
          </TouchableOpacity>
        );
      })}
    </View>
  );
}

const styles = StyleSheet.create({
  pill: { paddingHorizontal: 8, paddingVertical: 4, borderRadius: 999 },
  emptyCard: {
    borderRadius: 16,
    borderWidth: 1,
    padding: 26,
    alignItems: 'center',
    marginTop: 12,
  },
  emptyIcon: {
    width: 56,
    height: 56,
    borderRadius: 28,
    justifyContent: 'center',
    alignItems: 'center',
    marginBottom: 12,
  },
  emptyTitle: { fontSize: 16, fontWeight: '700', marginBottom: 4, textAlign: 'center' },
  emptySub: { fontSize: 13, textAlign: 'center', lineHeight: 19 },
  emptyBtn: { marginTop: 16, paddingHorizontal: 18, paddingVertical: 11, borderRadius: 10 },
  pickerBtn: {
    flexDirection: 'row',
    alignItems: 'center',
    justifyContent: 'space-between',
    borderWidth: 1,
    borderRadius: 10,
    paddingHorizontal: 12,
    paddingVertical: 10,
  },
  modalOverlay: { flex: 1, backgroundColor: 'rgba(0,0,0,0.68)', justifyContent: 'flex-end' },
  modalSheet: { borderTopLeftRadius: 22, borderTopRightRadius: 22, borderWidth: 1, padding: 20, paddingBottom: 32 },
  rowBetween: { flexDirection: 'row', justifyContent: 'space-between', alignItems: 'center', marginBottom: 12 },
  modalTitle: { fontSize: 18, fontWeight: '700' },
  searchBox: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: 8,
    borderWidth: 1,
    borderRadius: 10,
    paddingHorizontal: 12,
    marginBottom: 12,
  },
  memberRow: {
    flexDirection: 'row',
    alignItems: 'center',
    padding: 10,
    borderRadius: 12,
    borderWidth: 1,
    marginBottom: 8,
  },
  dateChip: { paddingHorizontal: 11, paddingVertical: 6, borderRadius: 999, borderWidth: 1 },
  fab: {
    position: 'absolute',
    right: 20,
    bottom: 22,
    width: 56,
    height: 56,
    borderRadius: 28,
    justifyContent: 'center',
    alignItems: 'center',
    shadowColor: '#000',
    shadowOpacity: 0.4,
    shadowRadius: 10,
    shadowOffset: { width: 0, height: 4 },
    elevation: 8,
  },
  popupBackdrop: {
    flex: 1,
    backgroundColor: 'rgba(0,0,0,0.72)',
    justifyContent: 'center',
    paddingHorizontal: 18,
  },
  popupCard: {
    borderRadius: 20,
    borderWidth: StyleSheet.hairlineWidth,
    padding: 20,
    shadowColor: '#000',
    shadowOpacity: 0.45,
    shadowRadius: 18,
    shadowOffset: { width: 0, height: 8 },
    elevation: 12,
  },
  popupHeader: {
    flexDirection: 'row',
    justifyContent: 'space-between',
    alignItems: 'center',
    marginBottom: 14,
  },
  popupTitle: { fontSize: 18, fontWeight: '700', letterSpacing: -0.3 },
  popupClose: {
    width: 30,
    height: 30,
    borderRadius: 15,
    justifyContent: 'center',
    alignItems: 'center',
  },
});
