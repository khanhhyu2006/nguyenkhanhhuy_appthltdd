// Màu sắc và quy tắc giao diện dùng chung cho ứng dụng người thuê Nhà Trọ.
export const colors = {
  bg: '#F4F7FB',
  surface: '#FFFFFF',
  surfaceMuted: '#F8FAFC',
  border: '#E2E8F0',
  borderStrong: '#CBD5E1',

  ink: '#0F172A',
  inkSecondary: '#334155',
  inkMuted: '#5B6B82',

  primary: '#1E40AF',
  primaryPressed: '#1E3A8A',
  primarySoft: '#EFF6FF',
  primaryBorder: '#BFDBFE',

  emerald: '#059669',
  emeraldDark: '#065F46',
  emeraldSoft: '#ECFDF5',
  emeraldBorder: '#A7F3D0',

  amber: '#D97706',
  amberDark: '#92400E',
  amberSoft: '#FFFBEB',
  amberBorder: '#FDE68A',

  teal: '#0284C7',
  tealDark: '#075985',
  tealSoft: '#F0F9FF',
  tealBorder: '#BAE6FD',

  blue: '#2563EB',
  blueDark: '#1E3A8A',
  blueSoft: '#EFF6FF',
  blueBorder: '#BFDBFE',

  indigo: '#4F46E5',
  indigoSoft: '#EEF2FF',
  indigoBorder: '#C7D2FE',

  violet: '#6D28D9',
  violetDark: '#4C1D95',
  violetSoft: '#F5F3FF',
  violetBorder: '#DDD6FE',

  rose: '#BE123C',
  roseDark: '#881337',
  roseSoft: '#FFF1F2',
  roseBorder: '#FECDD3',

  success: '#15803D',
  successSoft: '#DCFCE7',

  danger: '#DC2626',
  dangerSoft: '#FEF2F2',
  dangerBorder: '#FECACA',

  white: '#FFFFFF',
  scrim: 'rgba(15, 23, 42, 0.92)',
};

export const pageThemes = {
  '/': {
    bg: '#F2F6FF',
    accent: '#1E40AF',
    accentDark: '#1E3A8A',
    soft: '#EFF6FF',
    border: '#BFDBFE',
    badgeLabel: 'Tổng quan phòng',
  },
  '/tai-chinh': {
    bg: '#F0FBF6',
    accent: '#047857',
    accentDark: '#065F46',
    soft: '#ECFDF5',
    border: '#A7F3D0',
    badgeLabel: 'Thu chi & Hóa đơn',
  },
  '/cong-dong': {
    bg: '#FFF9F2',
    accent: '#C2410C',
    accentDark: '#9A3412',
    soft: '#FFF7ED',
    border: '#FED7AA',
    badgeLabel: 'Góc thanh lý đồ & Dãy trọ',
  },
  '/thong-bao': {
    bg: '#FFF5F6',
    accent: '#BE123C',
    accentDark: '#881337',
    soft: '#FFF1F2',
    border: '#FECDD3',
    badgeLabel: 'Cảnh báo & Hỗ trợ',
  },
  '/ca-nhan': {
    bg: '#F6F3FF',
    accent: '#6D28D9',
    accentDark: '#5B21B6',
    soft: '#F5F3FF',
    border: '#DDD6FE',
    badgeLabel: 'Hợp đồng & Sổ tay',
  },
  '/tam-tru': {
    bg: '#F1F7FF',
    accent: '#1D4ED8',
    accentDark: '#1E3A8A',
    soft: '#EFF6FF',
    border: '#BFDBFE',
    badgeLabel: 'Hồ sơ cư trú',
  },
  '/yeu-cau-hop-dong': {
    bg: '#FFFBF1',
    accent: '#A16207',
    accentDark: '#854D0E',
    soft: '#FEFCE8',
    border: '#FDE68A',
    badgeLabel: 'Gia hạn & trả phòng',
  },
};

export const radius = {
  sm: 10,
  md: 14,
  lg: 18,
  xl: 22,
  pill: 999,
};

export const spacing = {
  xs: 4,
  sm: 8,
  md: 12,
  lg: 16,
  xl: 20,
  xxl: 24,
};

export const shadow = {
  card: {
    shadowColor: '#0F172A',
    shadowOffset: { width: 0, height: 3 },
    shadowOpacity: 0.06,
    shadowRadius: 12,
    elevation: 2,
  },
  floating: {
    shadowColor: '#1E3A8A',
    shadowOffset: { width: 0, height: 8 },
    shadowOpacity: 0.14,
    shadowRadius: 18,
    elevation: 5,
  },
};
