import React, { useEffect } from 'react';
import {
  ActivityIndicator,
  Image,
  Linking,
  SafeAreaView,
  StyleSheet,
  Text,
  TouchableOpacity,
  View,
} from 'react-native';
import { NavigationContainer, DarkTheme } from '@react-navigation/native';
import { createBottomTabNavigator } from '@react-navigation/bottom-tabs';
import { createNativeStackNavigator } from '@react-navigation/native-stack';
import { Ionicons } from '@expo/vector-icons';
import { useAuth } from '../context/AuthContext';
import LoginScreen from '../screens/LoginScreen';
import DashboardScreen from '../screens/DashboardScreen';
import QrScannerScreen from '../screens/QrScannerScreen';
import RecordsScreen from '../screens/RecordsScreen';
import ModulesHubScreen from '../screens/ModulesHubScreen';
import MoneyHubScreen from '../screens/MoneyHubScreen';
import NotificationsScreen from '../screens/NotificationsScreen';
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
        <Ionicons name="lock-closed" size={44} color={theme.textSecondary} style={{ marginVertical: 18 }} />
        <Text style={[styles.lockTitle, { color: theme.text }]}>{branding.name} is Locked</Text>
        <Text style={{ color: theme.textSecondary, textAlign: 'center', marginTop: 6, marginBottom: 28, fontSize: 15 }}>
          Authenticate with Face ID or Touch ID to continue.
        </Text>
        <TouchableOpacity
          style={[styles.unlockBtn, { backgroundColor: theme.primary }]}
          onPress={unlockWithBiometrics}
        >
          <Text style={{ color: theme.primaryInk, fontWeight: '600', fontSize: 16 }}>
            Unlock
          </Text>
        </TouchableOpacity>
        <TouchableOpacity style={{ marginTop: 20 }} onPress={signOut}>
          <Text style={{ color: theme.info, fontSize: 15 }}>Sign in with Password</Text>
        </TouchableOpacity>
      </View>
    </SafeAreaView>
  );
}

function MainTabs() {
  const { user, theme } = useAuth();
  const role = user?.role || 'member';
  const isOwner = role === 'owner' || role === 'super_admin';
  const isCoach = role === 'coach';

  return (
    <Tab.Navigator
      screenOptions={({ route }) => ({
        headerShown: false,
        tabBarStyle: {
          backgroundColor: theme.surface,
          borderTopColor: theme.border,
          borderTopWidth: StyleSheet.hairlineWidth,
          height: 58,
          paddingBottom: 6,
          paddingTop: 6,
        },
        tabBarActiveTintColor: theme.primary,
        tabBarInactiveTintColor: theme.textMuted,
        tabBarLabelStyle: { fontSize: 10.5, fontWeight: '500', marginTop: 1 },
        tabBarIcon: ({ color, focused }) => {
          let iconName: keyof typeof Ionicons.glyphMap = 'heart-outline';
          if (route.name === 'Home') iconName = focused ? 'sparkles' : 'sparkles-outline';
          else if (route.name === 'Records') iconName = focused ? 'people' : 'people-outline';
          else if (route.name === 'Money') iconName = focused ? 'creditcard' as any : 'wallet-outline';
          else if (route.name === 'Modules') iconName = focused ? 'square-grid' as any : 'grid-outline';
          else if (route.name === 'QR') iconName = focused ? 'qr-code' : 'qr-code-outline';
          else if (route.name === 'CheckIns') iconName = focused ? 'checkmark-circle' : 'checkmark-circle-outline';
          else if (route.name === 'Profile') iconName = focused ? 'person-circle' : 'person-circle-outline';

          // Ensure strictly valid Ionicons names
          if (route.name === 'Home') iconName = focused ? 'today' : 'today-outline';
          if (route.name === 'Money') iconName = focused ? 'wallet' : 'wallet-outline';
          if (route.name === 'Modules') iconName = focused ? 'grid' : 'grid-outline';

          return <Ionicons name={iconName} size={22} color={color} />;
        },
      })}
    >
      <Tab.Screen name="Home" component={DashboardScreen} options={{ title: 'Summary' }} />

      {isCoach ? (
        <Tab.Screen name="CheckIns" component={AttendanceFeedScreen} options={{ title: 'Check-Ins' }} />
      ) : (
        <Tab.Screen
          name="Records"
          component={RecordsScreen}
          options={{ title: isOwner ? 'Members' : 'Activity' }}
        />
      )}

      {isOwner ? (
        <>
          <Tab.Screen name="Money" component={MoneyHubScreen} options={{ title: 'Money' }} />
          <Tab.Screen name="Modules" component={ModulesHubScreen} options={{ title: 'Browse' }} />
        </>
      ) : (
        <>
          <Tab.Screen name="QR" component={QrScannerScreen} options={{ title: 'Check-In' }} />
          <Tab.Screen name="Modules" component={ModulesHubScreen} options={{ title: 'Browse' }} />
          <Tab.Screen name="Profile" component={ProfileScreen} options={{ title: 'Profile' }} />
        </>
      )}
    </Tab.Navigator>
  );
}

