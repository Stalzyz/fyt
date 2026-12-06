import React from 'react';
import { SafeAreaView, ScrollView, StyleSheet, Text, TouchableOpacity, View } from 'react-native';
import { Ionicons } from '@expo/vector-icons';
import { useNavigation } from '@react-navigation/native';
import { useAuth } from '../context/AuthContext';
import { hapticTap } from '../utils/whatsapp';

interface ModuleTile {
  key: string;
  title: string;
  subtitle: string;
  icon: keyof typeof Ionicons.glyphMap;
  route: string;
  accent?: string;
  roles: Array<'member' | 'coach' | 'owner' | 'super_admin'>;
}

const ALL_MODULES: ModuleTile[] = [
  {
    key: 'plans',
    title: 'Membership Plans',
    subtitle: 'Create, edit & price plans',
    icon: 'ribbon-outline',
    route: 'Plans',
    roles: ['owner', 'super_admin'],
  },
  {
    key: 'coaches',
    title: 'Coaches & Staff',
    subtitle: 'Add & manage gym trainers',
    icon: 'people-circle-outline',
    route: 'Coaches',
    roles: ['owner', 'super_admin'],
  },
  {
    key: 'outlets',
    title: 'Outlets & QR',
    subtitle: 'Branches & shareable QR links',
    icon: 'business-outline',
    route: 'Outlets',
    roles: ['owner', 'super_admin'],
  },
  {
    key: 'attendance_feed',
    title: 'Today Check-Ins',
    subtitle: 'Live feed & manual check-in',
    icon: 'checkmark-done-circle-outline',
    route: 'AttendanceFeed',
    roles: ['coach', 'owner', 'super_admin'],
  },
  {
    key: 'crm_pipeline',
    title: 'CRM Pipeline',
    subtitle: 'Leads, status & 1-tap convert',
    icon: 'funnel-outline',
    route: 'CrmPipeline',
    roles: ['owner', 'super_admin'],
  },
  {
    key: 'expenses',
    title: 'Expenses & Cash',
    subtitle: 'Log costs & daily net cash',
    icon: 'wallet-outline',
    route: 'Expenses',
    roles: ['owner', 'super_admin'],
  },
  {
    key: 'reports',
    title: 'Revenue Reports',
    subtitle: '7-day trends & monthly profit',
    icon: 'bar-chart-outline',
    route: 'Reports',
    roles: ['owner', 'super_admin'],
  },
  {
    key: 'workouts_builder',
    title: 'Workout Builder',
    subtitle: 'Create & assign routines',
    icon: 'barbell-outline',
    route: 'WorkoutBuilder',
    roles: ['coach', 'owner', 'super_admin'],
  },
  {
    key: 'diet_builder',
    title: 'Diet Builder',
    subtitle: 'Create & assign meal plans',
    icon: 'nutrition-outline',
    route: 'DietBuilder',
    roles: ['coach', 'owner', 'super_admin'],
  },
  {
    key: 'health',
    title: 'Health & BMI',
    subtitle: 'Weight, body stats & logs',
    icon: 'fitness-outline',
    route: 'HealthTracker',
    roles: ['member', 'coach', 'owner', 'super_admin'],
  },
  {
    key: 'classes',
    title: 'Classes & Events',
    subtitle: 'Schedules & gym events',
    icon: 'calendar-outline',
    route: 'ClassesEvents',
    roles: ['member', 'coach', 'owner', 'super_admin'],
  },
  {
    key: 'notices',
    title: 'Notice Board',
    subtitle: 'Gym updates & announcements',
    icon: 'megaphone-outline',
    route: 'NoticeBoard',
    roles: ['member', 'coach', 'owner', 'super_admin'],
  },
  {
    key: 'products',
    title: 'Store & Products',
    subtitle: 'Supplements & merchandise',
    icon: 'bag-handle-outline',
    route: 'Products',
    roles: ['member', 'coach', 'owner', 'super_admin'],
  },
  {
    key: 'lockers',
    title: 'Lockers',
    subtitle: 'Availability & status',
    icon: 'lock-closed-outline',
    route: 'Lockers',
    roles: ['owner', 'super_admin'],
  },
];

export default function ModulesHubScreen() {
  const { user, branding, theme } = useAuth();
  const navigation = useNavigation<any>();
  const role = user?.role || 'member';

  const visibleModules = ALL_MODULES.filter((m) => m.roles.includes(role));

  return (
    <SafeAreaView style={[styles.safe, { backgroundColor: theme.bg }]}>
      <ScrollView contentContainerStyle={styles.scroll}>
        <Text style={[styles.kicker, { color: theme.primary }]}>
          {branding.name.toUpperCase()} &middot; ALL MODULES
        </Text>
        <Text style={[styles.title, { color: theme.text }]}>Workspace Modules</Text>
        <Text style={{ color: theme.textMuted, fontSize: 13.5, marginBottom: 18 }}>
          Every Bengrid tool right from your phone.
        </Text>

        <View style={styles.grid}>
          {visibleModules.map((mod) => (
            <TouchableOpacity
              key={mod.key}
              style={[styles.tile, { backgroundColor: theme.surface, borderColor: theme.border }]}
              onPress={() => {
                hapticTap();
                navigation.navigate(mod.route);
              }}
            >
              <View style={[styles.iconWrap, { backgroundColor: 'rgba(247,172,43,0.14)' }]}>
                <Ionicons name={mod.icon} size={24} color={theme.primary} />
              </View>
              <Text style={[styles.tileTitle, { color: theme.text }]}>{mod.title}</Text>
              <Text style={[styles.tileSub, { color: theme.textMuted }]} numberOfLines={2}>
                {mod.subtitle}
              </Text>
            </TouchableOpacity>
          ))}
        </View>
      </ScrollView>
    </SafeAreaView>
  );
}

const styles = StyleSheet.create({
  safe: { flex: 1 },
  scroll: { padding: 18, paddingBottom: 40 },
  kicker: { fontSize: 11, fontWeight: '700', letterSpacing: 1.2, marginBottom: 4 },
  title: { fontSize: 22, fontWeight: '700', marginBottom: 4 },
  grid: { flexDirection: 'row', flexWrap: 'wrap', gap: 12 },
  tile: {
    width: '47.5%',
    borderRadius: 16,
    borderWidth: 1,
    padding: 16,
    minHeight: 136,
  },
  iconWrap: {
    width: 44,
    height: 44,
    borderRadius: 12,
    justifyContent: 'center',
    alignItems: 'center',
    marginBottom: 12,
  },
  tileTitle: { fontSize: 15, fontWeight: '700', marginBottom: 4 },
  tileSub: { fontSize: 12, lineHeight: 17 },
});
