'use client';

import dynamic from 'next/dynamic';

const FieldApp = dynamic(() => import('@/field/FieldApp'), {
  ssr: false,
  loading: () => (
    <div className="min-h-screen bg-slate-950 text-slate-200 flex items-center justify-center">
      <div className="text-center space-y-3">
        <div className="w-8 h-8 border-2 border-emerald-500 border-t-transparent rounded-full animate-spin mx-auto" />
        <p className="text-sm font-ethiopic">የመስክ ስራ አመራር ሲስተም በመጫን ላይ... / Loading Field Operations PWA...</p>
      </div>
    </div>
  ),
});

export default function FieldPage() {
  return <FieldApp />;
}
