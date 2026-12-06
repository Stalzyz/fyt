import React, { useEffect, useState } from 'react';
import {
  ActivityIndicator,
  Image,
  Modal,
  SafeAreaView,
  StyleSheet,
  Text,
  TouchableOpacity,
  View,
} from 'react-native';
import { NavigationContainer, DarkTheme, useNavigation } from '@react-navigation/native';
import { createBottomTabNavigator } from '@react-navigation/bottom-tabs';
import { createNativeStackNavigator } from '@react-navigation/native-stack';
import { Ionicons } from '@expo/vector-icons';
import { useAuth } from '../context/AuthContext';
import { hapticTap } from '../utils/whatsapp';
import LoginScreen from '../screens/LoginScreen';
import DashboardScreen from '../screens/DashboardScreen';
import QrScannerScreen from '../screens/QrScannerScreen';
import RecordsScreen from '../screens/RecordsScreen';
import ModulesHubScreen from '../screens/ModulesHubScreen';
import MoneyHubScreen from '../screens/MoneyHubScreen';
import ProfileScreen from '../screens/ProfileScreen';
import MemberDetailScreen from '../screens/modules/MemberDetailScreen';
import {
  AttendanceFeedScreen,
  CrmPipelineScreen,
  ExpensesScreen,
  ReportsScreen,
} from '../screens/modules/OwnerOpsScreens';
import {
  ClassesEventsScreen,
  HealthTrackerScreen,
  LockersScreen,
  NoticeBoardScreen,
  ProductsScreen,
} from '../screens/modules/CommunityModulesScreens';
import { CoachesScreen, OutletsScreen, PlansScreen } from '../screens/modules/Sprint1CrudScreens';
import { DietBuilderScreen, WorkoutBuilderScreen } from '../screens/modules/TrainingBuilderScreens';

const Tab = createBottomTabNavigator();
const Stack = createNativeStackNavigator();

function DummyQuickScreen() {
  return null;
}

function BiometricLockScreen() {
  const { branding, theme, unlockWithBiometrics, signOut } = useAuth();

  useEffect(() => {
    unlockWithBiometrics();
  }, []);

  return (
    <SafeAreaView style={[styles.lockSafe, { backgroundColor: theme.bg }]}>
      <View style={styles.lockCard}>
        {branding.logo_url ? (
          <Image source={{ uri: branding.logo_url }} style={styles.lockLogo} resizeMode="contain" />
        ) : null}
        <Ionicons name="finger-print-outline" size={56} color={theme.primary} style={{ marginVertical: 18 }} />
        <Text style={[styles.lockTitle, { color: theme.text }]}>{branding.name} Locked</Text>
        <Text style={{ color: theme.textMuted, textAlign: 'center', marginTop: 6, marginBottom: 24 }}>
          Use Face ID or Touch ID to unlock your workspace.
        </Text>
        <TouchableOpacity
          style={[styles.unlockBtn, { backgroundColor: theme.primary }]}
          onPress={unlockWithBiometrics}
        >
          <Text style={{ color: theme.primaryInk, fontWeight: '700', fontSize: 15 }}>
            Unlock with Biometrics
          </Text>
        </TouchableOpacity>
        <TouchableOpacity style={{ marginTop: 18 }} onPress={signOut}>
          <Text style={{ color: theme.textMuted, fontSize: 13.5 }}>Sign in with password instead</Text>
        </TouchableOpacity>
      </View>
    </SafeAreaView>
  );
}

