/**
 * Addis Ababa Law Enforcement Authority (ICAMS / Denb)
 * Municipal Color Palette & Semantic Design Tokens
 */

export const colors = {
  // Addis Ababa Municipal Brand Navy
  primary: {
    50: '#f0f4f9',
    100: '#dde6f2',
    200: '#bfd2e6',
    300: '#94b5d5',
    400: '#6493c0',
    500: '#4375aa',
    600: '#325d8e',
    700: '#284b73',
    800: '#1e3a5f', // Primary Brand Navy
    900: '#1d324f',
    950: '#121f32',
  },

  // Municipal Authority Gold / Amber Accent
  accent: {
    50: '#fef9ee',
    100: '#fcf0d3',
    200: '#f9dea6',
    300: '#f5c671',
    400: '#f0a93c',
    500: '#e8b84b', // Primary Accent Gold
    600: '#cb7a18',
    700: '#a85a16',
    800: '#874619',
    900: '#6f3a18',
    950: '#3f1d0a',
  },

  // Neutral / Slate
  neutral: {
    50: '#f8fafc',
    100: '#f1f5f9',
    200: '#e2e8f0',
    300: '#cbd5e1',
    400: '#94a3b8',
    500: '#64748b',
    600: '#475569',
    700: '#334155',
    800: '#1e293b',
    900: '#0f172a',
    950: '#020617',
  },

  // Case & Report Status Colors
  status: {
    pending: {
      bg: '#fef3c7',
      text: '#92400e',
      border: '#fde68a',
      dot: '#d97706',
    },
    in_progress: {
      bg: '#e0f2fe',
      text: '#075985',
      border: '#bae6fd',
      dot: '#0284c7',
    },
    resolved: {
      bg: '#dcfce7',
      text: '#166534',
      border: '#bbf7d0',
      dot: '#16a34a',
    },
    rejected: {
      bg: '#fee2e2',
      text: '#991b1b',
      border: '#fecaca',
      dot: '#dc2626',
    },
    escalated: {
      bg: '#f3e8ff',
      text: '#6b21a8',
      border: '#e9d5ff',
      dot: '#9333ea',
    },
  },

  // Priority & Urgency Levels
  priority: {
    low: {
      bg: '#f1f5f9',
      text: '#475569',
      badge: '#94a3b8',
    },
    medium: {
      bg: '#eff6ff',
      text: '#1d4ed8',
      badge: '#3b82f6',
    },
    high: {
      bg: '#fff7ed',
      text: '#c2410c',
      badge: '#f97316',
    },
    critical: {
      bg: '#fef2f2',
      text: '#b91c1c',
      badge: '#ef4444',
    },
  },
} as const;

export type ColorTokens = typeof colors;
