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
  const { locale, t } = useLanguage();
  const { alert } = useDialog();
  const [metadata, setMetadata] = useState<PortalMetadata | null>(null);
  const [selectedSubCityId, setSelectedSubCityId] = useState<string>('');
  const [availableWoredas, setAvailableWoredas] = useState<Woreda[]>([]);

  // Tip form state
  const [tipType, setTipType] = useState('');
  const [tipTypeOther, setTipTypeOther] = useState('');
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
  const [duplicateError, setDuplicateError] = useState<{ message: string; existingTipNumber?: string } | null>(null);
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
    setSubCityName(found ? (locale === 'en' ? (found.name_en || found.name_am || '') : (found.name_am || found.name_en || '')) : '');
    setAvailableWoredas(found?.woredas || []);
  };

  const handleSubmit = async (e: React.FormEvent) => {
    e.preventDefault();
    if (isSubmitting) return;

    setIsSubmitting(true);
    setFieldErrors({});
    setGeneralError(null);
    setDuplicateError(null);

    const payload: TipSubmissionRequest = {
      tip_type: tipType,
      tip_type_other: tipType === 'other' ? tipTypeOther : undefined,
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
        if (err.isDuplicate || err.isConflict || err.hasFieldError('duplicate')) {
          const existingTipNumber = err.existingReference;
          const msg = err.getFieldError('duplicate') || err.getLocalizedMessage(locale);
          setDuplicateError({
            message: msg,
            existingTipNumber,
          });
        } else if (err.isValidationError) {
          const mapped: Record<string, string> = {};
          let duplicateMsg: string | null = null;
          let unallowedMsg: string | null = null;

          Object.entries(err.errors).forEach(([field, val]) => {
            const msg = Array.isArray(val) ? (val[0] || '') : typeof val === 'string' ? val : '';
            if (msg) {
              mapped[field] = msg;
              if (field === 'duplicate') duplicateMsg = msg;
              if (field === 'unallowed' || field === 'status') unallowedMsg = msg;
            }
          });
          setFieldErrors(mapped);

          if (duplicateMsg) {
            setDuplicateError({
              message: duplicateMsg,
              existingTipNumber: err.existingReference,
            });
          } else if (unallowedMsg) {
            setGeneralError(unallowedMsg);
          } else if (err.message && !err.message.includes('The given data was invalid.') && !err.message.includes('unexpected server error')) {
            setGeneralError(err.message);
          } else {
            setGeneralError(
              t('እባክዎ የተሳሳቱትን ወይም ያልተሞሉትን መስኮች ያርሙ።', 'Please correct the errors in the form.', 'Maaloo dogoggora jiru sirreessaa.', 'በጃኹም ኣብቲ ቅጥዒ ዘለዉ ጌጋታት ኣዐርዩ።')
            );
          }
        } else {
          setGeneralError(err.getLocalizedMessage(locale));
        }
      } else {
        const errorMsg = err instanceof Error ? err.message : String(err);
        setGeneralError(
          errorMsg ||
          t('ጥቆማውን ማስገባት አልተቻለም። እባክዎ እንደገና ይሞክሩ።', 'Failed to submit tip. Please check your connection and try again.', 'Eeruu erguun hin danda\'amne. Maaloo irra deebi\'aa yaalaa.', 'ሓበሬታ ምእታው ኣይተኻእለን። በጃኹም ደጊምኩም ፈትኑ።')
        );
      }

      if (typeof window !== 'undefined') {
        window.scrollTo({ top: 0, behavior: 'smooth' });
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
          {t('100% ሚስጥራዊ እና ደህንነቱ የተጠበቀ የጥቆማ መስጫ', '100% Confidential & Secure Tip Intake', '100% Iccitii fi Nageenyi Isaa Kan Eegame', '100% ምስጢራውን ድሕነቱ ዝተሓለወን መወፈዪ ሓበሬታ')}
        </div>
        <h1 className="text-3xl sm:text-4xl font-extrabold text-primary-950 font-ethiopic">
          {t('የህገ-ወጥ ድርጊት ሚስጥራዊ ጥቆማ ማቅረቢያ', 'Anonymous Municipal Violation Report', 'Gabaasa Eeruu Iccitii Dambii Darbaa', 'ምስጢራዊ ናይ ደንቢ ጥሕሰት ሓበሬታ መቕረቢ')}
        </h1>
        <p className="text-sm text-neutral-600">
          {t(
            'የከተማ ደንብ ጥሰቶችን ያለ ምንም ስጋትና ማንነት ሳይገለጽ ይጠቁሙ። ምንም ዓይነት የግል መረጃ አይቀመጥም።',
            'Report municipal violations safely and anonymously. No personal tracking or identity logs are kept.',
            'Dambii darbaa magaalaa sodaa maleefi eenyummaa keessan utuu hin ibsin eeraa. Odeeffannoon dhuunfaa hin qabamu.',
            'ናይ ከተማ ደንቢ ጥሕሰታት ብዘይ ስግኣትን መንነትኩም ከይተገልጸን ሓበሬታ ሃቡ። ዋላ ሓደ ናይ ውልቀ ሓበሬታ ኣይዕቀብን።'
          )}
        </p>
      </div>

      {duplicateError && (
        <div className="mb-8" id="duplicate-alert-banner">
          <Alert
            type="warning"
            title={t('ተመሳሳይ ጥቆማ ቀደም ሲል ተመዝግቧል', 'Duplicate Tip Detected', 'Eeruun Walfakkaatu Kanaan Dura Galmaa\'eera', 'ተመሳሳሊ ሓበሬታ ቅድም ክብል ተመዝጊቡ')}
            onDismiss={() => setDuplicateError(null)}
          >
            <div className="space-y-3">
              <p className="font-medium text-amber-950">{duplicateError.message}</p>
              {duplicateError.existingTipNumber && (
                <div className="flex flex-wrap items-center gap-3 pt-2">
                  <span className="font-semibold text-xs text-neutral-800">
                    {t('ነባር የጥቆማ ቁጥር:', 'Existing Tip Reference:', 'Lakk. Eeruu Duraanii:', 'ናይ ቀደም ቁጽሪ ሓበሬታ:')}
                  </span>
                  <span className="inline-flex items-center px-2.5 py-1 rounded bg-amber-100 text-amber-900 font-mono font-bold text-xs">
                    {duplicateError.existingTipNumber}
                  </span>
                  <Link
                    href={`/track?q=${encodeURIComponent(duplicateError.existingTipNumber)}`}
                    className="inline-flex items-center gap-1.5 px-3 py-1 bg-amber-600 hover:bg-amber-700 text-white rounded text-xs font-semibold shadow-sm transition-colors"
                  >
                    <span>{t('ነባሩን ጥቆማ ይከታተሉ', 'Track Existing Tip', 'Eeruu Duraanii Hordofaa', 'ናይ ቀደም ሓበሬታ ተከታተሉ')}</span>
                    <svg className="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                      <path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2" d="M14 5l7 7m0 0l-7 7m7-7H3" />
                    </svg>
                  </Link>
                </div>
              )}
            </div>
          </Alert>
        </div>
      )}

      {generalError && (
        <div className="mb-8">
          <Alert type="error" title={t('ስህተት', 'Submission Error', 'Dogoggora', 'ጌጋ')} onDismiss={() => setGeneralError(null)}>
            {generalError}
          </Alert>
        </div>
      )}

      <form onSubmit={handleSubmit} className="space-y-8 bg-white p-6 sm:p-10 rounded-2xl border border-neutral-200 shadow-sm border-t-4 border-t-accent-500">
        {/* Section 1: Violation Category & Urgency */}
        <div>
          <h3 className="text-base font-bold text-neutral-900 border-l-4 border-accent-500 pl-3 mb-4">
            {t('1. የጥቆማው አይነትና አጣዳፊነት', '1. Tip Classification & Urgency', '1. Gosa Eeruufi Ariifachiisummaa', '1. ዓይነት ሓበሬታን ህጹጽነትን')}
          </h3>

          <div className="grid grid-cols-1 sm:grid-cols-2 gap-5">
            <Select
              label={t('የደንብ ጥሰት ዘርፍ', 'Violation Category', 'Damee Dambii Darbaa', 'ዓይነት ጥሕሰት ደንቢ')}
              isRequired
              value={tipType}
              onChange={(e) => setTipType(e.target.value)}
              placeholder={t('ዘርፍ ይምረጡ', 'Select Category', 'Gosa Filadhaa', 'ዓይነት ምረጹ')}
              error={fieldErrors['tip_type']}
              options={
                metadata?.tip_types?.map((tt) => ({
                  value: tt.key || '',
                  label: locale === 'en' ? (tt.label_en || tt.label_am || '') : (tt.label_am || tt.label_en || ''),
                })) || [
                  { value: 'illegal_trade', label: t('ያልተፈቀደ ንግድ', 'Illegal Trade', 'Daldala Seeraan Alaa', 'ዘይሕጋዊ ንግዲ') },
                  { value: 'alcohol_sales', label: t('ህገወጥ የአልኮል ሽያጭ', 'Illegal Alcohol Sales', 'Gurgurtaa Alkoolii Seeraan Alaa', 'ዘይሕጋዊ መሸጣ ኣልኮል') },
                  { value: 'land_grabbing', label: t('የመሬት ወረራ', 'Land Grabbing', 'Lafa Seeraan Alaa Qabachuu', 'ወረራ መሬት') },
                  { value: 'drug_activity', label: t('አደንዛዥ እጽ ዝውውር', 'Drug Activity', 'Sochii Qoricha Seeraan Alaa', 'ዝውውር ሓሽሽ') },
                  { value: 'counterfeit_goods', label: t('የተጭበረበሩ ምርቶች', 'Counterfeit Goods', 'Oomishaalee Fakkeeffaman', 'ዝተሰርሑ ናይ ሓሶት ኣቑሑ') },
                  { value: 'illegal_construction', label: t('ህገወጥ ግንባታ', 'Illegal Construction', 'Ijaarsa Seeraan Alaa', 'ዘይሕጋዊ ህንጻ') },
                  { value: 'environmental_violation', label: t('የአካባቢ ብክለት', 'Environmental Violation', 'Balleessaa Naannoo', 'ብከላ ከባቢ') },
                  { value: 'other', label: t('ሌላ', 'Other', 'Kan Biraa', 'ካልእ') },
                ]
              }
            />

            <Select
              label={t('የክስተቱ አጣዳፊነት ደረጃ', 'Urgency Level', 'Sadarkaa Ariifachiisummaa', 'ደረጃ ህጹጽነት')}
              isRequired
              value={urgencyLevel}
              onChange={(e) => setUrgencyLevel(e.target.value as any)}
              options={[
                { value: 'low', label: t('መደበኛ', 'Standard', 'Idilee', 'ስሩዕ') },
                { value: 'medium', label: t('መካከለኛ', 'Medium', 'Giddu-galeessa', 'ማእከላይ') },
                { value: 'high', label: t('ከፍተኛ እና አስቸኳይ', 'Urgent', 'Olaanaa', 'ልዑል ህጹጽ') },
                { value: 'immediate', label: t('አፋጣኝ ጣልቃ ገብነት', 'Immediate Intervention', 'Battalumatti', 'ቀጥታዊ ምትእትታው') },
              ]}
            />

            {tipType === 'other' && (
              <div className="sm:col-span-2">
                <Input
                  label={t('ሌላ የጥሰት ዘርፍ ይግለጹ', 'Specify Other Category', 'Gosa Biraa Ibsaa', 'ካልእ ዓይነት ጥሕሰት ግለጹ')}
                  isRequired
                  value={tipTypeOther}
                  onChange={(e) => setTipTypeOther(e.target.value)}
                  placeholder={t('የጥሰቱን አይነት እዚህ ይፃፉ...', 'Type the violation category...', 'Gosa dambii darbaa asitti barreessaa...', 'ዓይነት ጥሕሰት ኣብዚ ጸሓፉ...')}
                  error={fieldErrors['tip_type_other']}
                />
              </div>
            )}
          </div>
        </div>

        <hr className="border-neutral-100" />

        {/* Section 2: Location */}
        <div>
          <h3 className="text-base font-bold text-neutral-900 border-l-4 border-accent-500 pl-3 mb-4">
            {t('2. የክስተቱ ቦታ', '2. Incident Location', '2. Bakka Mudannoo', '2. ቦታ ክስተት')}
          </h3>

          <div className="grid grid-cols-1 sm:grid-cols-3 gap-5">
            <Select
              label={t('ክፍለ ከተማ', 'Sub-City', 'Kutaa Magaalaa', 'ክፍለ ከተማ')}
              value={selectedSubCityId}
              onChange={(e) => handleSubCityChange(e.target.value)}
              placeholder={t('ክፍለ ከተማ ይምረጡ', 'Select Sub-City', 'Kutaa Magaalaa Filadhaa', 'ክፍለ ከተማ ምረጹ')}
              options={
                metadata?.sub_cities?.map((sc) => ({
                  value: sc.id || 0,
                  label: locale === 'en' ? (sc.name_en || sc.name_am || '') : (sc.name_am || sc.name_en || ''),
                })) || []
              }
            />

            <Select
              label={t('ወረዳ', 'Woreda', 'Aanaa', 'ወረዳ')}
              disabled={!selectedSubCityId || availableWoredas.length === 0}
              placeholder={
                selectedSubCityId
                  ? t('ወረዳ ይምረጡ', 'Select Woreda', 'Aanaa Filadhaa', 'ወረዳ ምረጹ')
                  : t('መጀመሪያ ክፍለ ከተማ ይምረጡ', 'Select Sub-City first', 'Jalqaba Kutaa Magaalaa Filadhaa', 'ቅድም ቀዳድም ክፍለ ከተማ ምረጹ')
              }
              value={woredaName}
              onChange={(e) => setWoredaName(e.target.value)}
              options={availableWoredas.map((w) => ({
                value: locale === 'en' ? (w.name_en || w.name_am || '') : (w.name_am || w.name_en || ''),
                label: locale === 'en' ? (w.name_en || w.name_am || '') : (w.name_am || w.name_en || ''),
              }))}
            />

            <Input
              label={t('ዝርዝር ቦታ ወይም መለያ ምልክት', 'Specific Landmark or Block', 'Iddoo Addaa ykn Mallattoo', 'ዝርዝር ቦታ ወይ ምልክት')}
              isRequired
              value={location}
              onChange={(e) => setLocation(e.target.value)}
              placeholder={t('ምሳሌ፥ ገርጂ መብራት ኃይል ጀርባ፣ ብሎክ 4', 'e.g. Behind Gerji Electric, Block 4', 'Fkn: Garjii Duuba, Bilookii 4', 'ንኣብነት፦ ገርጂ ድሕሪ መብራት ሓይሊ፣ ብሎክ 4')}
              error={fieldErrors['location']}
            />
          </div>
        </div>

        <hr className="border-neutral-100" />

        {/* Section 3: Detailed Description */}
        <div>
          <h3 className="text-base font-bold text-neutral-900 border-l-4 border-accent-500 pl-3 mb-4">
            {t('3. የጥቆማው ዝርዝር መረጃ', '3. Detailed Tip Description', '3. Ibsa Bal\'aa Eeruu', '3. ዝርዝር ሓበሬታ')}
          </h3>

          <Textarea
            label={t('ዝርዝር መግለጫ', 'Detailed Narrative', 'Ibsa Bal\'aa', 'ዝርዝር መብርሂ')}
            isRequired
            rows={5}
            value={description}
            onChange={(e) => setDescription(e.target.value)}
            placeholder={t('የተፈጸመውን ወይም እየተፈጸመ ያለውን ድርጊት፣ ሰዓቱን፣ የተሳተፉ ሰዎችን፣ ተሽከርካሪዎችን ታርጋ ወዘተ በዝርዝር ይግለጹ...', 'Describe what is happening, exact time, individuals involved, vehicle license plates, etc...', 'Wanta ta\'aa jiru, yeroo, namoota hirmaataniifi gabatee konkolaataa bal\'inaan ibsaa...', 'እንታይ ይፍጸም ከም ዘሎ፣ ሰዓቱ፣ ዝተሳተፉ ሰባት፣ ናይ መኪና ታርጋ ወዘተ ብዝርዝር ግለጹ...')}
            error={fieldErrors['description']}
          />
        </div>

        <hr className="border-neutral-100" />

        {/* Section 4: Photo Evidence */}
        <div>
          <h3 className="text-base font-bold text-neutral-900 border-l-4 border-accent-500 pl-3 mb-4">
            {t('4. የማስረጃ ፎቶዎች (አማራጭ)', '4. Photo Evidence (Optional)', '4. Ragaalee Suuraa (Filannoo)', '4. ናይ መረዳእታ ፎቶታት (ኣማራጺ)')}
          </h3>

          <FileUploader
            files={evidenceFiles}
            onChange={(files) => setEvidenceFiles(files)}
            maxFiles={5}
            maxSizeMb={10}
            browseText={t('ለመምረጥ እዚህ ይጫኑ', 'Click to browse', 'Filachuuf as tuqaa', 'ንምምራጽ ኣብዚ ጠውቑ')}
            dragDropText={t('ወይም ጎትተው እዚህ ያኑሩ', 'or drag and drop', 'ykn as harkisaa', 'ወይ ስሒብኩም ኣብዚ ኣቐምጡ')}
            helperText={t('አደጋ በማያደርስ መልኩ የተነሱ የጥሰቱ ፎቶዎችን ወይም ቪዲዮዎችን ይጫኑ', 'Upload photos or videos of the violation if safely available', 'Yoo balaa hin qabaanne suuraa ykn viidiyoo dambii darbaa fe\'aa', 'ሓደጋ ብዘየስዕብ ኣገባብ ዝተልዓሉ ፎቶታት ወይ ቪዲዮታት ጽዓኑ')}
          />
        </div>

        <hr className="border-neutral-100" />

        {/* Section 5: Anonymity Options */}
        <div>
          <div className="flex items-center justify-between pb-3">
            <h3 className="text-base font-bold text-neutral-900 border-l-4 border-accent-500 pl-3">
              {t('5. ማንነትና ሚስጥራዊነት', '5. Reporter Identity & Privacy', '5. Eenyummaa fi Iccitii', '5. መንነትን ምስጢራውነትን')}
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
                {t('100% ማንነቴ እንዳይገለጽ', '100% Strictly Anonymous', '100% Eenyummaan Koo Hin Ibsamin', '100% መንነተይ ከይግለጽ')}
              </label>
            </div>
          </div>

          {!isAnonymous && (
            <div className="grid grid-cols-1 sm:grid-cols-3 gap-5 pt-3 animate-in fade-in duration-200">
              <Input
                label={t('ስም (አማራጭ)', 'Name (Optional)', 'Maqaa (Filannoo)', 'ስም (ኣማራጺ)')}
                value={reporterName}
                onChange={(e) => setReporterName(e.target.value)}
                placeholder={t('ምሳሌ፥ አበበ', 'e.g. Abebe', 'Fkn: Abbabaa', 'ንኣብነት፦ ኣበበ')}
              />
              <Input
                label={t('ስልክ ቁጥር', 'Phone Number', 'Lakkoofsa Bilbilaa', 'ቁጽሪ ስልኪ')}
                value={reporterPhone}
                onChange={(e) => setReporterPhone(e.target.value)}
                placeholder={t('ምሳሌ፥ 0911000000', 'e.g. 0911000000', 'Fkn: 0911000000', 'ንኣብነት፦ 0911000000')}
              />
              <Input
                label={t('ኢሜይል', 'Email Address', 'Imeelii', 'ኢሜይል')}
                type="email"
                value={reporterEmail}
                onChange={(e) => setReporterEmail(e.target.value)}
                placeholder={t('ምሳሌ፥ name@example.com', 'e.g. name@example.com', 'Fkn: name@example.com', 'ንኣብነት፦ name@example.com')}
              />
            </div>
          )}
        </div>

        {/* Submit Button */}
        <div className="pt-4 flex flex-col sm:flex-row items-center justify-between gap-4">
          <p className="text-xs text-neutral-500">
            {t('ጥቆማዎን ሲልኩ ሚስጥራዊ የክትትል ኮድ ይሰጥዎታል። ኮዱን ይያዙት።', 'Upon submission, a secret tracking token will be generated. Please save it securely.', 'Yeroo eeruu ergitan koodiin iccitii hordoffii ni kennama. Koodicha qabadhaa.', 'ሓበሬታ ምስ ሰደድኩም ምስጢራዊ ናይ ምክትታል ኮድ ይውሃበኩም። ነቲ ኮድ ሓዝዎ።')}
          </p>

          <Button
            type="submit"
            variant="accent"
            size="lg"
            isLoading={isSubmitting}
            className="w-full sm:w-auto px-8"
          >
            {t('ጥቆማውን ላክ', 'Submit Tip', 'Eeruu Ergi', 'ሓበሬታ ስደዱ')}
          </Button>
        </div>
      </form>

      {/* Secret Token Success Modal */}
      {secretToken && (
        <Modal
          isOpen={Boolean(secretToken)}
          onClose={() => setSecretToken(null)}
          title={t('ጥቆማዎ በተሳካ ሁኔታ ደርሷል!', 'Tip Submitted Anonymously!', 'Eeruun Keessan Milkaa\'inaan Gaheera!', 'ሓበሬታኹም ብዓወት በጺሑ ኣሎ!')}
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
                {t('የጥቆማ መለያ ቁጥር', 'Tip Reference Number', 'Lakk. Eenyummaa Eeruu', 'ቁጽሪ መለያ ሓበሬታ')}
              </span>
              <span className="text-lg font-bold text-neutral-800 font-mono">
                {tipNumber || 'TIP-RECORDED'}
              </span>
            </div>

            <div className="bg-amber-50 p-4 rounded-xl border border-amber-200 text-left space-y-2">
              <span className="text-xs font-bold text-amber-900 block font-ethiopic">
                {t('⚠️ ይህንን ሚስጥራዊ የክትትል ኮድ ወዲያውኑ ያስቀምጡት', '⚠️ Save this secret tracking token immediately', '⚠️ Koodii iccitii hordoffii kana battalumatti olkaa\'aa', '⚠️ ነዚ ምስጢራዊ ናይ ምክትታል ኮድ ብቅልጡፍ ኣቐምጥዎ')}
              </span>
              <div className="text-base font-extrabold text-amber-950 font-mono bg-white p-2.5 rounded-lg border border-amber-300 break-all select-all">
                {secretToken}
              </div>
              <p className="text-[11px] text-amber-800 leading-relaxed">
                {t('ማንነትዎ ስላልተመዘገበ ኮዱ ቢጠፋ መልሰው ማግኘት አይችሉም። የጥቆማውን ሂደት ለመከታተል ይህንን ኮድ ብቻ ይጠቀማሉ።', 'Because no identity is recorded, lost tokens cannot be recovered. You will need this token to track the tip status.', 'Eenyummaan waan hin galmoofneef koodiin yoo bade deebisanii argachuun hin danda\'amu. Dhimma hordofuuf koodii kana qofa fayyadamaa.', 'መንነትኩም ስለዘይተመዝገበ እቲ ኮድ እንተጥፊኡ መሊስኩም ክትረኽብዎ ኣይትኽእሉን። ናይቲ ሓበሬታ ኩነታት ንምክትታል ነዚ ኮድ ጥራይ ኢኹም ትጥቀሙ።')}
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