function MainTabs() {
  const { user, theme } = useAuth();
  const navigation = useNavigation<any>();
  const [quickOpen, setQuickOpen] = useState(false);

  const role = user?.role || 'member';
  const isOwner = role === 'owner' || role === 'super_admin';
  const isCoach = role === 'coach';

  const quickActions: Array<{
    label: string;
    sub: string;
    icon: keyof typeof Ionicons.glyphMap;
    route: string;
  }> = [
    { label: 'Manual Check-In', sub: 'Mark member attendance now', icon: 'checkmark-circle-outline', route: 'AttendanceFeed' },
    { label: 'Log Expense', sub: 'Record daily gym spend', icon: 'wallet-outline', route: 'Expenses' },
    { label: 'CRM Leads & Convert', sub: 'Follow up or convert walk-ins', icon: 'funnel-outline', route: 'CrmPipeline' },
    { label: 'Build Workout Plan', sub: 'Assign exercises to a member', icon: 'barbell-outline', route: 'WorkoutBuilder' },
    { label: 'Build Diet Plan', sub: 'Assign meal schedule', icon: 'nutrition-outline', route: 'DietBuilder' },
    { label: 'Post Gym Notice', sub: 'Publish announcement + push', icon: 'megaphone-outline', route: 'NoticeBoard' },
    { label: 'Scan Outlet QR', sub: 'Open camera check-in scanner', icon: 'qr-code-outline', route: 'QrScanner' },
  ];

  return (
    <>
      <Tab.Navigator
        screenOptions={({ route }) => ({
          headerShown: false,
          tabBarStyle: {
            backgroundColor: theme.surface,
            borderTopColor: theme.border,
            height: 66,
            paddingBottom: 9,
            paddingTop: 6,
          },
          tabBarActiveTintColor: theme.primary,
          tabBarInactiveTintColor: theme.textMuted,
          tabBarLabelStyle: { fontSize: 11, fontWeight: '600' },
          tabBarIcon: ({ color, size, focused }) => {
            let iconName: keyof typeof Ionicons.glyphMap = 'home-outline';
            if (route.name === 'Home') iconName = focused ? 'home' : 'home-outline';
            else if (route.name === 'Records') iconName = focused ? 'people' : 'people-outline';
            else if (route.name === 'Money') iconName = focused ? 'wallet' : 'wallet-outline';
            else if (route.name === 'Modules') iconName = focused ? 'grid' : 'grid-outline';
            else if (route.name === 'Profile') iconName = focused ? 'person-circle' : 'person-circle-outline';
            else if (route.name === 'CheckIns') iconName = focused ? 'checkmark-done-circle' : 'checkmark-done-circle-outline';
            return <Ionicons name={iconName} size={size} color={color} />;
          },
        })}
      >
        <Tab.Screen name="Home" component={DashboardScreen} />

        {isCoach ? (
          <Tab.Screen name="CheckIns" component={AttendanceFeedScreen} options={{ title: 'Check-Ins' }} />
        ) : (
          <Tab.Screen
            name="Records"
            component={RecordsScreen}
            options={{ title: isOwner ? 'Members' : 'My Gym' }}
          />
        )}

        {isOwner ? (
          <Tab.Screen
            name="QuickAction"
            component={DummyQuickScreen}
            options={{
              title: '',
              tabBarButton: () => (
                <TouchableOpacity
                  style={styles.centerBtnWrap}
                  onPress={() => {
                    hapticTap();
                    setQuickOpen(true);
                  }}
                >
                  <View style={[styles.centerBtn, { backgroundColor: theme.primary }]}>
                    <Ionicons name="add" size={28} color={theme.primaryInk} />
                  </View>
                </TouchableOpacity>
              ),
            }}
          />
        ) : (
          <Tab.Screen
            name="QR"
            component={QrScannerScreen}
            options={{
              title: '',
              tabBarButton: ({ onPress }) => (
                <TouchableOpacity
                  style={styles.centerBtnWrap}
                  onPress={(e) => {
                    hapticTap();
                    onPress?.(e);
                  }}
                >
                  <View style={[styles.centerBtn, { backgroundColor: theme.primary }]}>
                    <Ionicons name="qr-code-outline" size={24} color={theme.primaryInk} />
                  </View>
                </TouchableOpacity>
              ),
            }}
          />
        )}

        {isOwner ? (
          <>
            <Tab.Screen name="Money" component={MoneyHubScreen} />
            <Tab.Screen name="Modules" component={ModulesHubScreen} options={{ title: 'More' }} />
          </>
        ) : (
          <>
            <Tab.Screen name="Modules" component={ModulesHubScreen} options={{ title: isCoach ? 'Tools' : 'Explore' }} />
            <Tab.Screen name="Profile" component={ProfileScreen} />
          </>
        )}
      </Tab.Navigator>

      {/* Owner Global Quick-Action Sheet */}
      <Modal visible={quickOpen} transparent animationType="fade" onRequestClose={() => setQuickOpen(false)}>
        <TouchableOpacity style={styles.sheetOverlay} activeOpacity={1} onPress={() => setQuickOpen(false)}>
          <View style={[styles.sheetCard, { backgroundColor: theme.surface, borderColor: theme.border }]}>
            <View style={styles.sheetHandle} />
            <Text style={[styles.sheetTitle, { color: theme.text }]}>Quick Action</Text>
            {quickActions.map((act) => (
              <TouchableOpacity
                key={act.label}
                style={[styles.sheetRow, { borderColor: theme.border }]}
                onPress={() => {
                  hapticTap();
                  setQuickOpen(false);
                  navigation.navigate(act.route);
                }}
              >
                <View style={[styles.sheetIcon, { backgroundColor: 'rgba(247,172,43,0.14)' }]}>
                  <Ionicons name={act.icon} size={20} color={theme.primary} />
                </View>
                <View style={{ flex: 1 }}>
                  <Text style={{ color: theme.text, fontWeight: '700', fontSize: 14.5 }}>{act.label}</Text>
                  <Text style={{ color: theme.textMuted, fontSize: 12 }}>{act.sub}</Text>
                </View>
                <Ionicons name="chevron-forward" size={18} color={theme.textMuted} />
              </TouchableOpacity>
            ))}
          </View>
        </TouchableOpacity>
      </Modal>
    </>
  );
}

