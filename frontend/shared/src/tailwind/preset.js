/** @type {import('tailwindcss').Config} */
const preset = {
  theme: {
    extend: {
      colors: {
        primary: {
          50: '#f0f4f9',
          100: '#dde6f2',
          200: '#bfd2e6',
          300: '#94b5d5',
          400: '#6493c0',
          500: '#4375aa',
          600: '#325d8e',
          700: '#284b73',
          800: '#1e3a5f',
          900: '#1d324f',
          950: '#121f32',
        },
        accent: {
          50: '#fef9ee',
          100: '#fcf0d3',
          200: '#f9dea6',
          300: '#f5c671',
          400: '#f0a93c',
          500: '#e8b84b',
          600: '#cb7a18',
          700: '#a85a16',
          800: '#874619',
          900: '#6f3a18',
          950: '#3f1d0a',
        },
      },
      fontFamily: {
        ethiopic: ['"Noto Sans Ethiopic"', 'Nyala', '"Abyssinica SIL"', 'sans-serif'],
        latin: ['Inter', '-apple-system', 'BlinkMacSystemFont', '"Segoe UI"', 'Roboto', 'sans-serif'],
        sans: [
          'Inter',
          '"Noto Sans Ethiopic"',
          'Nyala',
          '-apple-system',
          'BlinkMacSystemFont',
          '"Segoe UI"',
          'sans-serif',
        ],
        mono: ['"JetBrains Mono"', '"Fira Code"', 'Consolas', 'monospace'],
      },
    },
  },
};

export default preset;
