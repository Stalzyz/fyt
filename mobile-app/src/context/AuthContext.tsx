import React, { createContext, useContext, useEffect, useState } from 'react';
import { apiRequest, clearStoredToken, getStoredToken, saveStoredToken } from '../api/client';
import { BrandTheme, DEFAULT_THEME } from '../theme/colors';
import {
  clearOfflineCache,
  getBiometricEnabled,
  isBiometricSupported,
  loadCachedSession,
  promptBiometricUnlock,
  registerPushTokenIfAvailable,
  saveCachedSession,
  setBiometricEnabled,
} from '../utils/nativeFeatures';

export type AppRole = 'member' | 'coach' | 'owner' | 'super_admin';

export interface MobileUser {
  id: number;
  name: string;
  email: string;
  phone?: string | null;
  type: string;
  role: AppRole;
  organization_id: number;
}

export interface OrgBranding {
  name: string;
  primary: string;
  bg: string;
  surface: string;
  logo_url: string;
  currency_symbol: string;
}

export interface SubscriptionAccess {
  state: 'active' | 'grace' | 'locked' | 'suspended';
  can_write: boolean;
  is_locked: boolean;
  is_grace: boolean;
  is_suspended: boolean;
  days_overdue: number;
  grace_days_left: number;
  expires_at?: string | null;
  message?: string | null;
}

interface AuthContextValue {
  user: MobileUser | null;
  branding: OrgBranding;
  theme: BrandTheme;
  subscriptionAccess: SubscriptionAccess | null;
  loading: boolean;
  offlineMode: boolean;
  biometricAvailable: boolean;
  biometricEnabled: boolean;
  biometricLocked: boolean;
  signIn: (email: string, password: string) => Promise<void>;
  signOut: () => Promise<void>;
  refreshSession: () => Promise<void>;
  unlockWithBiometrics: () => Promise<boolean>;
  toggleBiometricLock: (next: boolean) => Promise<boolean>;
  updateUserLocal: (nextUser: MobileUser) => void;
}

const DEFAULT_BRANDING: OrgBranding = {
  name: 'Bengrid',
  primary: DEFAULT_THEME.primary,
  bg: DEFAULT_THEME.bg,
  surface: DEFAULT_THEME.surface,
  logo_url: 'https://bengrid.grekam.in/assets/images/brand/bengrid-logo.png',
  currency_symbol: '₹',
};

const AuthContext = createContext<AuthContextValue>({
  user: null,
  branding: DEFAULT_BRANDING,
  theme: DEFAULT_THEME,
  subscriptionAccess: null,
  loading: true,
  offlineMode: false,
  biometricAvailable: false,
  biometricEnabled: false,
  biometricLocked: false,
  signIn: async () => {},
  signOut: async () => {},
  refreshSession: async () => {},
  unlockWithBiometrics: async () => false,
  toggleBiometricLock: async () => false,
  updateUserLocal: () => {},
});

