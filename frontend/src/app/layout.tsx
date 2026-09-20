import type { Metadata, Viewport } from 'next';
import { Inter, Noto_Sans_Ethiopic } from 'next/font/google';
import './globals.css';
import { AuthProvider } from '@/context/AuthContext';
import { LanguageProvider } from '@/context/LanguageContext';
import { DialogProvider } from '@/context/DialogContext';
import { PortalShell } from '@/components/PortalShell';
import { PwaRegister } from '@/components/PwaRegister';

const inter = Inter({
  subsets: ['latin'],
  display: 'swap',
  variable: '--font-latin',
});

const notoSansEthiopic = Noto_Sans_Ethiopic({
  subsets: ['ethiopic'],
  display: 'swap',
  variable: '--font-ethiopic',
});

export const viewport: Viewport = {
  themeColor: '#1e3a8a',
  width: 'device-width',
  initialScale: 1,
  maximumScale: 1,
};

export const metadata: Metadata = {
  title: 'የአዲስ አበባ ደንብ ማስከበር ባለስልጣን | Addis Ababa Law Enforcement Authority',
  description:
    'Official citizen reporting and law enforcement management portal for the Addis Ababa City Administration. File complaints, submit anonymous tips, and track case progress.',
  manifest: '/manifest.json',
  appleWebApp: {
    capable: true,
    statusBarStyle: 'black-translucent',
    title: 'ICAMS Field',
  },
  icons: {
    icon: '/icons/icon-192.png',
    apple: '/icons/icon-192.png',
  },
  keywords: [
    'Addis Ababa',
    'Law Enforcement',
    'Denb',
    'Code Enforcement',
    'Complaints',
    'Anonymous Tips',
    'Ethiopia',
    'ዴንብ',
  ],
  authors: [{ name: 'Addis Ababa City Administration Law Enforcement Authority' }],
};

export default function RootLayout({
  children,
}: Readonly<{
  children: React.ReactNode;
}>) {
  return (
    <html lang="am" className="h-full antialiased scroll-smooth">
      <head>
        <link rel="manifest" href="/manifest.json" />
        <link rel="apple-touch-icon" href="/icons/icon-192.png" />
      </head>
      <body className={`${inter.variable} ${notoSansEthiopic.variable} min-h-full flex flex-col bg-neutral-50 text-neutral-900 font-sans selection:bg-accent-400 selection:text-neutral-950`}>
        <AuthProvider>
          <LanguageProvider>
            <DialogProvider>
              <PwaRegister />
              <PortalShell>{children}</PortalShell>
            </DialogProvider>
          </LanguageProvider>
        </AuthProvider>
      </body>
    </html>
  );
}
