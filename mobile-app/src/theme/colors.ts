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

// Apple iOS Dark Mode (Human Interface Guidelines) + Bengrid Amber Accent
export const DEFAULT_THEME: BrandTheme = {
  bg: '#000000',
  surface: '#1C1C1E',
  surfaceElevated: '#2C2C2E',
  border: 'rgba(255, 255, 255, 0.10)',
  primary: '#F7AC2B',
  primaryInk: '#000000',
  text: '#FFFFFF',
  textSecondary: 'rgba(235, 235, 245, 0.68)',
  textMuted: 'rgba(235, 235, 245, 0.42)',
  success: '#30D158',
  warning: '#FF9F0A',
  danger: '#FF453A',
  info: '#0A84FF',
};