export const AuthProvider: React.FC<{ children: React.ReactNode }> = ({ children }) => {
  const [user, setUser] = useState<MobileUser | null>(null);
  const [branding, setBranding] = useState<OrgBranding>(DEFAULT_BRANDING);
  const [subscriptionAccess, setSubscriptionAccess] = useState<SubscriptionAccess | null>(null);
  const [loading, setLoading] = useState(true);
  const [offlineMode, setOfflineMode] = useState(false);
  const [biometricAvailable, setBiometricAvailable] = useState(false);
  const [biometricEnabled, setBiometricEnabledState] = useState(false);
  const [biometricLocked, setBiometricLocked] = useState(false);

  const theme: BrandTheme = {
    ...DEFAULT_THEME,
    bg: branding.bg || DEFAULT_THEME.bg,
    surface: branding.surface || DEFAULT_THEME.surface,
    primary: branding.primary || DEFAULT_THEME.primary,
  };

  useEffect(() => {
    (async () => {
      try {
        const [supported, enabled, token] = await Promise.all([
          isBiometricSupported(),
          getBiometricEnabled(),
          getStoredToken(),
        ]);
        setBiometricAvailable(supported);
        setBiometricEnabledState(supported && enabled);

        if (token) {
          try {
            const res = await apiRequest<{ user: MobileUser; branding: OrgBranding; subscription_access?: SubscriptionAccess }>('/me', { token });
            setUser(res.user);
            if (res.branding) setBranding(res.branding);
            if (res.subscription_access) setSubscriptionAccess(res.subscription_access);
            setOfflineMode(false);
            await saveCachedSession(res.user, res.branding || DEFAULT_BRANDING);
            if (supported && enabled) {
              setBiometricLocked(true);
            }
            registerPushTokenIfAvailable().catch(() => {});
          } catch (err: any) {
            const msg = String(err?.message || '').toLowerCase();
            if (msg.includes('unauthenticated') || msg.includes('401')) {
              await clearStoredToken();
              await clearOfflineCache();
            } else {
              // Offline fallback: restore cached pass so member can still view Digital Pass
              const cached = await loadCachedSession();
              if (cached?.user) {
                setUser(cached.user);
                if (cached.branding) setBranding(cached.branding);
                setOfflineMode(true);
                if (supported && enabled) {
                  setBiometricLocked(true);
                }
              }
            }
          }
        }
      } finally {
        setLoading(false);
      }
    })();
  }, []);

  const signIn = async (email: string, password: string) => {
    const res = await apiRequest<{ token: string; user: MobileUser; branding: OrgBranding; subscription_access?: SubscriptionAccess }>('/login', {
      method: 'POST',
      token: null,
      body: { email: email.trim(), password, device_name: 'bengrid-mobile-app' },
    });
    await saveStoredToken(res.token);
    setUser(res.user);
    if (res.branding) setBranding(res.branding);
    setSubscriptionAccess(res.subscription_access || null);
    setOfflineMode(false);
    setBiometricLocked(false);
    await saveCachedSession(res.user, res.branding || DEFAULT_BRANDING);
    registerPushTokenIfAvailable().catch(() => {});
  };

  const refreshSession = async () => {
    try {
      const res = await apiRequest<{ user: MobileUser; branding: OrgBranding; subscription_access?: SubscriptionAccess }>('/me');
      setUser(res.user);
      if (res.branding) setBranding(res.branding);
      if (res.subscription_access) setSubscriptionAccess(res.subscription_access);
    } catch {
      // ignore
    }
  };

  const signOut = async () => {
    try {
      await apiRequest('/device-token', { method: 'POST', body: { expo_push_token: null } });
      await apiRequest('/logout', { method: 'POST' });
    } catch {
      // ignore network error on logout
    } finally {
      await clearStoredToken();
      await clearOfflineCache();
      setUser(null);
      setBranding(DEFAULT_BRANDING);
      setSubscriptionAccess(null);
      setOfflineMode(false);
      setBiometricEnabledState(false);
      setBiometricLocked(false);
    }
  };

  const unlockWithBiometrics = async () => {
    const ok = await promptBiometricUnlock();
    if (ok) setBiometricLocked(false);
    return ok;
  };

  const toggleBiometricLock = async (next: boolean) => {
    if (next) {
      const ok = await promptBiometricUnlock();
      if (!ok) return false;
    }
    await setBiometricEnabled(next);
    setBiometricEnabledState(next);
    return true;
  };

  const updateUserLocal = (nextUser: MobileUser) => {
    setUser(nextUser);
    saveCachedSession(nextUser, branding).catch(() => {});
  };

  return (
    <AuthContext.Provider
      value={{
        user,
        branding,
        theme,
        subscriptionAccess,
        loading,
        offlineMode,
        biometricAvailable,
        biometricEnabled,
        biometricLocked,
        signIn,
        signOut,
        refreshSession,
        unlockWithBiometrics,
        toggleBiometricLock,
        updateUserLocal,
      }}
    >
      {children}
    </AuthContext.Provider>
  );
};

export function useAuth() {
  return useContext(AuthContext);
}
