import type { Metadata, Viewport } from 'next';
import './globals.css';
import { AuthProvider } from '@/context/AuthContext';
import { LanguageProvider } from '@/context/LanguageContext';
import { PortalShell } from '@/components/PortalShell';
import { PwaRegister } from '@/components/PwaRegister';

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
        <link rel="preconnect" href="https://fonts.googleapis.com" />
        <link rel="preconnect" href="https://fonts.gstatic.com" crossOrigin="anonymous" />
        <link
          href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&family=Noto+Sans+Ethiopic:wght@300;400;500;600;700;800&display=swap"
          rel="stylesheet"
        />
        <link rel="manifest" href="/manifest.json" />
        <link rel="apple-touch-icon" href="/icons/icon-192.png" />
      </head>
      <body className="min-h-full flex flex-col bg-neutral-50 text-neutral-900 font-sans selection:bg-accent-400 selection:text-neutral-950">
        <AuthProvider>
          <LanguageProvider>
            <PwaRegister />
            <PortalShell>{children}</PortalShell>
          </LanguageProvider>
        </AuthProvider>
      </body>
    </html>
  );
}
