import type { Metadata } from 'next';
import './globals.css';
import { EmergencyBanner } from '@/components/EmergencyBanner';
import { Navbar } from '@/components/Navbar';
import { Footer } from '@/components/Footer';
import { AuthProvider } from '@/context/AuthContext';

export const metadata: Metadata = {
  title: 'የአዲስ አበባ ደንብ ማስከበር ባለስልጣን | Addis Ababa Law Enforcement Authority',
  description:
    'Official citizen reporting and law enforcement management portal for the Addis Ababa City Administration. File complaints, submit anonymous tips, and track case progress.',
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
    <html lang="am" className="scroll-smooth">
      <head>
        <link rel="preconnect" href="https://fonts.googleapis.com" />
        <link rel="preconnect" href="https://fonts.gstatic.com" crossOrigin="anonymous" />
        <link
          href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&family=Noto+Sans+Ethiopic:wght@300;400;500;600;700;800&display=swap"
          rel="stylesheet"
        />
      </head>
      <body className="antialiased flex flex-col min-h-screen bg-neutral-50 text-neutral-900">
        <AuthProvider>
          <EmergencyBanner />
          <Navbar />
          <main className="flex-1">{children}</main>
          <Footer />
        </AuthProvider>
      </body>
    </html>
  );
}
