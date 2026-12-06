export interface BrandTheme {
  bg: string;
  surface: string;
  surfaceElevated: string;
  border: string;
  primary: string;
  primaryInk: string;
  text: string;
  textSecondary: string;
  textMuted: string;
  success: string;
  warning: string;
  danger: string;
  info: string;
}

// Minimal Bengrid Web Identity (#141517 charcoal + #1E2024 surface + #F7AC2B amber)
export const DEFAULT_THEME: BrandTheme = {
  bg: '#141517',
  surface: '#1E2024',
  surfaceElevated: '#272A30',
  border: 'rgba(255, 255, 255, 0.08)',
  primary: '#F7AC2B',
  primaryInk: '#141517',
  text: '#F8F9FA',
  textSecondary: '#A1A7B3',
  textMuted: '#6F7685',
  success: '#22C985',
  warning: '#F7AC2B',
  danger: '#EF5A5A',
  info: '#60A5FA',
};
