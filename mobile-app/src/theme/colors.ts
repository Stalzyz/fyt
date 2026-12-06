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

export const DEFAULT_THEME: BrandTheme = {
  bg: '#141517',
  surface: '#202226',
  surfaceElevated: '#282A30',
  border: '#32353E',
  primary: '#F7AC2B',
  primaryInk: '#141517',
  text: '#FFFFFF',
  textSecondary: '#D1D5DB',
  textMuted: '#9CA3AF',
  success: '#22C985',
  warning: '#F5B942',
  danger: '#F06464',
  info: '#559BFF',
};
