import React from 'react';
import { useLiveQuery } from 'dexie-react-hooks';
import { db } from '../db';
import { useFieldAuth } from '../context/FieldAuthContext';
import { useLanguage } from '@/context/LanguageContext';
import { 
  Users, 
  Megaphone, 
  AlertTriangle, 
  CloudUpload, 
  MapPin, 
  Clock, 
  CheckCircle2, 
  ChevronRight,
  ShieldCheck,
  ShieldAlert
} from 'lucide-react';

interface DashboardProps {
  onStartEngagement: () => void;
  onStartTip: () => void;
  onOpenSyncModal: () => void;
  onViewCases?: () => void;
}

export const Dashboard: React.FC<DashboardProps> = ({
  onStartEngagement,
  onStartTip,
  onOpenSyncModal,
  onViewCases,
}) => {
  const { session, pendingCount, isOnline } = useFieldAuth();
  const { locale, t } = useLanguage();

  // Queries from Dexie
  const engagements = useLiveQuery(() => db.engagements.toArray(), [], []);
  const tips = useLiveQuery(() => db.tips.toArray(), [], []);
  const assignedCases = useLiveQuery(() => db.assigned_complaints.toArray(), [], []);
  const activeCasesCount = (assignedCases ?? []).filter((c) => c.status !== 'resolved').length;

  const totalHeadcount = (engagements ?? []).reduce(
    (acc, cur) => acc + (cur.headcount || 0) + (cur.org_headcount_male || 0) + (cur.org_headcount_female || 0),
    0
  );

  const syncedCount = (engagements ?? []).filter((e) => e.sync_status === 'synced').length +
    (tips ?? []).filter((t) => t.sync_status === 'synced').length;

  const recentItems = [
    ...(engagements ?? []).map((e) => ({
      id: e.local_uuid,
      type: 'engagement',
      title: e.violation_type.replace(/_/g, ' '),
      subtitle: `${e.engagement_type.replace(/_/g, ' ')} • ${e.headcount} ${t('ዜጎች', 'citizens', 'lammiilee')}`,
      datetime: e.session_datetime || e.created_at,
      status: e.sync_status,
    })),
    ...(tips ?? []).map((tip) => ({
      id: tip.local_uuid,
      type: 'tip',
      title: `${t('ጥቆማ', 'Tip', 'Eeruu')}: ${tip.violation_type.replace(/_/g, ' ')}`,
      subtitle: tip.violation_location,
      datetime: tip.reported_date || tip.created_at,
      status: tip.sync_status,
    })),
  ].sort((a, b) => new Date(b.datetime).getTime() - new Date(a.datetime).getTime()).slice(0, 5);

  return (
    <div className="space-y-6 pb-20">
      {/* Officer Jurisdiction Banner */}
      <div className="bg-gradient-to-br from-emerald-900 via-slate-900 to-slate-950 border border-emerald-700/40 rounded-2xl p-5 shadow-xl">
        <div className="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
          <div>
            <div className="inline-flex items-center gap-2 px-2.5 py-1 rounded-full bg-emerald-500/20 text-emerald-300 text-xs font-semibold mb-2 border border-emerald-500/30">
              <ShieldCheck className="w-3.5 h-3.5" />
              <span>{session ? (locale === 'en' ? `Officer: ${session.name}` : `ኦፊሰር: ${session.name}`) : t('የመስክ ሰራተኛ', 'Guest Officer', 'Hojjetaa Dirree')}</span>
            </div>
            <h1 className="text-2xl font-bold text-white tracking-tight">
              {t('የመስክ ግንዛቤና ጥቆማ መመዝገቢያ', 'Field Awareness & Tip Registration', 'Galmee Hubannoo fi Eeruu Dirree')}
            </h1>
            <p className="text-sm text-slate-300 mt-1">
              {t(
                'የአዲስ አበባ ደንብ ማስከበር የመስክ አሰራር ስርዓት',
                'Addis Ababa Code Enforcement Field Operational System',
                'Sirna Hojii Dirree Seera Kabachiisuu Finfinnee'
              )}
            </p>
          </div>

          <div className="flex items-center gap-2 text-xs bg-slate-800/80 px-3.5 py-2 rounded-xl border border-slate-700/60 self-start sm:self-auto">
            <MapPin className="w-4 h-4 text-amber-400 shrink-0" />
            <div>
              <p className="text-slate-400 font-medium">
                {t('የተመደበበት ክ/ከተማ እና ወረዳ', 'Assigned Sub-City & Woreda', 'Kutaa Magaalaa fi Aanaa Ramadame')}
              </p>
              <p className="text-white font-bold">
                {session?.sub_city_name || t('አዲስ አበባ', 'Addis Ababa', 'Finfinnee')} {session?.woreda_name ? `• ${session.woreda_name}` : ''}
              </p>
            </div>
          </div>
        </div>

        {/* Offline notice bar if offline */}
        {!isOnline && (
          <div className="mt-4 p-3 bg-amber-950/70 border border-amber-600/40 rounded-xl text-amber-200 text-xs flex items-center gap-2.5">
            <AlertTriangle className="w-4 h-4 text-amber-400 shrink-0" />
            <span>
              <strong>{t('ከመስመር ውጭ ይሰራሉ:', 'Working Offline:', 'Tooraan Ala Hojjechaa Jirtu:')}</strong>{' '}
              {t(
                'ሁሉም ምዝገባዎች በመሳሪያዎ (IndexedDB) ውስጥ በደህና ይቀመጣሉ። ኢንተርኔት ሲያገኙ በራስ-ሰር ይላካሉ።',
                'All records are saved securely on your device. They will sync automatically once connected to the internet.',
                'Galmeewwan hundi meeshaa keessan irratti qabamu. Yeroo intarneetiin deebi\'u ofumaan ergamu.'
              )}
            </span>
          </div>
        )}
      </div>

      {/* KPI Metrics */}
      <div className="grid grid-cols-2 md:grid-cols-4 gap-3">
        <div className="bg-slate-800/60 border border-slate-700/60 rounded-xl p-4">
          <div className="flex items-center justify-between text-slate-400 mb-2">
            <span className="text-xs font-semibold">{t('ጠቅላላ ዘመቻ', 'Total Campaigns', 'Duuloota Waliigalaa')}</span>
            <Megaphone className="w-4 h-4 text-emerald-400" />
          </div>
          <div className="text-2xl font-bold text-white">{engagements?.length ?? 0}</div>
          <p className="text-[11px] text-slate-400 mt-0.5">{t('የተመዘገቡ ግንዛቤዎች', 'Recorded awareness', 'Hubannoo galmaa\'an')}</p>
        </div>

        <div className="bg-slate-800/60 border border-slate-700/60 rounded-xl p-4">
          <div className="flex items-center justify-between text-slate-400 mb-2">
            <span className="text-xs font-semibold">{t('የደረሱ ዜጎች', 'Citizens Reached', 'Lammiilee Dhaqqabaman')}</span>
            <Users className="w-4 h-4 text-blue-400" />
          </div>
          <div className="text-2xl font-bold text-blue-300">{totalHeadcount.toLocaleString()}</div>
          <p className="text-[11px] text-slate-400 mt-0.5">{t('በውይይት የተሳተፉ', 'Session participants', 'Hirmaattota marii')}</p>
        </div>

        <div className="bg-slate-800/60 border border-slate-700/60 rounded-xl p-4">
          <div className="flex items-center justify-between text-slate-400 mb-2">
            <span className="text-xs font-semibold">{t('የተመሳሰሉ', 'Synced', 'Qindooman')}</span>
            <CheckCircle2 className="w-4 h-4 text-emerald-400" />
          </div>
          <div className="text-2xl font-bold text-emerald-300">{syncedCount}</div>
          <p className="text-[11px] text-slate-400 mt-0.5">{t('ሰርቨር ላይ የደረሱ', 'Transferred to server', 'Sarvarii irratti darban')}</p>
        </div>

        <div className="bg-slate-800/60 border border-slate-700/60 rounded-xl p-4 cursor-pointer hover:border-amber-500/40 transition" onClick={onOpenSyncModal}>
          <div className="flex items-center justify-between text-slate-400 mb-2">
            <span className="text-xs font-semibold">{t('በመጠባበቅ ላይ', 'Pending Sync', 'Qindoomina Eegaa Jiran')}</span>
            <CloudUpload className={`w-4 h-4 ${pendingCount > 0 ? 'text-amber-400' : 'text-slate-500'}`} />
          </div>
          <div className={`text-2xl font-bold ${pendingCount > 0 ? 'text-amber-300' : 'text-slate-400'}`}>
            {pendingCount}
          </div>
          <p className="text-[11px] text-slate-400 mt-0.5">{t('ወደ ሰርቨር የሚላኩ', 'Awaiting upload', 'Ergamuuf eegaa jiran')}</p>
        </div>
      </div>

      {/* Primary Touch Action Cards */}
      <div className="space-y-3">
        <h2 className="text-sm font-bold uppercase tracking-wider text-slate-400 px-1">
          {t('የመስክ ተግባራት', 'Field Actions', 'Gochoota Dirree')}
        </h2>

        <div className="grid grid-cols-1 md:grid-cols-3 gap-3">
          {/* Action 1: Log Awareness */}
          <button
            type="button"
            onClick={onStartEngagement}
            className="group text-left bg-gradient-to-r from-emerald-950/80 to-slate-900 border border-emerald-700/50 hover:border-emerald-500 p-5 rounded-2xl shadow-lg hover:shadow-emerald-900/20 transition-all flex items-center justify-between"
          >
            <div className="flex items-center gap-4">
              <div className="w-14 h-14 rounded-xl bg-emerald-600/30 border border-emerald-500/40 flex items-center justify-center text-emerald-300 group-hover:scale-105 transition">
                <Megaphone className="w-7 h-7" />
              </div>
              <div>
                <h3 className="text-base font-bold text-white group-hover:text-emerald-300 transition">
                  {t('አዲስ የግንዛቤ ዘመቻ', 'New Awareness Campaign', 'Duula Hubannoo Haaraa')}
                </h3>
                <p className="text-xs text-slate-300 mt-1">
                  {t('ቤት ለቤት፣ ቡና ጠጡ፣ በአደረጃጀት', 'House-to-house, coffee session, institutional', 'Manaa manatti, buna dhuguu, gurmaa\'inaan')}
                </p>
              </div>
            </div>
            <ChevronRight className="w-5 h-5 text-emerald-400/60 group-hover:text-emerald-300 group-hover:translate-x-1 transition" />
          </button>

          {/* Action 2: Log Volunteer Tip */}
          <button
            type="button"
            onClick={onStartTip}
            className="group text-left bg-gradient-to-r from-amber-950/60 to-slate-900 border border-amber-700/40 hover:border-amber-500 p-5 rounded-2xl shadow-lg hover:shadow-amber-900/20 transition-all flex items-center justify-between"
          >
            <div className="flex items-center gap-4">
              <div className="w-14 h-14 rounded-xl bg-amber-600/30 border border-amber-500/40 flex items-center justify-center text-amber-300 group-hover:scale-105 transition">
                <AlertTriangle className="w-7 h-7" />
              </div>
              <div>
                <h3 className="text-base font-bold text-white group-hover:text-amber-300 transition">
                  {t('የህዝብ ጥቆማ መዝግብ', 'Record Public Tip', 'Eeruu Hawaasaa Galmeessi')}
                </h3>
                <p className="text-xs text-slate-300 mt-1">
                  {t('የደንብ መተላለፍ ጥቆማዎች', 'Code violation field tips', 'Eeruuwwan seera cabsuu')}
                </p>
              </div>
            </div>
            <ChevronRight className="w-5 h-5 text-amber-400/60 group-hover:text-amber-300 group-hover:translate-x-1 transition" />
          </button>

          {/* Action 3: Assigned Cases & Action */}
          <button
            type="button"
            onClick={onViewCases}
            className="group text-left bg-gradient-to-r from-blue-950/70 to-slate-900 border border-blue-700/40 hover:border-blue-500 p-5 rounded-2xl shadow-lg hover:shadow-blue-900/20 transition-all flex items-center justify-between"
          >
            <div className="flex items-center gap-4">
              <div className="w-14 h-14 rounded-xl bg-blue-600/30 border border-blue-500/40 flex items-center justify-center text-blue-300 group-hover:scale-105 transition relative">
                <ShieldAlert className="w-7 h-7" />
                {activeCasesCount > 0 && (
                  <span className="absolute -top-1.5 -right-1.5 w-5 h-5 bg-blue-500 text-white font-bold text-[10px] rounded-full flex items-center justify-center shadow">
                    {activeCasesCount}
                  </span>
                )}
              </div>
              <div>
                <h3 className="text-base font-bold text-white group-hover:text-blue-300 transition">
                  {t('የተመደቡ ጉዳዮች', 'Assigned Cases', 'Dhimmoota Ramadaman')}
                </h3>
                <p className="text-xs text-slate-300 mt-1">
                  {t('የቦታው ላይ እርምጃ እና ውሳኔ', 'On-site action and enforcement', 'Tarkaanfii fi murtii iddoo')}
                </p>
              </div>
            </div>
            <ChevronRight className="w-5 h-5 text-blue-400/60 group-hover:text-blue-300 group-hover:translate-x-1 transition" />
          </button>
        </div>
      </div>

      {/* Recent Local Activity Feed */}
      <div className="bg-slate-900/80 border border-slate-800 rounded-2xl p-5">
        <div className="flex items-center justify-between mb-4">
          <div className="flex items-center gap-2">
            <Clock className="w-4 h-4 text-emerald-400" />
            <h3 className="text-base font-bold text-white">
              {t('በመሳሪያዎ የተቀመጡ የቅርብ መረጃዎች', 'Recent Offline Records', 'Galmeewwan Meeshaa Irraa Dhihoo')}
            </h3>
          </div>
          <button
            type="button"
            onClick={onOpenSyncModal}
            className="text-xs font-semibold text-emerald-400 hover:text-emerald-300 transition"
          >
            {t('ሁሉንም እይ', 'View All', 'Hunda Ilaali')} ({engagements?.length || 0})
          </button>
        </div>

        {recentItems.length === 0 ? (
          <div className="text-center py-8 text-slate-500">
            <Megaphone className="w-10 h-10 mx-auto mb-2 opacity-30" />
            <p className="text-sm font-medium">
              {t('እስካሁን በመሳሪያዎ ላይ የተመዘገበ መረጃ የለም።', 'No records stored on this device yet.', 'Hamma yoonaatti galmeen meeshaa kana irratti qabame hin jiru.')}
            </p>
            <p className="text-xs text-slate-600 mt-1">
              {t('ከላይ ያሉትን አዝራሮች ተጠቅመው መመዝገብ ይጀምሩ።', 'Use the action cards above to begin logging.', 'Kaardota armaan olii fayyadamuun galmeessuu jalqabaa.')}
            </p>
          </div>
        ) : (
          <div className="divide-y divide-slate-800">
            {recentItems.map((item) => (
              <div key={item.id} className="py-3 flex items-center justify-between gap-3">
                <div>
                  <p className="text-sm font-semibold text-slate-100 capitalize">{item.title}</p>
                  <p className="text-xs text-slate-400 mt-0.5 capitalize">{item.subtitle}</p>
                  <p className="text-[10px] text-slate-500 mt-0.5">
                    {new Date(item.datetime).toLocaleString(locale === 'en' ? 'en-US' : 'am-ET')}
                  </p>
                </div>
                <div>
                  <span
                    className={`inline-flex items-center gap-1 text-[11px] font-semibold px-2.5 py-0.5 rounded-full ${
                      item.status === 'synced'
                        ? 'bg-emerald-500/20 text-emerald-300 border border-emerald-500/30'
                        : item.status === 'failed'
                        ? 'bg-red-500/20 text-red-300 border border-red-500/30'
                        : 'bg-amber-500/20 text-amber-300 border border-amber-500/30'
                    }`}
                  >
                    {item.status === 'synced'
                      ? t('የተመሳሰለ', 'Synced', 'Qindoomeera')
                      : item.status === 'failed'
                      ? t('ስህተት', 'Failed', 'Dogoggora')
                      : t('በመጠባበቅ ላይ', 'Pending', 'Eegaa Jira')}
                  </span>
                </div>
              </div>
            ))}
          </div>
        )}
      </div>
    </div>
  );
};
