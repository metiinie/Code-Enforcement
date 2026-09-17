'use client';

import React from 'react';
import { usePathname } from 'next/navigation';
import { EmergencyBanner } from './EmergencyBanner';
import { Navbar } from './Navbar';
import { Footer } from './Footer';

export const PortalShell: React.FC<{ children: React.ReactNode }> = ({ children }) => {
  const pathname = usePathname();
  const isFieldApp = pathname?.startsWith('/field');

  if (isFieldApp) {
    return <main className="flex-1">{children}</main>;
  }

  return (
    <>
      <EmergencyBanner />
      <Navbar />
      <main className="flex-1">{children}</main>
      <Footer />
    </>
  );
};
