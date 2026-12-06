import React, { useEffect } from 'react';
import { ActivityIndicator, Image, SafeAreaView, StyleSheet, Text, TouchableOpacity, View } from 'react-native';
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

  return (
    <Tab.Navigator
      screenOptions={({ route }) => ({
        headerShown: false,
        tabBarStyle: {
          backgroundColor: theme.surface,
          borderTopColor: theme.border,
          height: 62,
          paddingBottom: 8,
          paddingTop: 6,
        },
        tabBarActiveTintColor: theme.primary,
        tabBarInactiveTintColor: theme.textMuted,
        tabBarIcon: ({ color, size }) => {
          let iconName: keyof typeof Ionicons.glyphMap = 'home-outline';
          if (route.name === 'Home') iconName = 'home-outline';
          else if (route.name === 'QR') iconName = 'qr-code-outline';
          else if (route.name === 'Records') iconName = 'people-outline';
          else if (route.name === 'Modules') iconName = 'apps-outline';
          else if (route.name === 'Profile') iconName = 'person-circle-outline';
          return <Ionicons name={iconName} size={size} color={color} />;
        },
      })}
    >
      <Tab.Screen name="Home" component={DashboardScreen} />
      <Tab.Screen name="QR" component={QrScannerScreen} options={{ title: 'Check-In' }} />
      <Tab.Screen
        name="Records"
        component={RecordsScreen}
        options={{ title: user?.role === 'member' ? 'My Gym' : 'Members' }}
      />
      <Tab.Screen name="Modules" component={ModulesHubScreen} />
      <Tab.Screen name="Profile" component={ProfileScreen} />
    </Tab.Navigator>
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
});
