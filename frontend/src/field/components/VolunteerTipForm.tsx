import React, { useState } from 'react';
import { useLiveQuery } from 'dexie-react-hooks';
import { db, type OfflineVolunteerTip } from '../db';
import { useFieldAuth } from '../context/FieldAuthContext';
import { ArrowLeft, AlertTriangle, Save, Check, MapPin, Calendar } from 'lucide-react';
import { PhotoCapture, type CapturedPhoto } from './PhotoCapture';
import { useDialog } from '@/context/DialogContext';
import { useLanguage } from '@/context/LanguageContext';

interface VolunteerTipFormProps {
  onBack: () => void;
  onSuccess: () => void;
}

export const VolunteerTipForm: React.FC<VolunteerTipFormProps> = ({ onBack, onSuccess }) => {
  const { session, isOnline, triggerSync } = useFieldAuth();
  const { alert } = useDialog();
  const { locale, t } = useLanguage();

  const subCities = useLiveQuery(() => db.sub_cities.toArray(), [], []);
  const woredas = useLiveQuery(() => db.woredas.toArray(), [], []);
  const violationTypes = useLiveQuery(() => db.violation_types.toArray(), [], []);

  const [violationType, setViolationType] = useState<string>('illegal_street_and_woreda_trade');
  const [violationLocation, setViolationLocation] = useState<string>('');
  const [subCityId, setSubCityId] = useState<number>(session?.sub_city_id || 1);
  const [woredaId, setWoredaId] = useState<number>(session?.woreda_id || 1);
  const [violationDate, setViolationDate] = useState<string>(new Date().toISOString().slice(0, 10));
  const [urgencyLevel, setUrgencyLevel] = useState<OfflineVolunteerTip['urgency_level']>('medium');
  const [notes, setNotes] = useState<string>('');
  const [photo, setPhoto] = useState<CapturedPhoto | null>(null);
  const [isSubmitting, setIsSubmitting] = useState<boolean>(false);
  const [savedSuccess, setSavedSuccess] = useState<boolean>(false);

  const filteredWoredas = (woredas ?? []).filter((w) => w.sub_city_id === subCityId);

  const handleSubmit = async (e: React.FormEvent) => {
    e.preventDefault();
    if (!violationLocation.trim()) {
      await alert({
        type: 'warning',
        title: t('ቦታ ያስፈልጋል', 'Location Required', 'Bakka Barbaachisa'),
        message: t(
          'እባክዎ ትክክለኛውን ቦታ ይግለጹ።',
          'Please specify the violation location.',
          'Maaloo bakka seera cabsiin itti raawwatame ibsaa.'
        ),
      });
      return;
    }

    setIsSubmitting(true);
    try {
      const localUuid = crypto.randomUUID();
      const nowIso = new Date().toISOString();

      const newTip: OfflineVolunteerTip = {
        local_uuid: localUuid,
        violation_type: violationType,
        violation_location: violationLocation,
        sub_city_id: Number(subCityId) || 1,
        woreda_id: Number(woredaId) || 1,
        violation_date: violationDate,
        reported_date: nowIso.slice(0, 10),
        urgency_level: urgencyLevel,
        notes: notes,
        sync_status: 'pending',
        created_at: nowIso,
        last_modified_at: nowIso,
        server_version: 1,
        conflict_state: 'none',
      };

      await db.tips.add(newTip);

      if (photo) {
        await db.attachments.add({
          local_uuid: crypto.randomUUID(),
          entity_type: 'volunteer_tip',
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

      if (isOnline && session?.token) {
        triggerSync().catch(console.warn);
      }

      setTimeout(() => {
        onSuccess();
      }, 1200);
    } catch (err) {
      console.error('Failed to save tip:', err);
      await alert({
        type: 'error',
        title: t('ጥቆማውን ማስቀመጥ አልተቻለም', 'Failed to Save Tip', 'Eeruu Kuusuun Hin Danda\'amne'),
        message: t(
          'ጥቆማውን በጊዜያዊነት ማስቀመጥ አልተቻለም። እባክዎ እንደገና ይሞክሩ።',
          'Failed to record volunteer tip. Please try again.',
          'Eeruu kana galmeessuun hin danda\'amne. Maaloo irra deebi\'aa yaalaa.'
        ),
      });
    } finally {
      setIsSubmitting(false);
    }
  };

  return (
    <div className="max-w-2xl mx-auto space-y-6 pb-24">
      {/* Back CTA */}
      <div className="flex items-center justify-between">
        <button
          type="button"
          onClick={onBack}
          className="flex items-center gap-2 text-sm font-semibold text-slate-300 hover:text-white transition py-1"
        >
          <ArrowLeft className="w-4 h-4" />
          <span>ወደ ዋና ገጽ ተመለስ</span>
        </button>

        <span className="text-xs bg-amber-950/80 text-amber-400 border border-amber-700/50 px-3 py-1 rounded-full font-semibold">
          የመስክ ጥቆማ (Field Tip)
        </span>
      </div>

      <form onSubmit={handleSubmit} className="bg-slate-900 border border-slate-800 rounded-2xl p-6 shadow-2xl space-y-6">
        <div>
          <h2 className="text-xl font-bold text-white tracking-tight flex items-center gap-2">
            <AlertTriangle className="w-5 h-5 text-amber-400" />
            <span>የመስክ ጥቆማ መመዝገቢያ</span>
          </h2>
          <p className="text-xs text-slate-400 mt-1">
            በስምሪት ወቅት የተስተዋሉ የደንብ መተላለፍ ጥፋቶችን ወዲያውኑ ይመዝግቡ።
          </p>
        </div>

        {/* 1. Violation Category */}
        <div>
          <label className="block text-xs font-bold text-slate-300 mb-1.5">
            የጥፋት አይነት (Violation Type) *
          </label>
          <select
            value={violationType}
            onChange={(e) => setViolationType(e.target.value)}
            className="w-full bg-slate-800 border border-slate-700 text-white rounded-xl px-3.5 py-2.5 text-sm focus:outline-none focus:border-amber-500"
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
                <option value="land_invasion">መሬት ወረራ</option>
                <option value="disturbance_activity">አዋኪ ድርጊት</option>
              </>
            )}
          </select>
        </div>

        {/* 2. Sub-City & Woreda */}
        <div className="grid grid-cols-1 sm:grid-cols-2 gap-4">
          <div>
            <label className="block text-xs font-bold text-slate-300 mb-1.5 flex items-center gap-1.5">
              <MapPin className="w-3.5 h-3.5 text-amber-400" />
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
              className="w-full bg-slate-800 border border-slate-700 text-white rounded-xl px-3.5 py-2.5 text-sm focus:outline-none focus:border-amber-500"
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
              className="w-full bg-slate-800 border border-slate-700 text-white rounded-xl px-3.5 py-2.5 text-sm focus:outline-none focus:border-amber-500"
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

        {/* 3. Specific Location & Date */}
        <div className="grid grid-cols-1 sm:grid-cols-2 gap-4">
          <div>
            <label className="block text-xs font-bold text-slate-300 mb-1.5">
              ትክክለኛ ቦታ / መለያ (Specific Location) *
            </label>
            <input
              type="text"
              placeholder="ምሳሌ: መርካቶ ሸማ ተራ ህንጻ ፊትለፊት"
              value={violationLocation}
              onChange={(e) => setViolationLocation(e.target.value)}
              className="w-full bg-slate-800 border border-slate-700 text-white rounded-xl px-3.5 py-2.5 text-sm focus:outline-none focus:border-amber-500"
              required
            />
          </div>

          <div>
            <label className="block text-xs font-bold text-slate-300 mb-1.5 flex items-center gap-1.5">
              <Calendar className="w-3.5 h-3.5 text-amber-400" />
              <span>ቀን (Date) *</span>
            </label>
            <input
              type="date"
              value={violationDate}
              onChange={(e) => setViolationDate(e.target.value)}
              className="w-full bg-slate-800 border border-slate-700 text-white rounded-xl px-3.5 py-2 text-sm focus:outline-none focus:border-amber-500"
              required
            />
          </div>
        </div>

        {/* 4. Urgency Level */}
        <div>
          <label className="block text-xs font-bold uppercase text-slate-300 mb-2">
            አስቸኳይነት ደረጃ (Urgency Level)
          </label>
          <div className="grid grid-cols-4 gap-2">
            {[
              { id: 'low', label: 'ዝቅተኛ', color: 'border-slate-600 text-slate-300' },
              { id: 'medium', label: 'መካከለኛ', color: 'border-blue-500 text-blue-300' },
              { id: 'high', label: 'ከፍተኛ', color: 'border-amber-500 text-amber-300' },
              { id: 'immediate', label: 'አፋጣኝ!', color: 'border-red-500 text-red-300' },
            ].map((urg) => {
              const isSelected = urgencyLevel === urg.id;
              return (
                <button
                  key={urg.id}
                  type="button"
                  onClick={() => setUrgencyLevel(urg.id as OfflineVolunteerTip['urgency_level'])}
                  className={`py-2 px-3 rounded-xl border text-xs font-bold transition-all text-center ${
                    isSelected
                      ? 'bg-amber-600/30 border-amber-400 text-white shadow-md'
                      : 'bg-slate-800/60 border-slate-700/80 text-slate-400 hover:bg-slate-800'
                  }`}
                >
                  {urg.label}
                </button>
              );
            })}
          </div>
        </div>

        {/* 5. Photo Evidence (Offline-First Camera & Gallery) */}
        <PhotoCapture
          label="የፎቶ ማስረጃ (Photo Evidence)"
          onPhotoChange={setPhoto}
        />

        {/* 6. Notes */}
        <div>
          <label className="block text-xs font-bold text-slate-300 mb-1.5">
            ተጨማሪ መግለጫ / ዝርዝር ሁኔታ (Notes & Details)
          </label>
          <textarea
            rows={3}
            placeholder="የጥፋተኛው ገለፃ፣ የተሽከርካሪ ታርጋ ቁጥር፣ የይዞታ ሁኔታ..."
            value={notes}
            onChange={(e) => setNotes(e.target.value)}
            className="w-full bg-slate-800 border border-slate-700 text-white rounded-xl p-3 text-sm focus:outline-none focus:border-amber-500 placeholder-slate-500"
          ></textarea>
        </div>

        {/* Submit */}
        <div className="pt-2">
          {savedSuccess ? (
            <div className="w-full py-3.5 bg-emerald-600 text-white font-bold rounded-xl flex items-center justify-center gap-2 animate-bounce">
              <Check className="w-5 h-5" />
              <span>ጥቆማው በስኬት ተመዝግቧል!</span>
            </div>
          ) : (
            <button
              type="submit"
              disabled={isSubmitting}
              className="w-full py-4 bg-amber-600 hover:bg-amber-500 active:scale-[0.99] text-white text-base font-bold rounded-xl shadow-lg shadow-amber-950 flex items-center justify-center gap-2 transition"
            >
              <Save className="w-5 h-5" />
              <span>{isSubmitting ? 'በመመዝገብ ላይ...' : 'ጥቆማውን አስቀምጥ (Save Tip)'}</span>
            </button>
          )}
        </div>
      </form>
    </div>
  );
};
