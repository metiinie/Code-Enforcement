'use client';

import React, { useState, useEffect } from 'react';
import Link from 'next/link';
import {
  portalApi,
  type PortalMetadata,
  type Woreda,
  type TipSubmissionRequest,
  ApiError,
  Button,
  Input,
  Textarea,
  Select,
  FileUploader,
  Alert,
  Modal,
} from '@icams/shared';
import { useLanguage } from '@/context/LanguageContext';
import { useDialog } from '@/context/DialogContext';

export default function NewTipPage() {
  const { t } = useLanguage();
  const { alert } = useDialog();
  const [metadata, setMetadata] = useState<PortalMetadata | null>(null);
  const [selectedSubCityId, setSelectedSubCityId] = useState<string>('');
  const [availableWoredas, setAvailableWoredas] = useState<Woreda[]>([]);

  // Tip form state
  const [tipType, setTipType] = useState('');
  const [subCityName, setSubCityName] = useState('');
  const [woredaName, setWoredaName] = useState('');
  const [location, setLocation] = useState('');
  const [description, setDescription] = useState('');
  const [urgencyLevel, setUrgencyLevel] = useState<'low' | 'medium' | 'high' | 'immediate'>('medium');
  const [isAnonymous, setIsAnonymous] = useState(true);
  const [reporterName, setReporterName] = useState('');
  const [reporterPhone, setReporterPhone] = useState('');
  const [reporterEmail, setReporterEmail] = useState('');
  const [evidenceFiles, setEvidenceFiles] = useState<File[]>([]);

  // Submission state
  const [isSubmitting, setIsSubmitting] = useState(false);
  const [fieldErrors, setFieldErrors] = useState<Record<string, string>>({});
  const [generalError, setGeneralError] = useState<string | null>(null);
  const [secretToken, setSecretToken] = useState<string | null>(null);
  const [tipNumber, setTipNumber] = useState<string | null>(null);

  useEffect(() => {
    async function loadTaxonomy() {
      try {
        const res = await portalApi.getMetadata();
        if (res.data) {
          setMetadata(res.data);
        }
      } catch (err) {
        console.error('Failed to load taxonomy', err);
      }
    }
    loadTaxonomy();
  }, []);

  const handleSubCityChange = (subCityId: string) => {
    setSelectedSubCityId(subCityId);
    if (!metadata?.sub_cities) return;
    const found = metadata.sub_cities.find((s) => String(s.id) === subCityId);
    setSubCityName(found?.name_en || '');
    setAvailableWoredas(found?.woredas || []);
  };

  const handleSubmit = async (e: React.FormEvent) => {
    e.preventDefault();
    setIsSubmitting(true);
    setFieldErrors({});
    setGeneralError(null);

    const payload: TipSubmissionRequest = {
      tip_type: tipType,
      location: location,
      description: description,
      sub_city: subCityName || undefined,
      woreda: woredaName || undefined,
      urgency_level: urgencyLevel,
      is_anonymous: isAnonymous,
      reporter_name: !isAnonymous ? reporterName : undefined,
      reporter_phone: !isAnonymous ? reporterPhone : undefined,
      reporter_email: !isAnonymous ? reporterEmail : undefined,
    };

    try {
      const res = await portalApi.submitTip(payload, evidenceFiles);
      if (res.data) {
        setTipNumber(res.data.tip_number || null);
        setSecretToken(res.data.tracking_token || null);
      }
    } catch (err) {
      if (err instanceof ApiError) {
        if (err.isValidationError) {
          const mapped: Record<string, string> = {};
          Object.entries(err.errors).forEach(([field, msgs]) => {
            if (msgs.length > 0) mapped[field] = msgs[0] || '';
          });
          setFieldErrors(mapped);
          setGeneralError('እባክዎ የተሳሳቱትን መስኮች ያርሙ። (Please correct the errors)');
        } else {
          setGeneralError(err.message);
        }
      } else {
        setGeneralError('ጥቆማውን ማስገባት አልተቻለም። እባክዎ እንደገና ይሞክሩ።');
      }
    } finally {
      setIsSubmitting(false);
    }
  };

  return (
    <div className="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 py-12 text-left">
      <div className="space-y-3 mb-10 text-center sm:text-left border-b border-neutral-200 pb-6">
        <div className="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-accent-100 text-accent-950 text-xs font-bold">
          <span className="w-2 h-2 rounded-full bg-accent-500 animate-ping" />
          100% ሚስጥራዊ እና ደህንነቱ የተጠበቀ የጥቆማ መስጫ
        </div>
        <h1 className="text-3xl sm:text-4xl font-extrabold text-primary-950 font-ethiopic">
          የህገ-ወጥ ድርጊት ሚስጥራዊ ጥቆማ ማቅረቢያ
        </h1>
        <p className="text-sm text-neutral-600">
          Report municipal violations safely and anonymously. No personal tracking or identity logs are kept.
        </p>
      </div>

      {generalError && (
        <div className="mb-8">
          <Alert type="error" title="ስህተት / Error" onDismiss={() => setGeneralError(null)}>
            {generalError}
          </Alert>
        </div>
      )}

      <form onSubmit={handleSubmit} className="space-y-8 bg-white p-6 sm:p-10 rounded-2xl border border-neutral-200 shadow-sm border-t-4 border-t-accent-500">
        {/* Section 1: Violation Category & Urgency */}
        <div>
          <h3 className="text-base font-bold text-neutral-900 border-l-4 border-accent-500 pl-3 mb-4">
            1. የጥቆማው አይነትና አጣዳፊነት / Tip Classification
          </h3>

          <div className="grid grid-cols-1 sm:grid-cols-2 gap-5">
            <Select
              label="የደንብ ጥሰት ዘርፍ / Violation Category"
              isRequired
              value={tipType}
              onChange={(e) => setTipType(e.target.value)}
              placeholder="ዘርፍ ይምረጡ / Select Category"
              error={fieldErrors['tip_type']}
              options={
                metadata?.tip_types?.map((tt) => ({
                  value: tt.key || '',
                  label: tt.label_en || '',
                  labelAm: tt.label_am || '',
                })) || [
                  { value: 'illegal_land_invasion', label: 'Land Encroachment', labelAm: 'የመሬት ወረራ' },
                  { value: 'illegal_construction', label: 'Illegal Construction', labelAm: 'ህገ-ወጥ ግንባታ' },
                  { value: 'illegal_waste_disposal', label: 'Waste Disposal', labelAm: 'ህገ-ወጥ ቆሻሻ ማስወገድ' },
                  { value: 'road_safety', label: 'Road Safety Obstruction', labelAm: 'የመንገድ ደህንነት እገዳ' },
                  { value: 'illegal_trade', label: 'Illegal Trade', labelAm: 'ህገ-ወጥ ንግድ' },
                  { value: 'disturbing_acts', label: 'Disturbing Acts / Noise', labelAm: 'የህዝብ ሰላም ማወክ' },
                ]
              }
            />

            <Select
              label="የክስተቱ አጣዳፊነት ደረጃ / Urgency Level"
              isRequired
              value={urgencyLevel}
              onChange={(e) => setUrgencyLevel(e.target.value as any)}
              options={[
                { value: 'low', label: 'Low (መደበኛ)' },
                { value: 'medium', label: 'Medium (መካከለኛ)' },
                { value: 'high', label: 'High (ከፍተኛ - አስቸኳይ)' },
                { value: 'immediate', label: 'Immediate / Urgent (አፋጣኝ ጣልቃ ገብነት)' },
              ]}
            />
          </div>
        </div>

        <hr className="border-neutral-100" />

        {/* Section 2: Location */}
        <div>
          <h3 className="text-base font-bold text-neutral-900 border-l-4 border-accent-500 pl-3 mb-4">
            2. የክስተቱ ቦታ / Incident Location
          </h3>

          <div className="grid grid-cols-1 sm:grid-cols-3 gap-5">
            <Select
              label="ክፍለ ከተማ / Sub-City"
              value={selectedSubCityId}
              onChange={(e) => handleSubCityChange(e.target.value)}
              placeholder="ክፍለ ከተማ ይምረጡ"
              options={
                metadata?.sub_cities?.map((sc) => ({
                  value: sc.id || 0,
                  label: sc.name_en || '',
                  labelAm: sc.name_am || '',
                })) || []
              }
            />

            <Select
              label="ወረዳ / Woreda"
              disabled={!selectedSubCityId || availableWoredas.length === 0}
              placeholder={selectedSubCityId ? 'ወረዳ ይምረጡ' : 'መጀመሪያ ክፍለ ከተማ ይምረጡ'}
              value={woredaName}
              onChange={(e) => setWoredaName(e.target.value)}
              options={availableWoredas.map((w) => ({
                value: w.name_en || '',
                label: w.name_en || '',
                labelAm: w.name_am || '',
              }))}
            />

            <Input
              label="ዝርዝር ቦታ ወይም መለያ ምልክት / Specific Landmark"
              isRequired
              value={location}
              onChange={(e) => setLocation(e.target.value)}
              placeholder="e.g. ገርጂ መብራት ኃይል ጀርባ፣ ብሎክ 4"
              error={fieldErrors['location']}
            />
          </div>
        </div>

        <hr className="border-neutral-100" />

        {/* Section 3: Detailed Description */}
        <div>
          <h3 className="text-base font-bold text-neutral-900 border-l-4 border-accent-500 pl-3 mb-4">
            3. የጥቆማው ዝርዝር መረጃ / Tip Description
          </h3>

          <Textarea
            label="ዝርዝር መግለጫ / Detailed Narrative"
            isRequired
            rows={5}
            value={description}
            onChange={(e) => setDescription(e.target.value)}
            placeholder="የተፈጸመውን ወይም እየተፈጸመ ያለውን ድርጊት፣ ሰዓቱን፣ የተሳተፉ ሰዎችን፣ ተሽከርካሪዎችን ታርጋ ወዘተ በዝርዝር ይግለጹ..."
            error={fieldErrors['description']}
          />
        </div>

        <hr className="border-neutral-100" />

        {/* Section 4: Photo Evidence */}
        <div>
          <h3 className="text-base font-bold text-neutral-900 border-l-4 border-accent-500 pl-3 mb-4">
            4. የማስረጃ ፎቶዎች / Photo Evidence (Optional)
          </h3>

          <FileUploader
            files={evidenceFiles}
            onChange={(files) => setEvidenceFiles(files)}
            maxFiles={5}
            maxSizeMb={10}
            helperText="Upload photos or videos of the violation if safely available"
          />
        </div>

        <hr className="border-neutral-100" />

        {/* Section 5: Anonymity Options */}
        <div>
          <div className="flex items-center justify-between pb-3">
            <h3 className="text-base font-bold text-neutral-900 border-l-4 border-accent-500 pl-3">
              5. ማንነትና ሚስጥራዊነት / Identity Privacy
            </h3>

            <div className="flex items-center gap-2">
              <input
                type="checkbox"
                id="anon-toggle"
                checked={isAnonymous}
                onChange={(e) => setIsAnonymous(e.target.checked)}
                className="w-4 h-4 text-accent-600 rounded border-neutral-300 focus:ring-accent-500"
              />
              <label htmlFor="anon-toggle" className="text-xs font-semibold text-neutral-800 select-none cursor-pointer">
                100% ማንነቴ እንዳይገለጽ (Strictly Anonymous)
              </label>
            </div>
          </div>

          {!isAnonymous && (
            <div className="grid grid-cols-1 sm:grid-cols-3 gap-5 pt-3 animate-in fade-in duration-200">
              <Input
                label="ስም / Name (Optional)"
                value={reporterName}
                onChange={(e) => setReporterName(e.target.value)}
                placeholder="Abebe"
              />
              <Input
                label="ስልክ ቁጥር / Phone"
                value={reporterPhone}
                onChange={(e) => setReporterPhone(e.target.value)}
                placeholder="0911000000"
              />
              <Input
                label="ኢሜይል / Email"
                type="email"
                value={reporterEmail}
                onChange={(e) => setReporterEmail(e.target.value)}
                placeholder="name@example.com"
              />
            </div>
          )}
        </div>

        {/* Submit Button */}
        <div className="pt-4 flex flex-col sm:flex-row items-center justify-between gap-4">
          <p className="text-xs text-neutral-500">
            ጥቆማዎን ሲልኩ ሚስጥራዊ የክትትል ኮድ ይሰጥዎታል። ኮዱን ይያዙት።
          </p>

          <Button
            type="submit"
            variant="accent"
            size="lg"
            isLoading={isSubmitting}
            className="w-full sm:w-auto px-8"
          >
            ጥቆማውን ላክ / Submit Tip
          </Button>
        </div>
      </form>

      {/* Secret Token Success Modal */}
      {secretToken && (
        <Modal
          isOpen={Boolean(secretToken)}
          onClose={() => setSecretToken(null)}
          title="ጥቆማዎ በተሳካ ሁኔታ ደርሷል!"
          titleAm="Tip Submitted Anonymously"
          size="md"
        >
          <div className="text-center space-y-4 py-3">
            <div className="w-16 h-16 rounded-full bg-accent-100 text-accent-700 mx-auto flex items-center justify-center">
              <svg className="w-8 h-8" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z" />
              </svg>
            </div>

            <div>
              <span className="text-xs text-neutral-500 uppercase tracking-wider block">
                የጥቆማ መለያ ቁጥር / Tip Number
              </span>
              <span className="text-lg font-bold text-neutral-800 font-mono">
                {tipNumber || 'TIP-RECORDED'}
              </span>
            </div>

            <div className="bg-amber-50 p-4 rounded-xl border border-amber-200 text-left space-y-2">
              <span className="text-xs font-bold text-amber-900 block font-ethiopic">
                ⚠️ ይህንን ሚስጥራዊ የክትትል ኮድ ወዲያውኑ ያስቀምጡት (Save Token Now)
              </span>
              <div className="text-base font-extrabold text-amber-950 font-mono bg-white p-2.5 rounded-lg border border-amber-300 break-all select-all">
                {secretToken}
              </div>
              <p className="text-[11px] text-amber-800 leading-relaxed">
                ማንነትዎ ስላልተመዘገበ ኮዱ ቢጠፋ መልሰው ማግኘት አይችሉም። የጥቆማውን ሂደት ለመከታተል ይህንን ኮድ ብቻ ይጠቀማሉ።
              </p>
            </div>

            <div className="pt-2 flex flex-col gap-2">
              <Link
                href={`/track?q=${encodeURIComponent(secretToken)}`}
                className="w-full bg-primary-800 hover:bg-primary-900 text-white py-2.5 px-4 rounded-xl text-sm font-semibold transition-colors text-center"
              >
                {t('ሂደቱን ይከታተሉ', 'Track Tip Now', 'Eeruu Hordofaa', 'ከይዲ ተከታተሉ')}
              </Link>
              <Button
                variant="outline"
                onClick={async () => {
                  navigator.clipboard.writeText(secretToken);
                  await alert({
                    type: 'success',
                    title: t('ተገልብጧል', 'Copied', 'Garagalfameera', 'ተቀዲሉ'),
                    message: t(
                      'የጥቆማ ሚስጥር ኮድ ተገልብጧል።',
                      'Secret token has been copied to your clipboard.',
                      'Koodiin icciitii garagalfameera.',
                      'ምስጢራዊ ኮድ ናብ ክሊብ ቦርድ ተቀዲሉ።'
                    ),
                  });
                }}
              >
                {t('ኮዱን ኮፒ አድርግ', 'Copy Token', 'Koodii Garagalchi', 'ኮድ ቅደሉ')}
              </Button>
            </div>
          </div>
        </Modal>
      )}
    </div>
  );
}
