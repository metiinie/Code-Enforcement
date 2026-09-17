'use client';

import { useEffect } from 'react';

export const PwaRegister = () => {
  useEffect(() => {
    if (typeof window === 'undefined' || !('serviceWorker' in navigator)) {
      return;
    }

    // In development mode, unregister active service workers to prevent intercepting Next.js dev server HMR/chunks
    if (process.env.NODE_ENV === 'development') {
      navigator.serviceWorker.getRegistrations().then((registrations) => {
        for (const reg of registrations) {
          reg.unregister();
        }
      });
      return;
    }

    window.addEventListener('load', () => {
      navigator.serviceWorker.register('/sw.js').then(
        (reg) => {
          console.log('[PWA] Service worker registered with scope:', reg.scope);
        },
        (err) => {
          console.warn('[PWA] Service worker registration failed:', err);
        }
      );
    });
  }, []);

  return null;
};
