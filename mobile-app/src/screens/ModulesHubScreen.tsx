import React from 'react';
import { SafeAreaView, ScrollView, StyleSheet, Text, TouchableOpacity, View } from 'react-native';
import { Ionicons } from '@expo/vector-icons';
import { useNavigation } from '@react-navigation/native';
import { InitialsAvatar } from '../components/UiPrimitives';
import { useAuth } from '../context/AuthContext';
import { hapticTap } from '../utils/whatsapp';

type Role = 'member' | 'coach' | 'owner' | 'super_admin';

interface ModuleItem {
  key: string;
  title: string;
  subtitle: string;
  icon: keyof typeof Ionicons.glyphMap;
  route: string;
  tintBg: string;
  tintFg: string;
  roles: Role[];
}

interface ModuleSection {
  title: string;
  items: ModuleItem[];
}

const SECTIONS: ModuleSection[] = [
  {
    title: 'PEOPLE & GROWTH',
    items: [
      {
        key: 'attendance_feed',
        title: 'Today’s Check-Ins',
        subtitle: 'Live visits, manual check-in & check-out',
        icon: 'checkmark-done-circle-outline',
        route: 'AttendanceFeed',
        tintBg: 'rgba(34,201,133,0.14)',
        tintFg: '#22C985',
        roles: ['coach', 'owner', 'super_admin'],
      },
      {
        key: 'crm_pipeline',
        title: 'CRM Pipeline',
        subtitle: 'Enquiry stages, WhatsApp & 1-tap convert',
        icon: 'funnel-outline',
        route: 'CrmPipeline',
        tintBg: 'rgba(96,165,250,0.14)',
        tintFg: '#60A5FA',
        roles: ['owner', 'super_admin'],
      },
      {
        key: 'coaches',
        title: 'Coaches & Trainers',
        subtitle: 'Add staff, specialties & assigned members',
        icon: 'people-circle-outline',
        route: 'Coaches',
        tintBg: 'rgba(192,132,252,0.14)',
        tintFg: '#C084FC',
        roles: ['owner', 'super_admin'],
      },
    ],
  },
  {
    title: 'MONEY & PLANS',
    items: [
      {
        key: 'plans',
        title: 'Membership Plans',
        subtitle: 'Create, edit & price membership packages',
        icon: 'ribbon-outline',
        route: 'Plans',
        tintBg: 'rgba(247,172,43,0.14)',
        tintFg: '#F7AC2B',
        roles: ['owner', 'super_admin'],
      },
      {
        key: 'expenses',
        title: 'Expenses & Cash Register',
        subtitle: 'Log gym costs & monitor net cash',
        icon: 'wallet-outline',
        route: 'Expenses',
        tintBg: 'rgba(239,68,68,0.14)',
        tintFg: '#EF4444',
        roles: ['owner', 'super_admin'],
      },
      {
        key: 'reports',
        title: 'Revenue & Attendance Reports',
        subtitle: '7-day trends & monthly profit summary',
        icon: 'bar-chart-outline',
        route: 'Reports',
        tintBg: 'rgba(34,201,133,0.14)',
        tintFg: '#22C985',
        roles: ['owner', 'super_admin'],
      },
    ],
  },
  {
    title: 'TRAINING & COACHING',
    items: [
      {
        key: 'workouts_builder',
        title: 'Workout Builder',
        subtitle: 'Build & assign daily exercise routines',
        icon: 'barbell-outline',
        route: 'WorkoutBuilder',
        tintBg: 'rgba(247,172,43,0.14)',
        tintFg: '#F7AC2B',
        roles: ['coach', 'owner', 'super_admin'],
      },
      {
        key: 'diet_builder',
        title: 'Diet Plan Builder',
        subtitle: 'Assign meal-by-meal nutrition schedules',
        icon: 'nutrition-outline',
        route: 'DietBuilder',
        tintBg: 'rgba(34,201,133,0.14)',
        tintFg: '#22C985',
        roles: ['coach', 'owner', 'super_admin'],
      },
      {
        key: 'health',
        title: 'Health & Weight Tracker',
        subtitle: 'Body measurements & progress chart',
        icon: 'fitness-outline',
        route: 'HealthTracker',
        tintBg: 'rgba(96,165,250,0.14)',
        tintFg: '#60A5FA',
        roles: ['member', 'coach', 'owner', 'super_admin'],
      },
    ],
  },
  {
    title: 'FACILITY & COMMUNITY',
    items: [
      {
        key: 'classes',
        title: 'Classes & Events',
        subtitle: 'Group training schedules & gym events',
        icon: 'calendar-outline',
        route: 'ClassesEvents',
        tintBg: 'rgba(192,132,252,0.14)',
        tintFg: '#C084FC',
        roles: ['member', 'coach', 'owner', 'super_admin'],
      },
      {
        key: 'notices',
        title: 'Notice Board',
        subtitle: 'Gym announcements & push alerts',
        icon: 'megaphone-outline',
        route: 'NoticeBoard',
        tintBg: 'rgba(251,146,60,0.14)',
        tintFg: '#FB923C',
        roles: ['member', 'coach', 'owner', 'super_admin'],
      },
      {
        key: 'products',
        title: 'Store & Supplements',
        subtitle: 'Products, pricing & gym merchandise',
        icon: 'bag-handle-outline',
        route: 'Products',
        tintBg: 'rgba(247,172,43,0.14)',
        tintFg: '#F7AC2B',
        roles: ['member', 'coach', 'owner', 'super_admin'],
      },
      {
        key: 'outlets',
        title: 'Outlets & QR Posters',
        subtitle: 'Manage branches & share check-in QR links',
        icon: 'business-outline',
        route: 'Outlets',
        tintBg: 'rgba(96,165,250,0.14)',
        tintFg: '#60A5FA',
        roles: ['owner', 'super_admin'],
      },
      {
        key: 'lockers',
        title: 'Lockers',
        subtitle: 'Add lockers & toggle availability',
        icon: 'lock-closed-outline',
        route: 'Lockers',
        tintBg: 'rgba(148,163,184,0.14)',
        tintFg: '#94A3B8',
        roles: ['owner', 'super_admin'],
      },
    ],
  },
];

