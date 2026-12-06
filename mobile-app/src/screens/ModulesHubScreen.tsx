import React from 'react';
import { SafeAreaView, ScrollView, StyleSheet, Text, TouchableOpacity, View } from 'react-native';
import { Ionicons } from '@expo/vector-icons';
import { useNavigation } from '@react-navigation/native';
import { InitialsAvatar } from '../components/UiPrimitives';
import { useAuth } from '../context/AuthContext';
import { hapticTap } from '../utils/whatsapp';

type Role = 'member' | 'coach' | 'owner' | 'super_admin';

interface BrowseItem {
  key: string;
  title: string;
  icon: keyof typeof Ionicons.glyphMap;
  route: string;
  squircleBg: string;
  roles: Role[];
}

interface BrowseSection {
  title: string;
  items: BrowseItem[];
}

// Apple iOS Settings / Apple Health "Browse" style solid icon squircles
const SECTIONS: BrowseSection[] = [
  {
    title: 'PEOPLE',
    items: [
      { key: 'attendance_feed', title: 'Today’s Check-Ins', icon: 'checkmark', route: 'AttendanceFeed', squircleBg: '#30D158', roles: ['coach', 'owner', 'super_admin'] },
      { key: 'crm_pipeline', title: 'Leads & Enquiries', icon: 'funnel', route: 'CrmPipeline', squircleBg: '#0A84FF', roles: ['owner', 'super_admin'] },
      { key: 'coaches', title: 'Coaches & Trainers', icon: 'people', route: 'Coaches', squircleBg: '#5E5CE6', roles: ['owner', 'super_admin'] },
    ],
  },
  {
    title: 'FINANCE',
    items: [
      { key: 'plans', title: 'Membership Plans', icon: 'ribbon', route: 'Plans', squircleBg: '#FF9F0A', roles: ['owner', 'super_admin'] },
      { key: 'expenses', title: 'Expenses', icon: 'wallet', route: 'Expenses', squircleBg: '#FF453A', roles: ['owner', 'super_admin'] },
      { key: 'reports', title: 'Reports', icon: 'bar-chart', route: 'Reports', squircleBg: '#30D158', roles: ['owner', 'super_admin'] },
    ],
  },
  {
    title: 'TRAINING',
    items: [
      { key: 'workouts_builder', title: 'Workouts', icon: 'barbell', route: 'WorkoutBuilder', squircleBg: '#FF9F0A', roles: ['coach', 'owner', 'super_admin'] },
      { key: 'diet_builder', title: 'Nutrition', icon: 'nutrition', route: 'DietBuilder', squircleBg: '#30D158', roles: ['coach', 'owner', 'super_admin'] },
      { key: 'health', title: 'Body Measurements', icon: 'heart', route: 'HealthTracker', squircleBg: '#FF375F', roles: ['member', 'coach', 'owner', 'super_admin'] },
    ],
  },
  {
    title: 'FACILITY',
    items: [
      { key: 'classes', title: 'Classes & Events', icon: 'calendar', route: 'ClassesEvents', squircleBg: '#BF5AF2', roles: ['member', 'coach', 'owner', 'super_admin'] },
      { key: 'notices', title: 'Notices', icon: 'megaphone', route: 'NoticeBoard', squircleBg: '#FF9F0A', roles: ['member', 'coach', 'owner', 'super_admin'] },
      { key: 'products', title: 'Store', icon: 'bag-handle', route: 'Products', squircleBg: '#64D2FF', roles: ['member', 'coach', 'owner', 'super_admin'] },
      { key: 'outlets', title: 'Outlets & QR', icon: 'business', route: 'Outlets', squircleBg: '#0A84FF', roles: ['owner', 'super_admin'] },
      { key: 'lockers', title: 'Lockers', icon: 'lock-closed', route: 'Lockers', squircleBg: '#636366', roles: ['owner', 'super_admin'] },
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
        <Text style={[styles.largeTitle, { color: theme.text }]}>Modules</Text>

        {isOwner ? (
          <TouchableOpacity
            activeOpacity={0.7}
            style={[styles.appleCard, styles.profileRow, { backgroundColor: theme.surface }]}
            onPress={() => {
              hapticTap();
              navigation.navigate('ProfileScreen');
            }}
          >
            <InitialsAvatar name={user?.name} size={48} />
            <View style={{ flex: 1, marginLeft: 14 }}>
              <Text style={{ color: theme.text, fontWeight: '600', fontSize: 17 }}>{user?.name}</Text>
              <Text style={{ color: theme.textSecondary, fontSize: 13.5, marginTop: 1 }}>
                {branding.name} &middot; Account &amp; Face ID
              </Text>
            </View>
            <Ionicons name="chevron-forward" size={18} color={theme.textMuted} />
          </TouchableOpacity>
        ) : null}

        {SECTIONS.map((sec) => {
          const items = sec.items.filter((it) => it.roles.includes(role));
          if (items.length === 0) return null;
          return (
            <View key={sec.title} style={styles.section}>
              <Text style={[styles.sectionHeader, { color: theme.textSecondary }]}>{sec.title}</Text>
              <View style={[styles.appleCard, { backgroundColor: theme.surface }]}>
                {items.map((mod, idx) => (
                  <View key={mod.key}>
                    <TouchableOpacity
                      activeOpacity={0.65}
                      style={styles.row}
                      onPress={() => {
                        hapticTap();
                        navigation.navigate(mod.route);
                      }}
                    >
                      <View style={[styles.squircle, { backgroundColor: theme.surfaceElevated }]}>
                        <Ionicons name={mod.icon} size={16} color={theme.primary} />
                      </View>
                      <Text style={[styles.rowLabel, { color: theme.text }]}>{mod.title}</Text>
                      <Ionicons name="chevron-forward" size={16} color={theme.textMuted} />
                    </TouchableOpacity>
                    {idx < items.length - 1 ? (
                      <View style={[styles.insetDivider, { backgroundColor: theme.border }]} />
                    ) : null}
                  </View>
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
  scroll: { paddingHorizontal: 16, paddingTop: 10, paddingBottom: 40 },
  largeTitle: {
    fontSize: 34,
    fontWeight: '700',
    letterSpacing: -0.6,
    marginBottom: 18,
    marginLeft: 2,
  },
  section: { marginBottom: 22 },
  sectionHeader: {
    fontSize: 12.5,
    fontWeight: '500',
    letterSpacing: 0.4,
    marginBottom: 7,
    marginLeft: 14,
  },
  appleCard: {
    borderRadius: 12,
    overflow: 'hidden',
  },
  profileRow: {
    flexDirection: 'row',
    alignItems: 'center',
    paddingVertical: 12,
    paddingHorizontal: 14,
    marginBottom: 24,
  },
  row: {
    flexDirection: 'row',
    alignItems: 'center',
    paddingVertical: 11,
    paddingHorizontal: 14,
  },
  squircle: {
    width: 29,
    height: 29,
    borderRadius: 7,
    justifyContent: 'center',
    alignItems: 'center',
    marginRight: 13,
  },
  rowLabel: {
    flex: 1,
    fontSize: 16.5,
    fontWeight: '400',
  },
  insetDivider: {
    height: StyleSheet.hairlineWidth,
    marginLeft: 56,
  },
});