function SubscriptionLockedScreen() {
  const { user, branding, theme, subscriptionAccess, refreshSession, signOut } = useAuth();
  const isOwner = user?.role === 'owner';

  return (
    <SafeAreaView style={[styles.lockSafe, { backgroundColor: theme.bg }]}>
      <View style={styles.lockCard}>
        <Ionicons name="alert-circle-outline" size={52} color={theme.danger} style={{ marginBottom: 14 }} />
        <Text style={[styles.lockTitle, { color: theme.text }]}>
          {subscriptionAccess?.is_suspended ? 'Workspace Suspended' : 'Subscription Expired'}
        </Text>
        <Text style={{ color: theme.textSecondary, textAlign: 'center', marginTop: 8, marginBottom: 26, fontSize: 14.5, lineHeight: 21 }}>
          {subscriptionAccess?.message ||
            `${branding.name} workspace is currently paused. Please renew the subscription to continue.`}
        </Text>
        {isOwner && !subscriptionAccess?.is_suspended ? (
          <TouchableOpacity
            style={[styles.unlockBtn, { backgroundColor: theme.primary, marginBottom: 10 }]}
            onPress={() => Linking.openURL('https://bengrid.grekam.in/subscriptions')}
          >
            <Text style={{ color: theme.primaryInk, fontWeight: '700', fontSize: 15 }}>
              Renew Subscription on Web
            </Text>
          </TouchableOpacity>
        ) : null}
        <TouchableOpacity
          style={[styles.unlockBtn, { backgroundColor: theme.surface }]}
          onPress={refreshSession}
        >
          <Text style={{ color: theme.text, fontWeight: '600', fontSize: 15 }}>Refresh Status</Text>
        </TouchableOpacity>
        <TouchableOpacity style={{ marginTop: 20 }} onPress={signOut}>
          <Text style={{ color: theme.textSecondary, fontSize: 14.5 }}>Sign Out</Text>
        </TouchableOpacity>
      </View>
    </SafeAreaView>
  );
}

export default function AppNavigator() {
  const { user, loading, theme, biometricLocked, subscriptionAccess } = useAuth();

  if (loading) {
    return (
      <View style={{ flex: 1, backgroundColor: theme.bg, justifyContent: 'center', alignItems: 'center' }}>
        <ActivityIndicator size="large" color={theme.textSecondary} />
      </View>
    );
  }

  if (!user) {
    return <LoginScreen />;
  }

  if (subscriptionAccess?.is_locked) {
    return <SubscriptionLockedScreen />;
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
      card: theme.bg,
      text: theme.text,
      border: theme.border,
    },
  };

  return (
    <NavigationContainer theme={navTheme}>
      <Stack.Navigator
        screenOptions={{
          headerStyle: { backgroundColor: theme.bg },
          headerShadowVisible: false,
          headerTintColor: theme.primary,
          headerTitleStyle: { color: theme.text, fontWeight: '600', fontSize: 17 },
          headerBackButtonDisplayMode: 'minimal',
          contentStyle: { backgroundColor: theme.bg },
        }}
      >
        <Stack.Screen name="MainTabs" component={MainTabs} options={{ headerShown: false }} />
        <Stack.Screen name="Notifications" component={NotificationsScreen} options={{ title: 'Notifications' }} />
        <Stack.Screen name="ProfileScreen" component={ProfileScreen} options={{ title: 'Account' }} />
        <Stack.Screen name="QrScanner" component={QrScannerScreen} options={{ title: 'QR Check-In' }} />
        <Stack.Screen name="MemberDetail" component={MemberDetailScreen} options={{ title: 'Member' }} />
        <Stack.Screen name="Plans" component={PlansScreen} options={{ title: 'Plans' }} />
        <Stack.Screen name="Coaches" component={CoachesScreen} options={{ title: 'Coaches' }} />
        <Stack.Screen name="Outlets" component={OutletsScreen} options={{ title: 'Outlets' }} />
        <Stack.Screen name="Expenses" component={ExpensesScreen} options={{ title: 'Expenses' }} />
        <Stack.Screen name="AttendanceFeed" component={AttendanceFeedScreen} options={{ title: 'Check-Ins' }} />
        <Stack.Screen name="Reports" component={ReportsScreen} options={{ title: 'Reports' }} />
        <Stack.Screen name="CrmPipeline" component={CrmPipelineScreen} options={{ title: 'Leads' }} />
        <Stack.Screen name="HealthTracker" component={HealthTrackerScreen} options={{ title: 'Body Measurements' }} />
        <Stack.Screen name="WorkoutBuilder" component={WorkoutBuilderScreen} options={{ title: 'Workouts' }} />
        <Stack.Screen name="DietBuilder" component={DietBuilderScreen} options={{ title: 'Nutrition' }} />
        <Stack.Screen name="ClassesEvents" component={ClassesEventsScreen} options={{ title: 'Classes & Events' }} />
        <Stack.Screen name="NoticeBoard" component={NoticeBoardScreen} options={{ title: 'Notices' }} />
        <Stack.Screen name="Products" component={ProductsScreen} options={{ title: 'Store' }} />
        <Stack.Screen name="Lockers" component={LockersScreen} options={{ title: 'Lockers' }} />
      </Stack.Navigator>
    </NavigationContainer>
  );
}

const styles = StyleSheet.create({
  lockSafe: { flex: 1, justifyContent: 'center', alignItems: 'center', padding: 28 },
  lockCard: { width: '100%', alignItems: 'center' },
  lockLogo: { width: 132, height: 42, marginBottom: 8 },
  lockTitle: { fontSize: 22, fontWeight: '700', letterSpacing: -0.4 },
  unlockBtn: { width: '100%', paddingVertical: 14, borderRadius: 12, alignItems: 'center' },
});
