import React, { useState } from 'react';
import { useLiveQuery } from 'dexie-react-hooks';
import { db } from '../db';
import { useFieldAuth } from '../context/FieldAuthContext';
import { syncPendingRecords } from '../db/sync';
import { useDialog } from '@/context/DialogContext';
import { useLanguage } from '@/context/LanguageContext';
import { 
  X, 
  RefreshCw, 
  CheckCircle2, 
  AlertCircle, 
  Clock, 
  Trash2, 
  Camera, 
  FileText, 
  ShieldAlert,
  Layers,
  History
} from 'lucide-react';

interface SyncQueueModalProps {
  onClose: () => void;
}

export const SyncQueueModal: React.FC<SyncQueueModalProps> = ({ onClose }) => {
  const { session, isOnline, isSyncing, triggerSync } = useFieldAuth();
  const { alert, confirm } = useDialog();
  const { t } = useLanguage();

  const engagements = useLiveQuery(() => db.engagements.toArray(), [], []);
  const tips = useLiveQuery(() => db.tips.toArray(), [], []);
  const attachments = useLiveQuery(() => db.attachments.toArray(), [], []);
  const confiscations = useLiveQuery(() => db.confiscations.toArray(), [], []);
  const syncLogs = useLiveQuery(() => db.sync_logs.orderBy('timestamp').reverse().limit(15).toArray(), [], []);

  const [activeTab, setActiveTab] = useState<'queue' | 'logs'>('queue');
  const [activeFilter, setActiveFilter] = useState<'all' | 'pending' | 'synced' | 'failed'>('all');
  const [strategy, setStrategy] = useState<'client_wins' | 'server_wins' | 'last_write_wins'>('client_wins');
  const [syncMessage, setSyncMessage] = useState<string | null>(null);

  const allItems = [
    ...(engagements ?? []).map((e) => ({
      id: e.local_uuid,
      type: 'engagement' as const,
      title: e.violation_type.replace(/_/g, ' '),
      detail: `${e.engagement_type.replace(/_/g, ' ')} • ${e.headcount} ተሳታፊዎች`,
      date: e.session_datetime || e.created_at,
      status: e.sync_status,
      conflictState: e.conflict_state,
      serverVersion: e.server_version,
      error: e.sync_error,
      serverId: e.server_id,
      thumbnail: undefined,
    })),
    ...(tips ?? []).map((t) => ({
      id: t.local_uuid,
      type: 'tip' as const,
      title: `ጥቆማ: ${t.violation_type.replace(/_/g, ' ')}`,
      detail: t.violation_location,
      date: t.reported_date || t.created_at,
      status: t.sync_status,
      conflictState: t.conflict_state,
      serverVersion: t.server_version,
      error: t.sync_error,
      serverId: t.server_id,
      thumbnail: undefined,
    })),
    ...(confiscations ?? []).map((c) => ({
      id: c.local_uuid,
      type: 'confiscation' as const,
      title: `የተወረሰ ንብረት: ${c.description}`,
      detail: `${c.quantity} ${c.unit} • ደረሰኝ: ${c.seizure_receipt_number} • ግምት: ${c.estimated_value} ብር`,
      date: c.created_at,
      status: c.sync_status,
      conflictState: undefined,
      serverVersion: undefined,
      error: undefined,
      serverId: undefined,
      thumbnail: undefined,
    })),
    ...(attachments ?? []).map((a) => ({
      id: a.local_uuid,
      type: 'attachment' as const,
      title: `ፎቶ ማስረጃ: ${a.file_name}`,
      detail: `${Math.round(a.file_size / 1024)} KB ${a.caption ? `• ${a.caption}` : ''}${a.blob_evicted ? ' (ክላውድ ተልኳል / Synced)' : ''}`,
      date: a.created_at,
      status: a.sync_status,
      conflictState: undefined,
      serverVersion: undefined,
      error: a.sync_error,
      serverId: undefined,
      thumbnail: a.blob_data || a.server_url,
    })),
  ].sort((a, b) => new Date(b.date).getTime() - new Date(a.date).getTime());

  const filtered = allItems.filter((item) => {
    if (activeFilter === 'all') return true;
    return item.status === activeFilter;
  });

  const pendingTotal = allItems.filter((i) => i.status === 'pending' || i.status === 'failed').length;

  const handleManualSync = async () => {
    if (!session) {
      await alert({
        type: 'warning',
        title: t('ማረጋገጫ ያስፈልጋል', 'Authentication Required', 'Seensa Barbaachisa'),
        message: t('እባክዎ መጀመሪያ ይግቡ።', 'Please log in first.', 'Maaloo dura seenaa.'),
      });
      return;
    }
    if (!isOnline) {
      await alert({
        type: 'warning',
        title: t('ከመስመር ውጭ ነዎት', 'Offline', 'Itti Hin Qabanne'),
        message: t(
          'መሣሪያዎ ከመስመር ውጭ ነው። እባክዎ የኔትወርክ ግንኙነትዎን ያረጋግጡ።',
          'Your device is offline. Please check your network connection.',
          'Meeshaan keessan intarneetii irraa adda citeera. Maaloo intarneetii keessan mirkaneeffadhaa.'
        ),
      });
      return;
    }

    try {
      setSyncMessage(t('በማመሳሰል ላይ...', 'Synchronizing with server...', 'Gara sarvaraatti qindeessaa jira...'));
      const res = await syncPendingRecords(session.token, strategy);
      setSyncMessage(
        t(
          `ማመሳሰል ተጠናቋል! ${res.synced} መረጃ፣ ${res.attachmentsSynced} ፎቶዎች ተልከዋል፤ ${res.failed} አልተሳኩም።`,
          `Sync completed! ${res.synced} records, ${res.attachmentsSynced} photos uploaded; ${res.failed} failed.`,
          `Qindeessuun xumurameera! ${res.synced} galmee, ${res.attachmentsSynced} suuraan ergameera; ${res.failed} hin milkoofne.`
        )
      );
      await triggerSync().catch(() => {});
    } catch (e: unknown) {
      const msg = e instanceof Error ? e.message : String(e);
      setSyncMessage(`${t('ስህተት', 'Error', 'Dogoggora')}: ${msg}`);
    }
  };

  const handleClearSynced = async () => {
    const ok = await confirm({
      type: 'danger',
      title: t('የመሰረዝ ማረጋገጫ', 'Delete Confirmation', 'Mirkaneessa Balleessuu'),
      message: t(
        'የተመሳሰሉትን መረጃዎች ከመሳሪያዎ ማፅዳት ይፈልጋሉ? ይህ እርምጃ የተላኩትን መረጃዎች ከመሳሪያዎ ላይ ብቻ ያጠፋል።',
        'Do you want to clear synced records from your device cache? This will only remove uploaded data from local storage.',
        'Odeeffannoo qindaa\'e meeshaa keessan irraa qulqulleessuu barbaadduu?'
      ),
      confirmText: t('አዎ፣ ሰርዝ', 'Yes, Delete', 'Eeyyee, Balleessi'),
      cancelText: t('ተመለስ', 'Cancel', 'Dhiisi'),
    });
    if (!ok) return;

    await db.engagements.where('sync_status').equals('synced').delete();
    await db.tips.where('sync_status').equals('synced').delete();
    await db.attachments.where('sync_status').equals('synced').delete();
  };

  return (
    <div className="fixed inset-0 z-50 bg-slate-950/80 backdrop-blur-sm flex items-center justify-center p-4">
      <div className="bg-slate-900 border border-slate-700 w-full max-w-2xl rounded-2xl shadow-2xl flex flex-col max-h-[90vh]">
        {/* Modal Header */}
        <div className="p-5 border-b border-slate-800 flex items-center justify-between">
          <div className="flex items-center gap-2.5">
            <div className="p-2 rounded-xl bg-emerald-500/20 text-emerald-400">
              <RefreshCw className={`w-5 h-5 ${isSyncing ? 'animate-spin' : ''}`} />
            </div>
            <div>
              <h3 className="text-base font-bold text-white">የማመሳሰል ማዕከል (Offline Sync Engine)</h3>
              <p className="text-xs text-slate-400">በመሳሪያው የተቀመጡ መረጃዎች፣ ፎቶዎች እና የግጭት አፈታት</p>
            </div>
          </div>
          <button
            type="button"
            onClick={onClose}
            className="p-1 text-slate-400 hover:text-white rounded-lg transition"
          >
            <X className="w-5 h-5" />
          </button>
        </div>

        {/* Tab Navigation (Queue vs Logs) */}
        <div className="flex border-b border-slate-800 px-4 bg-slate-950/40">
          <button
            type="button"
            onClick={() => setActiveTab('queue')}
            className={`py-3 px-4 text-xs font-bold border-b-2 flex items-center gap-2 transition ${
              activeTab === 'queue'
                ? 'border-emerald-500 text-emerald-400'
                : 'border-transparent text-slate-400 hover:text-slate-200'
            }`}
          >
            <Layers className="w-4 h-4" />
            <span>የመረጃ ወረፋ ({pendingTotal})</span>
          </button>

          <button
            type="button"
            onClick={() => setActiveTab('logs')}
            className={`py-3 px-4 text-xs font-bold border-b-2 flex items-center gap-2 transition ${
              activeTab === 'logs'
                ? 'border-emerald-500 text-emerald-400'
                : 'border-transparent text-slate-400 hover:text-slate-200'
            }`}
          >
            <History className="w-4 h-4" />
            <span>የማመሳሰል ታሪክ (Audit Logs)</span>
          </button>
        </div>

        {activeTab === 'queue' ? (
          <>
            {/* Sync Action & Summary Bar */}
            <div className="p-4 bg-slate-800/40 border-b border-slate-800 space-y-3">
              <div className="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                <div className="flex items-center gap-3 text-xs font-semibold">
                  <span className="text-slate-300">ጠቅላላ: {allItems.length}</span>
                  <span className="text-amber-400">የሚላኩ: {pendingTotal}</span>
                  <span className="text-emerald-400">የተመሳሰሉ: {allItems.filter((i) => i.status === 'synced').length}</span>
                </div>

                <div className="flex items-center gap-2">
                  {allItems.some((i) => i.status === 'synced') && (
                    <button
                      type="button"
                      onClick={handleClearSynced}
                      className="px-3 py-1.5 rounded-xl border border-slate-700 text-slate-400 hover:text-red-300 hover:border-red-800 text-xs font-medium flex items-center gap-1.5 transition"
                    >
                      <Trash2 className="w-3.5 h-3.5" />
                      <span>የተመሳሰሉትን አጽዳ</span>
                    </button>
                  )}

                  <button
                    type="button"
                    onClick={handleManualSync}
                    disabled={isSyncing || pendingTotal === 0}
                    className={`px-4 py-1.5 rounded-xl text-xs font-bold flex items-center gap-1.5 shadow transition ${
                      pendingTotal > 0
                        ? 'bg-emerald-600 hover:bg-emerald-500 text-white'
                        : 'bg-slate-800 text-slate-500 cursor-not-allowed border border-slate-700'
                    }`}
                  >
                    <RefreshCw className={`w-3.5 h-3.5 ${isSyncing ? 'animate-spin' : ''}`} />
                    <span>{isSyncing ? 'በማመሳሰል ላይ...' : 'ሁሉንም አሁን አመሳስል'}</span>
                  </button>
                </div>
              </div>

              {/* Conflict Resolution Strategy Selector */}
              <div className="flex flex-wrap items-center justify-between pt-2 border-t border-slate-800/80 gap-2 text-xs">
                <span className="text-slate-400 font-medium">የግጭት አፈታት ስልት (Resolution Policy):</span>
                <div className="flex items-center gap-1.5">
                  {[
                    { id: 'client_wins', label: 'ቅድሚያ ለሞባይል (Client Wins)' },
                    { id: 'server_wins', label: 'ቅድሚያ ለሰርቨር (Server Wins)' },
                    { id: 'last_write_wins', label: 'የመጨረሻ ለውጥ (LWW)' },
                  ].map((s) => (
                    <button
                      key={s.id}
                      type="button"
                      onClick={() => setStrategy(s.id as typeof strategy)}
                      className={`px-2.5 py-1 rounded-lg text-[11px] font-semibold transition ${
                        strategy === s.id
                          ? 'bg-emerald-700/60 text-emerald-200 border border-emerald-500/50'
                          : 'bg-slate-800 text-slate-400 border border-slate-700 hover:bg-slate-750'
                      }`}
                    >
                      {s.label}
                    </button>
                  ))}
                </div>
              </div>
            </div>

            {syncMessage && (
              <div className="mx-4 mt-3 p-3 bg-emerald-950/60 border border-emerald-800/50 rounded-xl text-emerald-300 text-xs font-medium">
                {syncMessage}
              </div>
            )}

            {/* Filter Tabs */}
            <div className="flex items-center gap-1 px-4 pt-3 text-xs font-semibold">
              {[
                { id: 'all', label: 'ሁሉም' },
                { id: 'pending', label: 'የሚላኩ' },
                { id: 'synced', label: 'የተመሳሰሉ' },
                { id: 'failed', label: 'ስህተቶች/ግጭቶች' },
              ].map((f) => (
                <button
                  key={f.id}
                  type="button"
                  onClick={() => setActiveFilter(f.id as typeof activeFilter)}
                  className={`px-3 py-1.5 rounded-lg transition ${
                    activeFilter === f.id
                      ? 'bg-slate-700 text-white font-bold'
                      : 'text-slate-400 hover:text-slate-200 hover:bg-slate-800/60'
                  }`}
                >
                  {f.label}
                </button>
              ))}
            </div>

            {/* Records List */}
            <div className="flex-1 overflow-y-auto p-4 divide-y divide-slate-800">
              {filtered.length === 0 ? (
                <div className="text-center py-12 text-slate-500">
                  <CheckCircle2 className="w-8 h-8 mx-auto mb-2 opacity-30 text-emerald-400" />
                  <p className="text-sm font-medium">ምንም መረጃ አልተገኘም</p>
                </div>
              ) : (
                filtered.map((item) => (
                  <div key={item.id} className="py-3 flex items-start justify-between gap-3">
                    <div className="flex items-start gap-3">
                      {item.thumbnail ? (
                        <img
                          src={item.thumbnail}
                          alt="Thumbnail"
                          className="w-11 h-11 object-cover rounded-lg border border-slate-700 shrink-0"
                        />
                      ) : item.type === 'attachment' ? (
                        <div className="p-2.5 rounded-lg bg-slate-800 text-slate-400 shrink-0">
                          <Camera className="w-5 h-5" />
                        </div>
                      ) : (
                        <div className="p-2.5 rounded-lg bg-slate-800 text-slate-400 shrink-0">
                          <FileText className="w-5 h-5" />
                        </div>
                      )}

                      <div>
                        <div className="flex items-center gap-2">
                          <span className="text-sm font-bold text-slate-200 capitalize">{item.title}</span>
                          <span className="text-[10px] font-semibold px-1.5 py-0.5 rounded bg-slate-800 text-slate-400 uppercase">
                            {item.type}
                          </span>
                          {item.conflictState === 'conflict' && (
                            <span className="inline-flex items-center gap-1 text-[10px] font-bold px-1.5 py-0.5 rounded bg-amber-500/20 text-amber-300 border border-amber-500/30">
                              <ShieldAlert className="w-3 h-3 text-amber-400" />
                              ግጭት
                            </span>
                          )}
                          {item.serverVersion && (
                            <span className="text-[10px] text-slate-500 font-mono">
                              v{item.serverVersion}
                            </span>
                          )}
                        </div>
                        <p className="text-xs text-slate-400 mt-0.5">{item.detail}</p>
                        <p className="text-[10px] text-slate-500 mt-1">
                          {new Date(item.date).toLocaleString('am-ET')}
                        </p>
                        {item.error && (
                          <p className="text-xs text-red-400 mt-1 font-medium">
                            ስህተት: {item.error}
                          </p>
                        )}
                      </div>
                    </div>

                    <div className="shrink-0">
                      <span
                        className={`inline-flex items-center gap-1 text-[11px] font-semibold px-2.5 py-1 rounded-full ${
                          item.status === 'synced'
                            ? 'bg-emerald-500/20 text-emerald-300 border border-emerald-500/30'
                            : item.status === 'failed'
                            ? 'bg-red-500/20 text-red-300 border border-red-500/30'
                            : 'bg-amber-500/20 text-amber-300 border border-amber-500/30'
                        }`}
                      >
                        {item.status === 'synced' ? (
                          <>
                            <CheckCircle2 className="w-3 h-3" />
                            <span>የተመሳሰለ {item.serverId ? `#${item.serverId}` : ''}</span>
                          </>
                        ) : item.status === 'failed' ? (
                          <>
                            <AlertCircle className="w-3 h-3" />
                            <span>ስህተት ተፈጥሯል</span>
                          </>
                        ) : (
                          <>
                            <Clock className="w-3 h-3" />
                            <span>በመጠባበቅ ላይ</span>
                          </>
                        )}
                      </span>
                    </div>
                  </div>
                ))
              )}
            </div>
          </>
        ) : (
          /* Logs Tab */
          <div className="flex-1 overflow-y-auto p-4 divide-y divide-slate-800">
            {(!syncLogs || syncLogs.length === 0) ? (
              <div className="text-center py-12 text-slate-500">
                <Clock className="w-8 h-8 mx-auto mb-2 opacity-30 text-slate-400" />
                <p className="text-sm font-medium">ምንም የማመሳሰል ታሪክ አልተመዘገበም</p>
              </div>
            ) : (
              syncLogs.map((log) => (
                <div key={log.id} className="py-3 flex items-start justify-between gap-3">
                  <div>
                    <div className="flex items-center gap-2">
                      <span className="text-xs font-bold text-slate-200 capitalize">
                        {log.action === 'master_data' ? 'መሰረታዊ ዳታ (Master Data)' : log.action === 'sync_push' ? 'የመረጃ መላክ (Sync Push)' : 'ፎቶ ማስረጃ (Attachments)'}
                      </span>
                      <span
                        className={`text-[10px] font-bold px-1.5 py-0.5 rounded ${
                          log.status === 'success'
                            ? 'bg-emerald-500/20 text-emerald-300'
                            : log.status === 'warning'
                            ? 'bg-amber-500/20 text-amber-300'
                            : 'bg-red-500/20 text-red-300'
                        }`}
                      >
                        {log.status.toUpperCase()}
                      </span>
                    </div>
                    <p className="text-xs text-slate-300 mt-1">{log.details}</p>
                    <p className="text-[10px] text-slate-500 mt-1">
                      {new Date(log.timestamp).toLocaleString('am-ET')}
                    </p>
                  </div>
                  <span className="text-xs font-mono text-slate-400 shrink-0">
                    {log.records_count} መዝገቦች
                  </span>
                </div>
              ))
            )}
          </div>
        )}

        {/* Modal Footer */}
        <div className="p-4 bg-slate-900 border-t border-slate-800 flex items-center justify-between">
          <button
            type="button"
            onClick={handleClearSynced}
            className="flex items-center gap-1.5 px-3 py-2 rounded-xl text-red-400 hover:text-red-300 hover:bg-red-950/40 text-xs font-semibold transition border border-red-900/40 cursor-pointer"
          >
            <Trash2 className="w-3.5 h-3.5" />
            <span>{t('የተመሳሰሉትን አጽዳ', 'Clear Synced Records', 'Qulqulleessi')}</span>
          </button>
          <button
            type="button"
            onClick={onClose}
            className="px-5 py-2 rounded-xl bg-slate-800 hover:bg-slate-700 text-slate-200 text-xs font-semibold transition cursor-pointer"
          >
            {t('ዝጋ', 'Close', 'Cufi')}
          </button>
        </div>
      </div>
    </div>
  );
};
