import React, { useState } from 'react';
import { useLiveQuery } from 'dexie-react-hooks';
import { db, type OfflineEngagement } from '../db';
import { useFieldAuth } from '../context/FieldAuthContext';
import { 
  ArrowLeft, 
  Home, 
  Coffee, 
  Building2, 
  ShoppingBag, 
  Save, 
  Check, 
  Plus, 
  Minus,
  MapPin,
  Calendar
} from 'lucide-react';
import { PhotoCapture, type CapturedPhoto } from './PhotoCapture';
import { useDialog } from '@/context/DialogContext';
import { useLanguage } from '@/context/LanguageContext';

interface EngagementFormProps {
  onBack: () => void;
  onSuccess: () => void;
}

export const EngagementForm: React.FC<EngagementFormProps> = ({ onBack, onSuccess }) => {
  const { session, isOnline, triggerSync } = useFieldAuth();
  const { alert } = useDialog();
  const { locale, t } = useLanguage();

  const SUB_CITY_EN: Record<number, string> = {
    1: 'Addis Ketema',
    2: 'Akaky Kaliti',
    3: 'Arada',
    4: 'Bole',
    5: 'Gullele',
    6: 'Kirkos',
    7: 'Kolfe Keranio',
    8: 'Lideta',
    9: 'Nifas Silk-Lafto',
    10: 'Yeka',
    11: 'Lemi Kura',
  };

  const getViolationTypeLabel = (key: string, fallback: string) => {
    switch (key) {
      case 'illegal_street_and_woreda_trade':
        return t('ህገ-ወጥ ጎዳና ንግድ እና የወረዳ ንግድ', 'Illegal Street and Woreda Trade', 'Daldala Daandii Seeraan Alaa');
      case 'illegal_construction':
        return t('ህገወጥ ግንባታ', 'Illegal Construction', 'Ijaarsa Seeraan Alaa');
      case 'illegal_waste_handling_and_disposal':
        return t('ህገ-ወጥ ደረቅና ፈሳሽ ቆሻሻ አወጋገድ', 'Illegal Waste Disposal', 'Gatinsa Kosii Seeraan Alaa');
      case 'disturbance_activity':
        return t('አዋኪ ድርጊት', 'Nuisance Activity', 'Gochoota Jeequmsaa');
      default:
        return fallback;
    }
  };

  // Load master data from Dexie
  const campaigns = useLiveQuery(() => db.campaigns.toArray(), [], []);
  const subCities = useLiveQuery(() => db.sub_cities.toArray(), [], []);
  const woredas = useLiveQuery(() => db.woredas.toArray(), [], []);
  const violationTypes = useLiveQuery(() => db.violation_types.toArray(), [], []);

  // Form State
  const [engagementType, setEngagementType] = useState<OfflineEngagement['engagement_type']>('house_to_house');
  const [campaignId, setCampaignId] = useState<number>(campaigns?.[0]?.id || 1);
  const [subCityId, setSubCityId] = useState<number>(session?.sub_city_id || 1);
  const [woredaId, setWoredaId] = useState<number>(session?.woreda_id || 1);
  const [violationType, setViolationType] = useState<string>('illegal_street_and_woreda_trade');
  const [sessionDatetime, setSessionDatetime] = useState<string>(
    new Date().toISOString().slice(0, 16)
  );
  const [headcount, setHeadcount] = useState<number>(5);
  const [orgMale, setOrgMale] = useState<number>(0);
  const [orgFemale, setOrgFemale] = useState<number>(0);
  const [specificLocation, setSpecificLocation] = useState<string>('');
  const [notes, setNotes] = useState<string>('');
  const [photo, setPhoto] = useState<CapturedPhoto | null>(null);
  const [isSubmitting, setIsSubmitting] = useState<boolean>(false);
  const [savedSuccess, setSavedSuccess] = useState<boolean>(false);

  // Filtered woredas by sub city
  const filteredWoredas = (woredas ?? []).filter((w) => w.sub_city_id === subCityId);

  const handleHeadcountAdjust = (delta: number) => {
    setHeadcount((prev) => Math.max(1, prev + delta));
  };

  const handleSubmit = async (e: React.FormEvent) => {
    e.preventDefault();
    setIsSubmitting(true);

    try {
      const localUuid = crypto.randomUUID();
      const nowIso = new Date().toISOString();
      const newEngagement: OfflineEngagement = {
        local_uuid: localUuid,
        campaign_id: Number(campaignId) || (campaigns?.[0]?.id ?? 1),
        engagement_type: engagementType,
        sub_city_id: Number(subCityId) || 1,
        woreda_id: Number(woredaId) || 1,
        violation_type: violationType,
        session_datetime: new Date(sessionDatetime).toISOString(),
        headcount: engagementType === 'organization' ? (orgMale + orgFemale) : headcount,
        org_headcount_male: engagementType === 'organization' ? orgMale : undefined,
        org_headcount_female: engagementType === 'organization' ? orgFemale : undefined,
        specific_location: specificLocation,
        notes: notes,
        sync_status: 'pending',
        created_at: nowIso,
        last_modified_at: nowIso,
        server_version: 1,
        conflict_state: 'none',
      };

      // Save into local IndexedDB
      await db.engagements.add(newEngagement);

      if (photo) {
        await db.attachments.add({
          local_uuid: crypto.randomUUID(),
          entity_type: 'awareness_engagement',
          entity_uuid: localUuid,
          blob_data: photo.dataUrl,
          mime_type: photo.mimeType,
          file_name: photo.fileName,
          file_size: photo.fileSize,
          caption: photo.caption,
          sync_status: 'pending',
          created_at: nowIso,
        });
      }

      setSavedSuccess(true);

      // Background sync if online
      if (isOnline && session?.token) {
        triggerSync().catch((err) => console.warn('Background sync failed:', err));
      }

      setTimeout(() => {
        onSuccess();
      }, 1200);
    } catch (err) {
      console.error('Failed to save engagement:', err);
      await alert({
        type: 'error',
        title: t('ምዝገባው አልተሳካም', 'Save Failed', 'Galmeessuun Hin Milkoofne'),
        message: t(
          'መረጃውን ማስቀመጥ አልተቻለም። እባክዎ እንደገና ይሞክሩ።',
          'Failed to save record. Please try again.',
          'Galmee kana kuusuun hin danda\'amne. Maaloo irra deebi\'aa yaalaa.'
        ),
      });
    } finally {
      setIsSubmitting(false);
    }
  };

  return (
    <div className="max-w-2xl mx-auto space-y-6 pb-24">
      {/* Header Bar */}
      <div className="flex items-center justify-between">
        <button
          type="button"
          onClick={onBack}
          className="flex items-center gap-2 text-sm font-semibold text-slate-300 hover:text-white transition py-1"
        >
          <ArrowLeft className="w-4 h-4" />
          <span>ወደ ዋና ገጽ ተመለስ</span>
        </button>

        <span className="text-xs bg-emerald-950/80 text-emerald-400 border border-emerald-700/50 px-3 py-1 rounded-full font-semibold">
          የመስክ ቅጽ (Field Log)
        </span>
      </div>

      <form onSubmit={handleSubmit} className="bg-slate-900 border border-slate-800 rounded-2xl p-6 shadow-2xl space-y-6">
        <div>
          <h2 className="text-xl font-bold text-white tracking-tight">የግንዛቤ ማስጨበጫ ዘመቻ መዝግብ</h2>
          <p className="text-xs text-slate-400 mt-1">
            ህብረተሰቡን በማወያየትና ግንዛቤ በመፍጠር የተከናወኑ የመስክ ስራዎችን እዚህ ይመዝግቡ።
          </p>
        </div>

        {/* 1. Engagement Strategy Mode Picker */}
        <div>
          <label className="block text-xs font-bold uppercase text-slate-300 mb-2">
            የግንዛቤ ስልት አይነት (Strategy Type) *
          </label>
          <div className="grid grid-cols-2 sm:grid-cols-4 gap-2">
            {[
              { id: 'house_to_house', label: 'ቤት ለቤት', icon: Home },
              { id: 'coffee_ceremony', label: 'ቡና ጠጡ', icon: Coffee },
              { id: 'organization', label: 'በአደረጃጀት', icon: Building2 },
              { id: 'street_market', label: 'የጎዳና/ገበያ', icon: ShoppingBag },
            ].map((mode) => {
              const Icon = mode.icon;
              const isSelected = engagementType === mode.id;
              return (
                <button
                  key={mode.id}
                  type="button"
                  onClick={() => setEngagementType(mode.id as OfflineEngagement['engagement_type'])}
                  className={`flex flex-col items-center justify-center p-3 rounded-xl border text-center transition-all ${
                    isSelected
                      ? 'bg-emerald-600/30 border-emerald-400 text-white shadow-md'
                      : 'bg-slate-800/60 border-slate-700/80 text-slate-400 hover:bg-slate-800 hover:text-slate-200'
                  }`}
                >
                  <Icon className={`w-5 h-5 mb-1.5 ${isSelected ? 'text-emerald-400' : 'text-slate-400'}`} />
                  <span className="text-xs font-semibold">{mode.label}</span>
                </button>
              );
            })}
          </div>
        </div>

        {/* 2. Target Campaign & Violation Category */}
        <div className="grid grid-cols-1 sm:grid-cols-2 gap-4">
          <div>
            <label className="block text-xs font-bold text-slate-300 mb-1.5">
              የዘመቻው ርዕስ (Campaign) *
            </label>
            <select
              value={campaignId}
              onChange={(e) => setCampaignId(Number(e.target.value))}
              className="w-full bg-slate-800 border border-slate-700 text-white rounded-xl px-3.5 py-2.5 text-sm focus:outline-none focus:border-emerald-500"
            >
              {campaigns && campaigns.length > 0 ? (
                campaigns.map((c) => (
                  <option key={c.id} value={c.id}>
                    {c.name_am}
                  </option>
                ))
              ) : (
                <option value={1}>መደበኛ የግንዛቤ ዘመቻ (General Awareness)</option>
              )}
            </select>
          </div>

          <div>
            <label className="block text-xs font-bold text-slate-300 mb-1.5">
              የጥፋት ዘርፍ (Violation Category) *
            </label>
            <select
              value={violationType}
              onChange={(e) => setViolationType(e.target.value)}
              className="w-full bg-slate-800 border border-slate-700 text-white rounded-xl px-3.5 py-2.5 text-sm focus:outline-none focus:border-emerald-500"
            >
              {violationTypes && violationTypes.length > 0 ? (
                violationTypes.map((v) => (
                  <option key={v.key} value={v.key}>
                    {v.label}
                  </option>
                ))
              ) : (
                <>
                  <option value="illegal_street_and_woreda_trade">ህገ-ወጥ ጎዳና ንግድ እና የወረዳ ንግድ</option>
                  <option value="illegal_construction">ህገወጥ ግንባታ</option>
                  <option value="illegal_waste_handling_and_disposal">ህገ-ወጥ ደረቅና ፈሳሽ ቆሻሻ አወጋገድ</option>
                  <option value="disturbance_activity">አዋኪ ድርጊት</option>
                </>
              )}
            </select>
          </div>
        </div>

        {/* 3. Sub-City & Woreda Location */}
        <div className="grid grid-cols-1 sm:grid-cols-2 gap-4">
          <div>
            <label className="block text-xs font-bold text-slate-300 mb-1.5 flex items-center gap-1.5">
              <MapPin className="w-3.5 h-3.5 text-emerald-400" />
              <span>ክፍለ ከተማ (Sub-City) *</span>
            </label>
            <select
              value={subCityId}
              onChange={(e) => {
                const sc = Number(e.target.value);
                setSubCityId(sc);
                const firstWoreda = (woredas ?? []).find((w) => w.sub_city_id === sc);
                if (firstWoreda) setWoredaId(firstWoreda.id);
              }}
              className="w-full bg-slate-800 border border-slate-700 text-white rounded-xl px-3.5 py-2.5 text-sm focus:outline-none focus:border-emerald-500"
            >
              {subCities && subCities.length > 0 ? (
                subCities.map((sc) => (
                  <option key={sc.id} value={sc.id}>
                    {sc.name_am}
                  </option>
                ))
              ) : (
                <option value={1}>አዲስ ከተማ (Addis Ketema)</option>
              )}
            </select>
          </div>

          <div>
            <label className="block text-xs font-bold text-slate-300 mb-1.5 flex items-center gap-1.5">
              <MapPin className="w-3.5 h-3.5 text-amber-400" />
              <span>ወረዳ (Woreda) *</span>
            </label>
            <select
              value={woredaId}
              onChange={(e) => setWoredaId(Number(e.target.value))}
              className="w-full bg-slate-800 border border-slate-700 text-white rounded-xl px-3.5 py-2.5 text-sm focus:outline-none focus:border-emerald-500"
            >
              {filteredWoredas.length > 0 ? (
                filteredWoredas.map((w) => (
                  <option key={w.id} value={w.id}>
                    {w.name_am}
                  </option>
                ))
              ) : (
                <option value={1}>ወረዳ 01</option>
              )}
            </select>
          </div>
        </div>

        {/* 4. Session Datetime & Specific Place */}
        <div className="grid grid-cols-1 sm:grid-cols-2 gap-4">
          <div>
            <label className="block text-xs font-bold text-slate-300 mb-1.5 flex items-center gap-1.5">
              <Calendar className="w-3.5 h-3.5 text-emerald-400" />
              <span>ቀንና ሰዓት (Date & Time) *</span>
            </label>
            <input
              type="datetime-local"
              value={sessionDatetime}
              onChange={(e) => setSessionDatetime(e.target.value)}
              className="w-full bg-slate-800 border border-slate-700 text-white rounded-xl px-3.5 py-2 text-sm focus:outline-none focus:border-emerald-500"
              required
            />
          </div>

          <div>
            <label className="block text-xs font-bold text-slate-300 mb-1.5">
              ልዩ ቦታ / ሰፈር (Specific Place)
            </label>
            <input
              type="text"
              placeholder="ምሳሌ: አውቶቡስ ተራ አደባባይ አካባቢ"
              value={specificLocation}
              onChange={(e) => setSpecificLocation(e.target.value)}
              className="w-full bg-slate-800 border border-slate-700 text-white rounded-xl px-3.5 py-2 text-sm focus:outline-none focus:border-emerald-500"
            />
          </div>
        </div>

        {/* 5. Headcount / Attendees Stepper */}
        {engagementType === 'organization' ? (
          <div className="p-4 bg-slate-800/60 rounded-xl border border-slate-700/60 space-y-3">
            <h4 className="text-xs font-bold uppercase text-slate-300">የተሳታፊዎች ቁጥር (Organization Breakdown)</h4>
            <div className="grid grid-cols-2 gap-4">
              <div>
                <label className="block text-xs text-slate-400 mb-1">ወንድ (Male)</label>
                <input
                  type="number"
                  min="0"
                  value={orgMale}
                  onChange={(e) => setOrgMale(Number(e.target.value))}
                  className="w-full bg-slate-900 border border-slate-700 text-white rounded-lg p-2 text-sm"
                />
              </div>
              <div>
                <label className="block text-xs text-slate-400 mb-1">ሴት (Female)</label>
                <input
                  type="number"
                  min="0"
                  value={orgFemale}
                  onChange={(e) => setOrgFemale(Number(e.target.value))}
                  className="w-full bg-slate-900 border border-slate-700 text-white rounded-lg p-2 text-sm"
                />
              </div>
            </div>
            <p className="text-right text-xs font-semibold text-emerald-300">
              ድምር: {orgMale + orgFemale} ተሳታፊዎች
            </p>
          </div>
        ) : (
          <div className="p-4 bg-slate-800/60 rounded-xl border border-slate-700/60">
            <div className="flex items-center justify-between mb-3">
              <span className="text-xs font-bold uppercase text-slate-300">የተሳተፉ ዜጎች ብዛት (Headcount)</span>
              <span className="text-xl font-bold text-emerald-300">{headcount} ዜጎች</span>
            </div>

            <div className="flex items-center gap-2">
              <button
                type="button"
                onClick={() => handleHeadcountAdjust(-1)}
                className="p-3 rounded-xl bg-slate-700 hover:bg-slate-600 text-white font-bold transition"
              >
                <Minus className="w-5 h-5" />
              </button>

              <input
                type="number"
                min="1"
                value={headcount}
                onChange={(e) => setHeadcount(Math.max(1, Number(e.target.value)))}
                className="flex-1 bg-slate-900 border border-slate-700 text-white text-center font-bold text-lg rounded-xl py-2 focus:outline-none focus:border-emerald-500"
              />

              <button
                type="button"
                onClick={() => handleHeadcountAdjust(1)}
                className="p-3 rounded-xl bg-slate-700 hover:bg-slate-600 text-white font-bold transition"
              >
                <Plus className="w-5 h-5" />
              </button>

              <button
                type="button"
                onClick={() => handleHeadcountAdjust(5)}
                className="px-3 py-3 rounded-xl bg-emerald-800/60 hover:bg-emerald-700 text-emerald-200 text-xs font-bold transition"
              >
                +5
              </button>
              <button
                type="button"
                onClick={() => handleHeadcountAdjust(10)}
                className="px-3 py-3 rounded-xl bg-emerald-800/60 hover:bg-emerald-700 text-emerald-200 text-xs font-bold transition"
              >
                +10
              </button>
            </div>
          </div>
        )}

        {/* 6. Photo Evidence */}
        <PhotoCapture
          label="የክንውን ፎቶ ማስረጃ (Session Photo Evidence)"
          onPhotoChange={setPhoto}
        />

        {/* 7. Notes */}
        <div>
          <label className="block text-xs font-bold text-slate-300 mb-1.5">
            የውይይቱ ዋና ዋና ነጥቦች (Discussion Notes)
          </label>
          <textarea
            rows={3}
            placeholder="በውይይቱ ወቅት የተነሱ አስተያየቶች፣ የተሰጡ ምክሮች..."
            value={notes}
            onChange={(e) => setNotes(e.target.value)}
            className="w-full bg-slate-800 border border-slate-700 text-white rounded-xl p-3 text-sm focus:outline-none focus:border-emerald-500 placeholder-slate-500"
          ></textarea>
        </div>

        {/* Action Buttons */}
        <div className="pt-2">
          {savedSuccess ? (
            <div className="w-full py-3.5 bg-emerald-600 text-white font-bold rounded-xl flex items-center justify-center gap-2 animate-bounce">
              <Check className="w-5 h-5" />
              <span>በስኬት ተመዝግቧል! (Saved Locally)</span>
            </div>
          ) : (
            <button
              type="submit"
              disabled={isSubmitting}
              className="w-full py-4 bg-emerald-600 hover:bg-emerald-500 active:scale-[0.99] text-white text-base font-bold rounded-xl shadow-lg shadow-emerald-950 flex items-center justify-center gap-2 transition"
            >
              <Save className="w-5 h-5" />
              <span>{isSubmitting ? 'በመመዝገብ ላይ...' : 'ምዝገባውን አጠናቅቅ (Save Engagement)'}</span>
            </button>
          )}
        </div>
      </form>
    </div>
  );
};
