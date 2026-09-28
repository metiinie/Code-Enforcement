'use client';

import { useState } from 'react';
import { FieldAuthProvider, useFieldAuth } from './context/FieldAuthContext';
import { Header } from './components/Header';
import { Dashboard } from './components/Dashboard';
import { EngagementForm } from './components/EngagementForm';
import { VolunteerTipForm } from './components/VolunteerTipForm';
import { CaseManagement } from './components/CaseManagement';
import { SyncQueueModal } from './components/SyncQueueModal';
import { LoginModal } from './components/LoginModal';
import { LayoutDashboard, Megaphone, AlertTriangle, ShieldAlert, RefreshCw } from 'lucide-react';
import { useLanguage } from '@/context/LanguageContext';

function FieldAppContent() {
  const { t } = useLanguage();
  const { pendingCount } = useFieldAuth();
  const [currentView, setCurrentView] = useState<'dashboard' | 'engagement' | 'tip' | 'cases'>('dashboard');
  const [isSyncModalOpen, setIsSyncModalOpen] = useState(false);
  const [isLoginModalOpen, setIsLoginModalOpen] = useState(false);

  return (
    <div className="min-h-screen bg-slate-950 text-slate-100 flex flex-col font-sans">
      <Header
        onOpenSyncModal={() => setIsSyncModalOpen(true)}
        onOpenLoginModal={() => setIsLoginModalOpen(true)}
      />

      <main className="flex-1 max-w-5xl w-full mx-auto p-4 sm:p-6 mb-16 sm:mb-0">
        {currentView === 'engagement' && (
          <EngagementForm
            onBack={() => setCurrentView('dashboard')}
            onSuccess={() => setCurrentView('dashboard')}
          />
        )}

        {currentView === 'tip' && (
          <VolunteerTipForm
            onBack={() => setCurrentView('dashboard')}
            onSuccess={() => setCurrentView('dashboard')}
          />
        )}

        {currentView === 'cases' && (
          <div className="space-y-4">
            <button
              onClick={() => setCurrentView('dashboard')}
              className="text-xs text-slate-400 hover:text-white flex items-center gap-1 mb-2 cursor-pointer"
            >
              {t('← ወደ ዋና ገጽ', '← Back to Dashboard', '← Gara Fuula Duraatti', '← ናብ ቀንዲ ገጽ')}
            </button>
            <CaseManagement />
          </div>
        )}

        {currentView === 'dashboard' && (
          <Dashboard
            onStartEngagement={() => setCurrentView('engagement')}
            onStartTip={() => setCurrentView('tip')}
            onViewCases={() => setCurrentView('cases')}
            onOpenSyncModal={() => setIsSyncModalOpen(true)}
          />
        )}
      </main>

      {/* Mobile Bottom Quick Navigation Bar */}
      <nav className="sm:hidden fixed bottom-0 left-0 right-0 z-40 bg-slate-900/95 backdrop-blur border-t border-slate-800 px-2 py-2 flex items-center justify-around safe-bottom">
        <button
          type="button"
          onClick={() => setCurrentView('dashboard')}
          className={`flex flex-col items-center gap-1 p-1.5 transition ${
            currentView === 'dashboard' ? 'text-emerald-400 font-bold' : 'text-slate-400'
          }`}
        >
          <LayoutDashboard className="w-5 h-5" />
          <span className="text-[10px]">{t('ዋና ገጽ', 'Dashboard', 'Fuula Duraa', 'ቀንዲ ገጽ')}</span>
        </button>

        <button
          type="button"
          onClick={() => setCurrentView('cases')}
          className={`flex flex-col items-center gap-1 p-1.5 transition ${
            currentView === 'cases' ? 'text-blue-400 font-bold' : 'text-slate-400'
          }`}
        >
          <ShieldAlert className="w-5 h-5" />
          <span className="text-[10px]">{t('ጉዳዮች', 'Cases', 'Dhimmoota', 'ጉዳያት')}</span>
        </button>

        <button
          type="button"
          onClick={() => setCurrentView('engagement')}
          className={`flex flex-col items-center gap-1 p-1.5 transition ${
            currentView === 'engagement' ? 'text-emerald-400 font-bold' : 'text-slate-400'
          }`}
        >
          <Megaphone className="w-5 h-5" />
          <span className="text-[10px]">{t('ግንዛቤ', 'Outreach', 'Hubannoo', 'ግንዛበ')}</span>
        </button>

        <button
          type="button"
          onClick={() => setCurrentView('tip')}
          className={`flex flex-col items-center gap-1 p-1.5 transition ${
            currentView === 'tip' ? 'text-amber-400 font-bold' : 'text-slate-400'
          }`}
        >
          <AlertTriangle className="w-5 h-5" />
          <span className="text-[10px]">{t('ጥቆማ', 'Tip', 'Eeruu', 'ሓበሬታ')}</span>
        </button>

        <button
          type="button"
          onClick={() => setIsSyncModalOpen(true)}
          className="flex flex-col items-center gap-1 p-1.5 text-slate-400 relative"
        >
          <div className="relative">
            <RefreshCw className="w-5 h-5" />
            {pendingCount > 0 && (
              <span className="absolute -top-1 -right-2 w-4 h-4 bg-amber-500 text-slate-950 font-bold text-[9px] rounded-full flex items-center justify-center">
                {pendingCount}
              </span>
            )}
          </div>
          <span className="text-[10px]">{t('ማመሳሰያ', 'Sync', 'Walsimsiisa', 'ምምስሳል')}</span>
        </button>
      </nav>

      {/* Modals */}
      {isSyncModalOpen && <SyncQueueModal onClose={() => setIsSyncModalOpen(false)} />}
      {isLoginModalOpen && <LoginModal onClose={() => setIsLoginModalOpen(false)} />}
    </div>
  );
}

export default function FieldApp() {
  return (
    <FieldAuthProvider>
      <FieldAppContent />
    </FieldAuthProvider>
  );
}