export default function ModulesHubScreen() {
  const { user, branding, theme } = useAuth();
  const navigation = useNavigation<any>();
  const role: Role = user?.role || 'member';
  const isOwner = role === 'owner' || role === 'super_admin';

  return (
    <SafeAreaView style={[styles.safe, { backgroundColor: theme.bg }]}>
      <ScrollView contentContainerStyle={styles.scroll} showsVerticalScrollIndicator={false}>
        <Text style={[styles.kicker, { color: theme.primary }]}>{branding.name.toUpperCase()}</Text>
        <Text style={[styles.title, { color: theme.text }]}>
          {isOwner ? 'Workspace & Modules' : 'Explore'}
        </Text>

        {isOwner ? (
          <TouchableOpacity
            style={[styles.profileCard, { backgroundColor: theme.surface, borderColor: theme.border }]}
            onPress={() => {
              hapticTap();
              navigation.navigate('ProfileScreen');
            }}
          >
            <InitialsAvatar name={user?.name} size={44} />
            <View style={{ flex: 1, marginLeft: 12 }}>
              <Text style={{ color: theme.text, fontWeight: '700', fontSize: 15.5 }}>{user?.name}</Text>
              <Text style={{ color: theme.textMuted, fontSize: 12.5 }}>
                Account, Face ID Lock &amp; Security
              </Text>
            </View>
            <Ionicons name="chevron-forward" size={18} color={theme.textMuted} />
          </TouchableOpacity>
        ) : null}

        {SECTIONS.map((sec) => {
          const items = sec.items.filter((it) => it.roles.includes(role));
          if (items.length === 0) return null;
          return (
            <View key={sec.title} style={{ marginBottom: 18 }}>
              <Text style={[styles.sectionTitle, { color: theme.textMuted }]}>{sec.title}</Text>
              <View style={[styles.groupCard, { backgroundColor: theme.surface, borderColor: theme.border }]}>
                {items.map((mod, idx) => (
                  <TouchableOpacity
                    key={mod.key}
                    style={[
                      styles.row,
                      idx < items.length - 1 && { borderBottomWidth: 1, borderBottomColor: theme.border },
                    ]}
                    onPress={() => {
                      hapticTap();
                      navigation.navigate(mod.route);
                    }}
                  >
                    <View style={[styles.iconBox, { backgroundColor: mod.tintBg }]}>
                      <Ionicons name={mod.icon} size={20} color={mod.tintFg} />
                    </View>
                    <View style={{ flex: 1 }}>
                      <Text style={[styles.rowTitle, { color: theme.text }]}>{mod.title}</Text>
                      <Text style={{ color: theme.textMuted, fontSize: 12 }} numberOfLines={1}>
                        {mod.subtitle}
                      </Text>
                    </View>
                    <Ionicons name="chevron-forward" size={18} color={theme.textMuted} />
                  </TouchableOpacity>
                ))}
              </View>
            </View>
          );
        })}
      </ScrollView>
    </SafeAreaView>
  );
}

const styles = StyleSheet.create({
  safe: { flex: 1 },
  scroll: { padding: 18, paddingBottom: 48 },
  kicker: { fontSize: 11, fontWeight: '700', letterSpacing: 1.2, marginBottom: 3 },
  title: { fontSize: 23, fontWeight: '700', marginBottom: 16 },
  profileCard: {
    flexDirection: 'row',
    alignItems: 'center',
    borderRadius: 16,
    borderWidth: 1,
    padding: 14,
    marginBottom: 20,
  },
  sectionTitle: {
    fontSize: 11,
    fontWeight: '700',
    letterSpacing: 1.1,
    marginBottom: 8,
    marginLeft: 4,
  },
  groupCard: {
    borderRadius: 16,
    borderWidth: 1,
    overflow: 'hidden',
  },
  row: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: 12,
    paddingVertical: 13,
    paddingHorizontal: 14,
  },
  iconBox: {
    width: 38,
    height: 38,
    borderRadius: 11,
    justifyContent: 'center',
    alignItems: 'center',
  },
  rowTitle: { fontSize: 14.5, fontWeight: '700', marginBottom: 2 },
});