export default function AppNavigator() {
  const { user, loading, theme, biometricLocked } = useAuth();

  if (loading) {
    return (
      <View style={{ flex: 1, backgroundColor: theme.bg, justifyContent: 'center', alignItems: 'center' }}>
        <ActivityIndicator size="large" color={theme.primary} />
      </View>
    );
  }

  if (!user) {
    return <LoginScreen />;
  }

  if (biometricLocked) {
    return <BiometricLockScreen />;
  }

  const navTheme = {
    ...DarkTheme,
    colors: {
      ...DarkTheme.colors,
      primary: theme.primary,
      background: theme.bg,
      card: theme.surface,
      text: theme.text,
      border: theme.border,
    },
  };

  return (
    <NavigationContainer theme={navTheme}>
      <Stack.Navigator
        screenOptions={{
          headerStyle: { backgroundColor: theme.surface },
          headerTintColor: theme.primary,
          headerTitleStyle: { color: theme.text, fontWeight: '700' },
          contentStyle: { backgroundColor: theme.bg },
        }}
      >
        <Stack.Screen name="MainTabs" component={MainTabs} options={{ headerShown: false }} />
        <Stack.Screen name="ProfileScreen" component={ProfileScreen} options={{ title: 'Account & Security' }} />
        <Stack.Screen name="QrScanner" component={QrScannerScreen} options={{ title: 'Outlet QR Check-In' }} />
        <Stack.Screen name="MemberDetail" component={MemberDetailScreen} options={{ title: 'Member Profile' }} />
        <Stack.Screen name="Plans" component={PlansScreen} options={{ title: 'Membership Plans' }} />
        <Stack.Screen name="Coaches" component={CoachesScreen} options={{ title: 'Coaches & Trainers' }} />
        <Stack.Screen name="Outlets" component={OutletsScreen} options={{ title: 'Outlets & QR' }} />
        <Stack.Screen name="Expenses" component={ExpensesScreen} options={{ title: 'Expenses & Cash' }} />
        <Stack.Screen name="AttendanceFeed" component={AttendanceFeedScreen} options={{ title: 'Today Check-Ins' }} />
        <Stack.Screen name="Reports" component={ReportsScreen} options={{ title: 'Revenue Reports' }} />
        <Stack.Screen name="CrmPipeline" component={CrmPipelineScreen} options={{ title: 'CRM Pipeline' }} />
        <Stack.Screen name="HealthTracker" component={HealthTrackerScreen} options={{ title: 'Health & BMI' }} />
        <Stack.Screen name="WorkoutBuilder" component={WorkoutBuilderScreen} options={{ title: 'Workout Builder' }} />
        <Stack.Screen name="DietBuilder" component={DietBuilderScreen} options={{ title: 'Diet Builder' }} />
        <Stack.Screen name="ClassesEvents" component={ClassesEventsScreen} options={{ title: 'Classes & Events' }} />
        <Stack.Screen name="NoticeBoard" component={NoticeBoardScreen} options={{ title: 'Notice Board' }} />
        <Stack.Screen name="Products" component={ProductsScreen} options={{ title: 'Store & Products' }} />
        <Stack.Screen name="Lockers" component={LockersScreen} options={{ title: 'Lockers' }} />
      </Stack.Navigator>
    </NavigationContainer>
  );
}

const styles = StyleSheet.create({
  lockSafe: { flex: 1, justifyContent: 'center', alignItems: 'center', padding: 24 },
  lockCard: { width: '100%', alignItems: 'center' },
  lockLogo: { width: 140, height: 48, marginBottom: 8 },
  lockTitle: { fontSize: 22, fontWeight: '700' },
  unlockBtn: { width: '100%', paddingVertical: 14, borderRadius: 12, alignItems: 'center' },
  centerBtnWrap: {
    top: -14,
    justifyContent: 'center',
    alignItems: 'center',
    width: 66,
  },
  centerBtn: {
    width: 54,
    height: 54,
    borderRadius: 27,
    justifyContent: 'center',
    alignItems: 'center',
    shadowColor: '#000',
    shadowOpacity: 0.35,
    shadowRadius: 8,
    elevation: 8,
  },
  sheetOverlay: {
    flex: 1,
    backgroundColor: 'rgba(0,0,0,0.68)',
    justifyContent: 'flex-end',
  },
  sheetCard: {
    borderTopLeftRadius: 24,
    borderTopRightRadius: 24,
    borderWidth: 1,
    paddingHorizontal: 20,
    paddingTop: 12,
    paddingBottom: 34,
  },
  sheetHandle: {
    width: 40,
    height: 4,
    borderRadius: 2,
    backgroundColor: 'rgba(255,255,255,0.2)',
    alignSelf: 'center',
    marginBottom: 14,
  },
  sheetTitle: { fontSize: 18, fontWeight: '700', marginBottom: 10 },
  sheetRow: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: 12,
    paddingVertical: 12,
    borderBottomWidth: 1,
  },
  sheetIcon: {
    width: 38,
    height: 38,
    borderRadius: 11,
    justifyContent: 'center',
    alignItems: 'center',
  },
});
