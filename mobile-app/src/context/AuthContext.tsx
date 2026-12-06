import React, { createContext, useContext, useEffect, useState } from 'react';
import { apiRequest, clearStoredToken, getStoredToken, saveStoredToken } from '../api/client';
import { BrandTheme, DEFAULT_THEME } from '../theme/colors';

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

interface AuthContextValue {
  user: MobileUser | null;
  branding: OrgBranding;
  theme: BrandTheme;
  loading: boolean;
  signIn: (email: string, password: string) => Promise<void>;
  signOut: () => Promise<void>;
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
  loading: true,
  signIn: async () => {},
  signOut: async () => {},
});

export const AuthProvider: React.FC<{ children: React.ReactNode }> = ({ children }) => {
  const [user, setUser] = useState<MobileUser | null>(null);
  const [branding, setBranding] = useState<OrgBranding>(DEFAULT_BRANDING);
  const [loading, setLoading] = useState(true);

  const theme: BrandTheme = {
    ...DEFAULT_THEME,
    bg: branding.bg || DEFAULT_THEME.bg,
    surface: branding.surface || DEFAULT_THEME.surface,
    primary: branding.primary || DEFAULT_THEME.primary,
  };

  useEffect(() => {
    (async () => {
      try {
        const token = await getStoredToken();
        if (token) {
          const res = await apiRequest<{ user: MobileUser; branding: OrgBranding }>('/me', { token });
          setUser(res.user);
          if (res.branding) setBranding(res.branding);
        }
      } catch {
        await clearStoredToken();
      } finally {
        setLoading(false);
      }
    })();
  }, []);

  const signIn = async (email: string, password: string) => {
    const res = await apiRequest<{ token: string; user: MobileUser; branding: OrgBranding }>('/login', {
      method: 'POST',
      token: null,
      body: { email: email.trim(), password, device_name: 'bengrid-mobile-app' },
    });
    await saveStoredToken(res.token);
    setUser(res.user);
    if (res.branding) setBranding(res.branding);
  };

  const signOut = async () => {
    try {
      await apiRequest('/logout', { method: 'POST' });
    } catch {
      // ignore network error on logout
    } finally {
      await clearStoredToken();
      setUser(null);
      setBranding(DEFAULT_BRANDING);
    }
  };

  return (
    <AuthContext.Provider value={{ user, branding, theme, loading, signIn, signOut }}>
      {children}
    </AuthContext.Provider>
  );
};

export function useAuth() {
  return useContext(AuthContext);
}
