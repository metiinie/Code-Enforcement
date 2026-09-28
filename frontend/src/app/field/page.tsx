'use client';

import dynamic from 'next/dynamic';
import { useLanguage } from '@/context/LanguageContext';

function FieldLoadingFallback() {
  const { t } = useLanguage();
  return (
    <div className="min-h-screen bg-slate-950 text-slate-200 flex items-center justify-center">
      <div className="text-center space-y-3">
        <div className="w-8 h-8 border-2 border-emerald-500 border-t-transparent rounded-full animate-spin mx-auto" />
        <p className="text-sm font-ethiopic">
          {t('የመስክ ስራ አመራር ሲስተም በመጫን ላይ...', 'Loading Field Operations PWA...', 'Sirna Hojii Dirree fe\'aa jira...')}
        </p>
      </div>
    </div>
  );
}

const FieldApp = dynamic(() => import('@/field/FieldApp'), {
  ssr: false,
  loading: () => <FieldLoadingFallback />,
});

export default function FieldPage() {
  return <FieldApp />;
}
