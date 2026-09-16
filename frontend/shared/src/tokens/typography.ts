/**
 * Addis Ababa Law Enforcement Authority (ICAMS / Denb)
 * Bilingual Typography Tokens (Amharic / Ethiopic & English / Latin)
 */

export const typography = {
  fontFamilies: {
    // Primary Ethiopic Font Stack (Amharic / ፊደል)
    ethiopic: ['"Noto Sans Ethiopic"', 'Nyala', '"Abyssinica SIL"', 'sans-serif'],

    // Primary Latin Font Stack
    latin: ['Inter', '-apple-system', 'BlinkMacSystemFont', '"Segoe UI"', 'Roboto', 'sans-serif'],

    // Unified Bilingual UI Font Stack
    sans: [
      'Inter',
      '"Noto Sans Ethiopic"',
      'Nyala',
      '-apple-system',
      'BlinkMacSystemFont',
      '"Segoe UI"',
      'sans-serif',
    ],

    // Monospace (Ticket numbers, IDs, verification codes)
    mono: ['"JetBrains Mono"', '"Fira Code"', 'Consolas', 'monospace'],
  },

  fontSize: {
    xs: ['0.75rem', { lineHeight: '1rem' }],
    sm: ['0.875rem', { lineHeight: '1.25rem' }],
    base: ['1rem', { lineHeight: '1.5rem' }],
    lg: ['1.125rem', { lineHeight: '1.75rem' }],
    xl: ['1.25rem', { lineHeight: '1.75rem' }],
    '2xl': ['1.5rem', { lineHeight: '2rem' }],
    '3xl': ['1.875rem', { lineHeight: '2.25rem' }],
    '4xl': ['2.25rem', { lineHeight: '2.5rem' }],
  },

  fontWeight: {
    normal: '400',
    medium: '500',
    semibold: '600',
    bold: '700',
    extrabold: '800',
  },
} as const;

export type TypographyTokens = typeof typography;
