import React, { useState } from 'react';
import { useLiveQuery } from 'dexie-react-hooks';
import { db } from '../db';
import { useFieldAuth } from '../context/FieldAuthContext';
import { X, RefreshCw, CheckCircle2, AlertCircle, Clock, Trash2 } from 'lucide-react';

interface SyncQueueModalProps {
  onClose: () => void;
}

export const SyncQueueModal: React.FC<SyncQueueModalProps> = ({ onClose }) => {
  const { session, isOnline, isSyncing, triggerSync, lastSyncResult } = useFieldAuth();

  const engagements = useLiveQuery(() => db.engagements.toArray(), [], []);
  const tips = useLiveQuery(() => db.tips.toArray(), [], []);

  const [activeFilter, setActiveFilter] = useState<'all' | 'pending' | 'synced' | 'failed'>('all');
  const [syncMessage, setSyncMessage] = useState<string | null>(null);

  const allItems = [
    ...(engagements ?? []).map((e) => ({
      id: e.local_uuid,
      type: 'engagement' as const,
      title: e.violation_type.replace(/_/g, ' '),
      detail: `${e.engagement_type.replace(/_/g, ' ')} • ${e.headcount} ተሳታፊዎች`,
      date: e.session_datetime || e.created_at,
      status: e.sync_status,
      error: e.sync_error,
      serverId: e.server_id,
    })),
    ...(tips ?? []).map((t) => ({
      id: t.local_uuid,
      type: 'tip' as const,
      title: `ጥቆማ: ${t.violation_type.replace(/_/g, ' ')}`,
      detail: t.violation_location,
      date: t.reported_date || t.created_at,
      status: t.sync_status,
      error: t.sync_error,
      serverId: t.server_id,
    })),
  ].sort((a, b) => new Date(b.date).getTime() - new Date(a.date).getTime());

  const filtered = allItems.filter((item) => {
    if (activeFilter === 'all') return true;
    return item.status === activeFilter;
  });

  const pendingTotal = allItems.filter((i) => i.status === 'pending' || i.status === 'failed').length;

  const handleManualSync = async () => {
    if (!session) {
      alert('እባክዎ መጀመሪያ ይግቡ (Please log in)');
      return;
    }
    if (!isOnline) {
      alert('መሣሪያዎ ከመስመር ውጭ ነው (Device is offline)');
      return;
    }

    try {
      setSyncMessage('በማመሳሰል ላይ...');
      const res = await triggerSync();
      setSyncMessage(`ማመሳሰል ተጠናቋል! ${res.synced} ተልኳል፣ ${res.failed} አልተሳካም።`);
    } catch (e: unknown) {
      const msg = e instanceof Error ? e.message : String(e);
      setSyncMessage(`ስህተት: ${msg}`);
    }
  };

  const handleClearSynced = async () => {
    if (!confirm('የተመሳሰሉትን መረጃዎች ከመሳሪያዎ ማፅዳት ይፈልጋሉ?')) return;
    await db.engagements.where('sync_status').equals('synced').delete();
    await db.tips.where('sync_status').equals('synced').delete();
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
              <h3 className="text-base font-bold text-white">የማመሳሰል ማዕከል (Sync Queue)</h3>
              <p className="text-xs text-slate-400">በመሳሪያው የተቀመጡ እና ወደ ዋናው ሰርቨር የሚላኩ መረጃዎች</p>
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

        {/* Sync Action & Summary Bar */}
        <div className="p-4 bg-slate-800/40 border-b border-slate-800 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
          <div className="flex items-center gap-4 text-xs font-semibold">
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
            { id: 'failed', label: 'ስህተቶች' },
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
                <div>
                  <div className="flex items-center gap-2">
                    <span className="text-sm font-bold text-slate-200 capitalize">{item.title}</span>
                    <span className="text-[10px] font-semibold px-1.5 py-0.5 rounded bg-slate-800 text-slate-400 uppercase">
                      {item.type}
                    </span>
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

                <div>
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

        {/* Modal Footer */}
        <div className="p-4 bg-slate-900 border-t border-slate-800 flex justify-end">
          <button
            type="button"
            onClick={onClose}
            className="px-5 py-2 rounded-xl bg-slate-800 hover:bg-slate-700 text-slate-200 text-xs font-semibold transition"
          >
            ዝጋ (Close)
          </button>
        </div>
      </div>
    </div>
  );
};
