import React from 'react';
import { useFieldAuth } from '../context/FieldAuthContext';
import { useDialog } from '@/context/DialogContext';
import { useLanguage } from '@/context/LanguageContext';
import { Wifi, WifiOff, RefreshCw, LogOut, UserCheck } from 'lucide-react';

interface HeaderProps {
  onOpenSyncModal: () => void;
  onOpenLoginModal: () => void;
}

export const Header: React.FC<HeaderProps> = ({ onOpenSyncModal, onOpenLoginModal }) => {
  const { session, isOnline, isSyncing, pendingCount, triggerSync, logout } = useFieldAuth();
  const { alert } = useDialog();
  const { t } = useLanguage();

  const handleSyncClick = async () => {
    if (!session) {
      onOpenLoginModal();
      return;
    }
    if (!isOnline) {
      await alert({
        type: 'warning',
        title: t('ከመስመር ውጭ ነዎት', 'Offline', 'Itti Hin Qabanne'),
        message: t(
          'መሣሪያዎ ከመስመር ውጭ ነው። እባክዎ ኢንተርኔት ሲያገኙ እንደገና ይሞክሩ።',
          'Your device is offline. Please reconnect to the internet and try again.',
          'Meeshaan keessan intarneetii irraa adda citeera. Maaloo intarneetii yeroo argattan yaalaa.'
        ),
      });
      return;
    }
    try {
      await triggerSync();
    } catch (e: unknown) {
      const msg = e instanceof Error ? e.message : String(e);
      await alert({
        type: 'error',
        title: t('የማመሳሰል ችግር', 'Sync Error', 'Dogoggora Qindeessuu'),
        message: msg,
      });
    }
  };

  return (
    <header className="sticky top-0 z-30 bg-slate-900/95 backdrop-blur border-b border-emerald-800/40 shadow-lg px-4 py-3">
      <div className="max-w-5xl mx-auto flex items-center justify-between gap-2">
        {/* Brand & Emblem */}
        <div className="flex items-center gap-3">
          <div className="w-10 h-10 rounded-xl bg-white p-0.5 flex items-center justify-center border border-emerald-500/30 shadow-md">
            <img src="/logo.svg" alt="Denb Emblem" className="w-full h-full object-contain" />
          </div>
          <div>
            <div className="flex items-center gap-1.5">
              <span className="text-base font-bold text-white tracking-tight">
                {t('ደንብ ማስከበር', 'Code Enforcement', 'Seera Kabachiisuu')}
              </span>
              <span className="text-[10px] uppercase font-semibold px-1.5 py-0.5 rounded bg-emerald-500/20 text-emerald-300 border border-emerald-500/30">
                {t('የመስክ PWA', 'Field PWA', 'PWA Dirree')}
              </span>
            </div>
            <p className="text-[11px] text-slate-400 font-medium">
              {t('አዲስ አበባ ደንብ ማስከበር ባለስልጣን', 'Addis Ababa Code Enforcement Authority', 'Abbaa Taayitaa Seera Kabachiisuu Finfinnee')}
            </p>
          </div>
        </div>

        {/* Status Pills & Actions */}
        <div className="flex items-center gap-2">
          {/* Online/Offline Status Indicator */}
          <div
            className={`flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-medium border ${
              isOnline
                ? 'bg-emerald-950/60 text-emerald-300 border-emerald-700/50'
                : 'bg-amber-950/70 text-amber-300 border-amber-700/60 animate-pulse'
            }`}
          >
            {isOnline ? (
              <>
                <Wifi className="w-3.5 h-3.5 text-emerald-400" />
                <span className="hidden sm:inline">{t('ኦንላይን', 'Online', 'Toora Irra')}</span>
              </>
            ) : (
              <>
                <WifiOff className="w-3.5 h-3.5 text-amber-400" />
                <span>{t('ከመስመር ውጭ', 'Offline', 'Tooraan Ala')}</span>
              </>
            )}
          </div>

          {/* Sync Trigger / Counter */}
          <button
            type="button"
            onClick={handleSyncClick}
            disabled={isSyncing}
            className={`flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-semibold border transition-all ${
              pendingCount > 0
                ? 'bg-amber-500/20 text-amber-200 border-amber-500/40 hover:bg-amber-500/30'
                : 'bg-slate-800 text-slate-300 border-slate-700 hover:bg-slate-750'
            }`}
            title={t('ይዘቱን ያመሳስሉ', 'Sync data', 'Faayiloota qindeessi')}
          >
            <RefreshCw className={`w-3.5 h-3.5 ${isSyncing ? 'animate-spin text-amber-400' : ''}`} />
            {pendingCount > 0 ? (
              <span>{pendingCount} {t('ያልተመሳሰለ', 'pending sync', 'hin qindoomne')}</span>
            ) : (
              <span className="hidden sm:inline">{t('የተመሳሰለ', 'Synced', 'Qindoomeera')}</span>
            )}
          </button>

          {/* Officer Profile Badge or Login Button */}
          {session ? (
            <div className="flex items-center gap-2 pl-1">
              <button
                type="button"
                onClick={onOpenSyncModal}
                className="flex items-center gap-2 px-2.5 py-1 rounded-lg bg-slate-800 hover:bg-slate-700 border border-slate-700 text-left transition"
              >
                <div className="w-6 h-6 rounded-full bg-emerald-700 text-white flex items-center justify-center text-xs font-bold">
                  {session.name.charAt(0)}
                </div>
                <div className="hidden md:block">
                  <p className="text-xs font-semibold text-slate-200 truncate max-w-[120px]">{session.name}</p>
                  <p className="text-[10px] text-emerald-400 font-medium">
                    {session.woreda_name ? `${session.woreda_name}` : t('ኦፊሰር', 'Officer', 'Oofisara')}
                  </p>
                </div>
              </button>

              <button
                type="button"
                onClick={logout}
                className="p-1.5 text-slate-400 hover:text-red-400 hover:bg-red-950/40 rounded-lg transition"
                title={t('ውጣ', 'Logout', 'Ba\'i')}
              >
                <LogOut className="w-4 h-4" />
              </button>
            </div>
          ) : (
            <button
              type="button"
              onClick={onOpenLoginModal}
              className="flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-emerald-600 hover:bg-emerald-500 text-white text-xs font-semibold shadow transition"
            >
              <UserCheck className="w-3.5 h-3.5" />
              <span>{t('ግባ', 'Login', 'Seeni')}</span>
            </button>
          )}
        </div>
      </div>
    </header>
  );
};
