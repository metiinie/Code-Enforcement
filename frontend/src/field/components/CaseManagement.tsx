import React, { useState, useEffect } from 'react';
import { useLiveQuery } from 'dexie-react-hooks';
import {
  FileText,
  AlertTriangle,
  MapPin,
  Clock,
  CheckCircle,
  ShieldAlert,
  DollarSign,
  Package,
  Camera,
  X,
  RefreshCw
} from 'lucide-react';
import { db, type OfflineAssignedCase, type OfflineConfiscation } from '../db/index';
import { fieldApi, type AssignedComplaint } from '@icams/shared';
import { useFieldAuth } from '../context/FieldAuthContext';
import { PhotoCapture } from './PhotoCapture';
import { useDialog } from '@/context/DialogContext';
import { useLanguage } from '@/context/LanguageContext';

export const CaseManagement: React.FC = () => {
  const { session, isOnline } = useFieldAuth();
  const { alert } = useDialog();
  const { t } = useLanguage();
  const [loading, setLoading] = useState(false);
  const [error, setError] = useState<string | null>(null);
  const [selectedCase, setSelectedCase] = useState<OfflineAssignedCase | null>(null);
  const [actionModalOpen, setActionModalOpen] = useState(false);

  // Form State for Action Modal
  const [actionType, setActionType] = useState<'warning' | 'fine' | 'confiscation' | 'no_violation'>('warning');
  const [investigationNotes, setInvestigationNotes] = useState('');
  const [fineAmount, setFineAmount] = useState<number | ''>('');
  const [confiscationDesc, setConfiscationDesc] = useState('');
  const [confiscationQty, setConfiscationQty] = useState<number | ''>(1);
  const [confiscationUnit, setConfiscationUnit] = useState('ፍሬ');
  const [confiscationVal, setConfiscationVal] = useState<number | ''>('');
  const [isPerishable, setIsPerishable] = useState(false);
  const [receiptNumber, setReceiptNumber] = useState('');
  const [capturedPhoto, setCapturedPhoto] = useState<string | null>(null);
  const [submitting, setSubmitting] = useState(false);
  const [successMessage, setSuccessMessage] = useState<string | null>(null);

  // Live query from Dexie
  const assignedCases = useLiveQuery(() => db.assigned_complaints.toArray()) || [];

  // Fetch online complaints and cache to Dexie
  const fetchComplaints = async () => {
    if (!isOnline || !session?.token) return;
    setLoading(true);
    setError(null);
    try {
      fieldApi.setToken(session.token);
      const res = await fieldApi.getAssignedComplaints();
      if (res.data) {
        const mapped: OfflineAssignedCase[] = (res.data as unknown as AssignedComplaint[]).map((c) => ({
          id: c.id,
          ticket_number: c.ticket_number,
          complaint_type: c.complaint_type,
          description: c.description,
          incident_location: c.incident_location,
          incident_date: c.incident_date,
          priority: c.priority,
          status: c.status,
          complainant_name: c.complainant_name,
          complainant_phone: c.complainant_phone,
          assigned_at: c.assigned_at,
          attachments: c.attachments,
          confiscated_items: c.confiscated_items,
          confiscated_value: c.confiscated_value,
          sync_status: 'synced',
        }));

        await db.assigned_complaints.clear();
        await db.assigned_complaints.bulkPut(mapped);
      }
    } catch (err: any) {
      console.error('Failed to load assigned complaints:', err);
      setError(err.message || 'ጉዳዮችን ማምጣት አልተቻለም');
    } finally {
      setLoading(false);
    }
  };

  useEffect(() => {
    fetchComplaints();
  }, [isOnline, session?.token]);

  const openActionModal = (c: OfflineAssignedCase) => {
    setSelectedCase(c);
    setActionType('warning');
    setInvestigationNotes('');
    setFineAmount('');
    setConfiscationDesc('');
    setConfiscationQty(1);
    setConfiscationUnit(t('ፍሬ', 'Pcs', 'Firii'));
    setConfiscationVal('');
    setIsPerishable(false);
    setReceiptNumber(`REC-${Date.now().toString().slice(-6)}`);
    setCapturedPhoto(null);
    setSuccessMessage(null);
    setActionModalOpen(true);
  };

  const handleActionSubmit = async (e: React.FormEvent) => {
    e.preventDefault();
    if (!selectedCase) return;

    if (!investigationNotes.trim() || investigationNotes.trim().length < 5) {
      await alert({
        type: 'warning',
        title: t('ማስታወሻ ያስፈልጋል', 'Notes Required', 'Yaadannoo Barbaachisa'),
        message: t(
          'እባክዎ ቢያንስ ባለ 5 ፊደል የምርመራ ማስታወሻ ያስገቡ።',
          'Please provide detailed investigation notes (at least 5 characters).',
          'Maaloo yaadannoo qorannoo bal\'aa galchaa.'
        ),
      });
      return;
    }

    setSubmitting(true);
    try {
      // 1. If confiscation, record confiscation
      if (actionType === 'confiscation') {
        const confiscationRecord: OfflineConfiscation = {
          local_uuid: crypto.randomUUID(),
          complaint_id: selectedCase.id,
          description: confiscationDesc || t('የተወረሱ ንብረቶች', 'Confiscated goods', 'Qabeenya dhaalame'),
          quantity: Number(confiscationQty) || 1,
          unit: confiscationUnit,
          is_perishable: isPerishable,
          seizure_receipt_number: receiptNumber || `REC-${Date.now()}`,
          estimated_value: Number(confiscationVal) || 0,
          notes: investigationNotes,
          status: 'seized',
          sync_status: isOnline ? 'synced' : 'pending',
          created_at: new Date().toISOString(),
        };

        await db.confiscations.put(confiscationRecord);

        if (isOnline && session?.token) {
          fieldApi.setToken(session.token);
          await fieldApi.recordConfiscation({
            local_uuid: confiscationRecord.local_uuid,
            description: confiscationRecord.description,
            quantity: confiscationRecord.quantity,
            unit: confiscationRecord.unit,
            is_perishable: confiscationRecord.is_perishable,
            seizure_receipt_number: confiscationRecord.seizure_receipt_number,
            estimated_value: confiscationRecord.estimated_value,
            complaint_id: selectedCase.id,
            notes: investigationNotes,
          });
        }
      }

      // 2. Save captured photo attachment if present
      if (capturedPhoto) {
        await db.attachments.put({
          local_uuid: crypto.randomUUID(),
          entity_type: 'complaint',
          entity_uuid: selectedCase.ticket_number,
          blob_data: capturedPhoto,
          mime_type: 'image/jpeg',
          file_name: `evidence-${selectedCase.ticket_number}.jpg`,
          file_size: Math.round(capturedPhoto.length * 0.75),
          caption: `On-site evidence: ${selectedCase.ticket_number}`,
          sync_status: 'pending',
          created_at: new Date().toISOString(),
        });
      }

      // 3. Record complaint action
      await db.assigned_complaints.update(selectedCase.id, {
        status: 'resolved',
        local_action_taken: actionType,
        local_notes: investigationNotes,
        sync_status: isOnline ? 'synced' : 'pending',
      });

      if (isOnline && session?.token) {
        fieldApi.setToken(session.token);
        await fieldApi.recordComplaintAction(selectedCase.id, {
          action_type: actionType,
          investigation_notes: investigationNotes,
          fine_amount: fineAmount ? Number(fineAmount) : undefined,
          resolution_status: 'resolved',
        });
      }

      setSuccessMessage(t('እርምጃው በተሳካ ሁኔታ ተመዝግቧል!', 'Action successfully recorded!', 'Tarkaanfiin milkaa\'inaan galmaa\'eera!'));
      setTimeout(() => {
        setActionModalOpen(false);
        fetchComplaints();
      }, 1200);
    } catch (err: any) {
      console.error('Failed to submit action:', err);
      await alert({
        type: 'error',
        title: t('እርምጃውን መመዝገብ አልተቻለም', 'Failed to Record Action', 'Tarkaanfii Galmeessuun Hin Danda\'amne'),
        message: err.message || t('እባክዎ እንደገና ይሞክሩ።', 'Please try again.', 'Maaloo irra deebi\'aa yaalaa.'),
      });
    } finally {
      setSubmitting(false);
    }
  };

  const getPriorityBadge = (p: string) => {
    switch (p) {
      case 'urgent':
        return <span className="px-2 py-0.5 text-xs font-bold bg-red-100 text-red-800 rounded">{t('አስቸኳይ', 'Urgent', 'Ariifachiisaa')}</span>;
      case 'high':
        return <span className="px-2 py-0.5 text-xs font-bold bg-amber-100 text-amber-800 rounded">{t('ከፍተኛ', 'High', 'Olaanaa')}</span>;
      default:
        return <span className="px-2 py-0.5 text-xs font-medium bg-slate-100 text-slate-700 rounded">{t('መደበኛ', 'Normal', 'Idilee')}</span>;
    }
  };

  return (
    <div className="space-y-6">
      {/* Header Bar */}
      <div className="flex items-center justify-between">
        <div>
          <h2 className="text-xl font-bold text-slate-900">{t('የተመደቡ ጉዳዮች', 'Assigned Cases', 'Dhimmoota Ramadaman')}</h2>
          <p className="text-xs text-slate-500">
            {t(
              'ለእርስዎ የተመደቡ የደንብ ጥሰት አቤቱታዎች ዝርዝር',
              'List of code violation complaints assigned to you',
              'Tarree komiiwwan badii seeraa isiniif ramadamanii'
            )}
          </p>
        </div>
        <button
          onClick={fetchComplaints}
          disabled={loading || !isOnline}
          className="p-2 text-slate-600 hover:text-slate-900 border rounded-lg bg-white shadow-sm flex items-center gap-1 text-xs disabled:opacity-50"
        >
          <RefreshCw className={`w-4 h-4 ${loading ? 'animate-spin' : ''}`} />
          <span>{t('አድስ', 'Refresh', 'Haaromsi')}</span>
        </button>
      </div>

      {error && (
        <div className="p-3 bg-red-50 text-red-700 text-sm rounded-lg border border-red-200">
          {error}
        </div>
      )}

      {/* Complaints List */}
      {assignedCases.length === 0 ? (
        <div className="text-center py-12 bg-white rounded-xl border border-slate-200">
          <FileText className="w-12 h-12 text-slate-300 mx-auto mb-3" />
          <h3 className="text-base font-medium text-slate-700">
            {t('ምንም የተመደበ ጉዳይ የለም', 'No Assigned Cases', 'Dhimmi Ramadame Hin Jiru')}
          </h3>
          <p className="text-xs text-slate-400 mt-1">
            {t(
              'በአሁኑ ሰዓት ለእርስዎ የተመደበ ንቁ አቤቱታ አልተገኘም።',
              'No active complaints currently assigned to you.',
              'Yeroo ammaa komiin qulqullaa\'u isiniif hin ramadamne.'
            )}
          </p>
        </div>
      ) : (
        <div className="grid grid-cols-1 gap-4">
          {assignedCases.map((c) => (
            <div
              key={c.id}
              className={`p-4 bg-white rounded-xl border transition-shadow ${
                c.status === 'resolved'
                  ? 'border-emerald-200 bg-emerald-50/20'
                  : 'border-slate-200 hover:shadow-md'
              }`}
            >
              <div className="flex items-start justify-between gap-2 mb-2">
                <div>
                  <span className="font-mono text-xs font-semibold text-blue-800 bg-blue-50 px-2 py-0.5 rounded">
                    {c.ticket_number}
                  </span>
                  <h4 className="text-base font-semibold text-slate-900 mt-1">{c.complaint_type}</h4>
                </div>
                {getPriorityBadge(c.priority)}
              </div>

              <p className="text-xs text-slate-600 line-clamp-2 mb-3">{c.description}</p>

              <div className="grid grid-cols-2 gap-2 text-xs text-slate-500 mb-3 border-t pt-2">
                <div className="flex items-center gap-1">
                  <MapPin className="w-3.5 h-3.5 text-slate-400" />
                  <span className="truncate">{c.incident_location}</span>
                </div>
                <div className="flex items-center gap-1">
                  <Clock className="w-3.5 h-3.5 text-slate-400" />
                  <span>{c.incident_date || t('ቀን አልተጠቀሰም', 'Date not specified', 'Guyyaan hin ibsamne')}</span>
                </div>
              </div>

              <div className="flex items-center justify-between border-t pt-2">
                <div className="text-xs">
                  <span className="text-slate-400">{t('አቅራቢ', 'Complainant', 'Iyyataa')}: </span>
                  <span className="font-medium text-slate-700">{c.complainant_name}</span>
                </div>

                {c.status === 'resolved' ? (
                  <span className="inline-flex items-center gap-1 text-xs font-semibold text-emerald-700 bg-emerald-100 px-2.5 py-1 rounded-full">
                    <CheckCircle className="w-3.5 h-3.5" />
                    {t('ተፈትቷል', 'Resolved', 'Furmaata Argatee')}
                  </span>
                ) : (
                  <button
                    onClick={() => openActionModal(c)}
                    className="px-3 py-1.5 bg-blue-800 hover:bg-blue-900 text-white rounded-lg text-xs font-medium flex items-center gap-1 shadow-sm"
                  >
                    <ShieldAlert className="w-3.5 h-3.5" />
                    {t('እርምጃ ውሰድ', 'Take Action', 'Tarkaanfii Fudhadhu')}
                  </button>
                )}
              </div>
            </div>
          ))}
        </div>
      )}

      {/* Action / Resolution Modal */}
      {actionModalOpen && selectedCase && (
        <div className="fixed inset-0 z-50 bg-slate-900/60 backdrop-blur-sm flex items-center justify-center p-4">
          <div className="bg-white rounded-2xl max-w-lg w-full max-h-[90vh] overflow-y-auto p-6 shadow-2xl space-y-4">
            <div className="flex items-center justify-between border-b pb-3">
              <div>
                <span className="text-xs font-mono text-blue-700 bg-blue-50 px-2 py-0.5 rounded">
                  {selectedCase.ticket_number}
                </span>
                <h3 className="text-lg font-bold text-slate-900 mt-1">
                  {t('የቦታው ላይ እርምጃ መመዝገቢያ', 'Field Action Recording', 'Galmee Tarkaanfii Dirree')}
                </h3>
              </div>
              <button
                onClick={() => setActionModalOpen(false)}
                className="text-slate-400 hover:text-slate-600 p-1"
              >
                <X className="w-5 h-5" />
              </button>
            </div>

            {successMessage && (
              <div className="p-3 bg-emerald-100 text-emerald-800 text-sm font-medium rounded-lg flex items-center gap-2">
                <CheckCircle className="w-5 h-5" />
                {successMessage}
              </div>
            )}

            <form onSubmit={handleActionSubmit} className="space-y-4">
              {/* Action Type Selection */}
              <div>
                <label className="block text-xs font-medium text-slate-700 mb-1">
                  {t('የተወሰደው እርምጃ ዓይነት', 'Action Type Taken', 'Gosa Tarkaanfii Fudhatame')} *
                </label>
                <div className="grid grid-cols-2 gap-2">
                  <button
                    type="button"
                    onClick={() => setActionType('warning')}
                    className={`p-2.5 text-xs font-semibold rounded-lg border text-left flex items-center gap-2 ${
                      actionType === 'warning'
                        ? 'bg-amber-50 border-amber-500 text-amber-900'
                        : 'bg-white border-slate-200 text-slate-700'
                    }`}
                  >
                    <AlertTriangle className="w-4 h-4 text-amber-600" />
                    {t('ማስጠንቀቂያ', 'Warning', 'Akeekkachiisa')}
                  </button>

                  <button
                    type="button"
                    onClick={() => setActionType('fine')}
                    className={`p-2.5 text-xs font-semibold rounded-lg border text-left flex items-center gap-2 ${
                      actionType === 'fine'
                        ? 'bg-red-50 border-red-500 text-red-900'
                        : 'bg-white border-slate-200 text-slate-700'
                    }`}
                  >
                    <DollarSign className="w-4 h-4 text-red-600" />
                    {t('ቅጣት', 'Fine', 'Adabbii')}
                  </button>

                  <button
                    type="button"
                    onClick={() => setActionType('confiscation')}
                    className={`p-2.5 text-xs font-semibold rounded-lg border text-left flex items-center gap-2 ${
                      actionType === 'confiscation'
                        ? 'bg-purple-50 border-purple-500 text-purple-900'
                        : 'bg-white border-slate-200 text-slate-700'
                    }`}
                  >
                    <Package className="w-4 h-4 text-purple-600" />
                    {t('ንብረት መውረስ', 'Confiscate Goods', 'Qabeenya Dhaaluu')}
                  </button>

                  <button
                    type="button"
                    onClick={() => setActionType('no_violation')}
                    className={`p-2.5 text-xs font-semibold rounded-lg border text-left flex items-center gap-2 ${
                      actionType === 'no_violation'
                        ? 'bg-emerald-50 border-emerald-500 text-emerald-900'
                        : 'bg-white border-slate-200 text-slate-700'
                    }`}
                  >
                    <CheckCircle className="w-4 h-4 text-emerald-600" />
                    {t('ጥሰት አልተገኘም', 'No Violation', 'Badiin Hin Argamne')}
                  </button>
                </div>
              </div>

              {/* Fine Amount if fine */}
              {actionType === 'fine' && (
                <div>
                  <label className="block text-xs font-medium text-slate-700 mb-1">
                    {t('የቅጣት መጠን (ብር)', 'Fine Amount (ETB)', 'Hamma Adabbii (Qarshii)')} *
                  </label>
                  <input
                    type="number"
                    min="0"
                    step="50"
                    required
                    value={fineAmount}
                    onChange={(e) => setFineAmount(e.target.value ? Number(e.target.value) : '')}
                    className="w-full px-3 py-2 border rounded-lg text-sm"
                    placeholder={t('ለምሳሌ: 2000', 'e.g. 2000', 'Fkn: 2000')}
                  />
                </div>
              )}

              {/* Confiscation Fields */}
              {actionType === 'confiscation' && (
                <div className="p-3.5 bg-purple-50/60 rounded-xl border border-purple-200 space-y-3">
                  <h4 className="text-xs font-bold text-purple-900 flex items-center gap-1.5">
                    <Package className="w-4 h-4 text-purple-700" />
                    {t('የተወረሰ ንብረት ዝርዝር', 'Confiscation Ledger', 'Tarree Qabeenya Dhaalamanii')}
                  </h4>

                  <div>
                    <label className="block text-xs font-medium text-slate-700 mb-1">
                      {t('የንብረቱ ገለጻ', 'Item Description', 'Ibsa Qabeenyichaa')} *
                    </label>
                    <input
                      type="text"
                      required
                      value={confiscationDesc}
                      onChange={(e) => setConfiscationDesc(e.target.value)}
                      className="w-full px-3 py-1.5 border rounded-lg text-sm bg-white"
                      placeholder={t('ለምሳሌ: 15 ጆንያ ህገ-ወጥ ሲጋራ', 'e.g. 15 bags of contraband cigarettes', 'Fkn: Saamunaa seeraan alaa boorsaa 15')}
                    />
                  </div>

                  <div className="grid grid-cols-3 gap-2">
                    <div>
                      <label className="block text-xs font-medium text-slate-700 mb-1">
                        {t('ብዛት', 'Quantity', 'Baay\'ina')} *
                      </label>
                      <input
                        type="number"
                        min="1"
                        required
                        value={confiscationQty}
                        onChange={(e) => setConfiscationQty(e.target.value ? Number(e.target.value) : '')}
                        className="w-full px-3 py-1.5 border rounded-lg text-sm bg-white"
                      />
                    </div>
                    <div>
                      <label className="block text-xs font-medium text-slate-700 mb-1">
                        {t('መለኪያ', 'Unit', 'Safartuu')}
                      </label>
                      <input
                        type="text"
                        value={confiscationUnit}
                        onChange={(e) => setConfiscationUnit(e.target.value)}
                        className="w-full px-3 py-1.5 border rounded-lg text-sm bg-white"
                      />
                    </div>
                    <div>
                      <label className="block text-xs font-medium text-slate-700 mb-1">
                        {t('ግምት (ብር)', 'Estimated Value (ETB)', 'Gatii Tilmaamaa (Qarshii)')}
                      </label>
                      <input
                        type="number"
                        min="0"
                        value={confiscationVal}
                        onChange={(e) => setConfiscationVal(e.target.value ? Number(e.target.value) : '')}
                        className="w-full px-3 py-1.5 border rounded-lg text-sm bg-white"
                        placeholder="5000"
                      />
                    </div>
                  </div>

                  <div className="grid grid-cols-2 gap-2">
                    <div>
                      <label className="block text-xs font-medium text-slate-700 mb-1">
                        {t('የደረሰኝ ቁጥር', 'Receipt Number', 'Lakkoofsa Nakkasaa')} *
                      </label>
                      <input
                        type="text"
                        required
                        value={receiptNumber}
                        onChange={(e) => setReceiptNumber(e.target.value)}
                        className="w-full px-3 py-1.5 border rounded-lg text-xs font-mono bg-white"
                      />
                    </div>
                    <div className="flex items-center gap-2 pt-5">
                      <input
                        type="checkbox"
                        id="perishable"
                        checked={isPerishable}
                        onChange={(e) => setIsPerishable(e.target.checked)}
                        className="rounded border-slate-300 text-purple-600 focus:ring-purple-500"
                      />
                      <label htmlFor="perishable" className="text-xs text-slate-700">
                        {t('የሚበላሽ', 'Perishable', 'Kan Badiisu')}
                      </label>
                    </div>
                  </div>
                </div>
              )}

              {/* Investigation / Action Notes */}
              <div>
                <label className="block text-xs font-medium text-slate-700 mb-1">
                  {t('የምርመራ እና የውሳኔ ማስታወሻ', 'Investigation and Decision Notes', 'Yaadannoo Qorannoo fi Murtii')} *
                </label>
                <textarea
                  rows={3}
                  required
                  value={investigationNotes}
                  onChange={(e) => setInvestigationNotes(e.target.value)}
                  className="w-full px-3 py-2 border rounded-lg text-sm"
                  placeholder={t(
                    'በቦታው የተከናወነውን ማጣራት እና የተሰጠውን ውሳኔ በዝርዝር ይግለጹ...',
                    'Describe on-site findings and final action taken in detail...',
                    'Qorannoo fi murtii iddootti kenname bal\'inaan ibsaa...'
                  )}
                />
              </div>

              {/* Evidence Photo */}
              <div>
                <label className="block text-xs font-medium text-slate-700 mb-1 flex items-center gap-1">
                  <Camera className="w-3.5 h-3.5 text-slate-500" />
                  {t('የማስረጃ ፎቶ (አማራጭ)', 'Evidence Photo (optional)', 'Suuraa Ragaa (filannoo)')}
                </label>
                <PhotoCapture onPhotoChange={(photo) => setCapturedPhoto(photo?.dataUrl ?? null)} />
              </div>

              {/* Action Buttons */}
              <div className="flex justify-end gap-2 border-t pt-3">
                <button
                  type="button"
                  onClick={() => setActionModalOpen(false)}
                  className="px-4 py-2 text-xs font-medium text-slate-600 hover:text-slate-800"
                >
                  {t('ይቅር', 'Cancel', 'Haqi')}
                </button>
                <button
                  type="submit"
                  disabled={submitting}
                  className="px-4 py-2 bg-blue-800 hover:bg-blue-900 text-white rounded-lg text-xs font-bold shadow-md disabled:opacity-50"
                >
                  {submitting ? t('በመመዝገብ ላይ...', 'Submitting...', 'Galmeessaa jira...') : t('ውሳኔውን መዝግብ', 'Finalize & Record Decision', 'Murtii Galmeessi')}
                </button>
              </div>
            </form>
          </div>
        </div>
      )}
    </div>
  );
};
