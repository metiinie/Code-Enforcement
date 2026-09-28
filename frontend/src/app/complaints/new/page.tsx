'use client';

import React, { useState, useEffect } from 'react';
import Link from 'next/link';
import {
  portalApi,
  type PortalMetadata,
  type Woreda,
  type ComplaintSubmissionRequest,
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

export default function NewComplaintPage() {
  const { locale, t } = useLanguage();
  const { alert } = useDialog();
  const [metadata, setMetadata] = useState<PortalMetadata | null>(null);
  const [selectedSubCityId, setSelectedSubCityId] = useState<string>('');
  const [selectedWoredaId, setSelectedWoredaId] = useState<string>('');
  const [availableWoredas, setAvailableWoredas] = useState<Woreda[]>([]);

  // Form State
  const [fullName, setFullName] = useState('');
  const [email, setEmail] = useState('');
  const [phone, setPhone] = useState('');
  const [complaintType, setComplaintType] = useState('');
  const [complaintTypeOther, setComplaintTypeOther] = useState('');
  const [incidentDate, setIncidentDate] = useState(new Date().toISOString().split('T')[0] || '');
  const [incidentLocation, setIncidentLocation] = useState('');
  const [officerName, setOfficerName] = useState('');
  const [officerBadge, setOfficerBadge] = useState('');
  const [subject, setSubject] = useState('');
  const [description, setDescription] = useState('');
  const [priority, setPriority] = useState<'low' | 'medium' | 'high' | 'critical'>('medium');
  const [isAnonymous, setIsAnonymous] = useState(false);
  const [attachments, setAttachments] = useState<File[]>([]);

  // Submission State
  const [isSubmitting, setIsSubmitting] = useState(false);
  const [fieldErrors, setFieldErrors] = useState<Record<string, string>>({});
  const [generalError, setGeneralError] = useState<string | null>(null);
  const [duplicateError, setDuplicateError] = useState<{ message: string; existingTicket?: string } | null>(null);
  const [successTicket, setSuccessTicket] = useState<string | null>(null);

  // Load Metadata on mount
  useEffect(() => {
    async function loadMeta() {
      try {
        const res = await portalApi.getMetadata();
        if (res.data) {
          setMetadata(res.data);
        }
      } catch (err) {
        console.error('Failed to load portal taxonomy', err);
      }
    }
    loadMeta();
  }, []);

  // Update Woredas when Sub-City changes
  const handleSubCityChange = (subCityId: string) => {
    setSelectedSubCityId(subCityId);
    setSelectedWoredaId('');
    if (!metadata?.sub_cities) return;
    const found = metadata.sub_cities.find((s) => String(s.id) === subCityId);
    setAvailableWoredas(found?.woredas || []);
  };

  const handleSubmit = async (e: React.FormEvent) => {
    e.preventDefault();
    if (isSubmitting) return;

    setIsSubmitting(true);
    setFieldErrors({});
    setGeneralError(null);
    setDuplicateError(null);

    if (!selectedSubCityId) {
      setFieldErrors({
        sub_city_id: t('እባክዎ ክፍለ ከተማ ይምረጡ።', 'Please select a sub-city.', 'Maaloo kutaa magaalaa filadhaa.', 'በጃኹም ክፍለ ከተማ ምረጹ።'),
      });
      setGeneralError(
        t('እባክዎ የተሳሳቱትን ወይም ያልተሞሉትን መስኮች ያርሙ።', 'Please correct the missing required fields.', 'Maaloo bakkeewwan barbaachisoo ta\'an sirreessaa.', 'በጃኹም ዘይተመልኡ ወይ ዝተጋገዩ መስኮታት ኣዐርዩ።')
      );
      setIsSubmitting(false);
      if (typeof window !== 'undefined') {
        window.scrollTo({ top: 0, behavior: 'smooth' });
      }
      return;
    }

    const payload: ComplaintSubmissionRequest = {
      full_name: fullName,
      email: email,
      phone: phone,
      sub_city_id: selectedSubCityId ? Number(selectedSubCityId) : undefined,
      woreda_id: selectedWoredaId ? Number(selectedWoredaId) : undefined,
      complaint_type: complaintType,
      complaint_type_other: complaintType === 'other' ? complaintTypeOther : undefined,
      incident_date: incidentDate,
      incident_location: incidentLocation,
      officer_name: officerName || undefined,
      officer_badge: officerBadge || undefined,
      subject: subject,
      description: description,
      priority: priority,
      is_anonymous: isAnonymous,
    };

    try {
      const res = await portalApi.submitComplaint(payload, attachments);
      if (res.data?.ticket_number) {
        setSuccessTicket(res.data.ticket_number);
      }
    } catch (err) {
      if (err instanceof ApiError) {
        if (err.isDuplicate || err.isConflict || err.hasFieldError('duplicate')) {
          const existingTicket = err.existingReference;
          const msg = err.getFieldError('duplicate') || err.getLocalizedMessage(locale);
          setDuplicateError({
            message: msg,
            existingTicket,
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
              existingTicket: err.existingReference,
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
          t('አቤቱታውን ማስገባት አልተቻለም። እባክዎ ግንኙነትዎን ያረጋግጡ።', 'Failed to submit complaint. Please check your connection and try again.', 'Koomii galchuun hin danda\'amne. Maaloo intarneetii mirkaneeffadhaa.', 'ጥርዓን ምእታው ኣይተኻእለን። በጃኹም ርክብኩም ኣረጋጊጽኩም ደጊምኩም ፈትኑ።')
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
        <div className="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-primary-100 text-primary-900 text-xs font-semibold">
          {t('ኦፊሴላዊ የዜጎች አቤቱታ ማቅረቢያ ፎርም', 'Official Citizen Complaint Form', 'Waraqaa Koomii Lammiilee Seera Qabeessa', 'ወግዓዊ ናይ ዜጋታት ጥርዓን መእተዊ ቅጥዒ')}
        </div>
        <h1 className="text-3xl sm:text-4xl font-extrabold text-primary-950 font-ethiopic">
          {t('የህጋዊ አቤቱታ ማቅረቢያ ቅጽ', 'Official Grievance & Complaint Form', 'Uunkaa Koomii Seera Qabeessa', 'ናይ ሕጋዊ ጥርዓን መእተዊ ቅጥዒ')}
        </h1>
        <p className="text-sm text-neutral-600">
          {t(
            'የከተማ ደንብ ጥሰት ወይም የፍትሐብሔር ቅሬታዎን በቀጥታ ለአዲስ አበባ ደንብ ማስከበር ባለስልጣን ያቅርቡ።',
            'File an official civil or code violation complaint directly to the Addis Ababa Law Enforcement Authority.',
            'Koomii dambii darbaa bulchiinsa magaalaa kallattiin Abbaa Taayitaa Dambii Magaalaa Finfinneetti dhiyeessaa.',
            'ናይ ከተማ ደንቢ ጥሕሰት ወይ ናይ ፍትሓብሄር ጥርዓንኩም ብቀጥታ ንባለስልጣን ምክባር ደንቢ ከተማ ኣዲስ ኣበባ ኣቕርቡ።'
          )}
        </p>
      </div>

      {duplicateError && (
        <div className="mb-8" id="duplicate-alert-banner">
          <Alert
            type="warning"
            title={t('ተመሳሳይ አቤቱታ ቀደም ሲል ተመዝግቧል', 'Duplicate Complaint Detected', 'Koomiin Walfakkaatu Kanaan Dura Galmaa\'eera', 'ተመሳሳሊ ጥርዓን ቅድም ክብል ተመዝጊቡ')}
            onDismiss={() => setDuplicateError(null)}
          >
            <div className="space-y-3">
              <p className="font-medium text-amber-950">{duplicateError.message}</p>
              {duplicateError.existingTicket && (
                <div className="flex flex-wrap items-center gap-3 pt-2">
                  <span className="font-semibold text-xs text-neutral-800">
                    {t('ነባር የቲኬት ቁጥር:', 'Existing Ticket Number:', 'Lakk. Tikkeettii Duraanii:', 'ናይ ቀደም ቁጽሪ ቲኬት:')}
                  </span>
                  <span className="font-mono bg-white px-2.5 py-1 rounded text-primary-950 font-bold text-xs border border-amber-300 shadow-sm">
                    {duplicateError.existingTicket}
                  </span>
                  <Link
                    href={`/track?q=${encodeURIComponent(duplicateError.existingTicket)}`}
                    className="inline-flex items-center gap-1.5 text-xs font-bold text-primary-800 hover:text-primary-950 underline ml-2 bg-amber-100 hover:bg-amber-200 px-3 py-1 rounded-lg transition-colors"
                  >
                    <span>{t('ሁኔታውን በክትትል ገጽ ይመልከቱ', 'Track Status & Updates', 'Haala Isaa Hordofaa', 'ኩነታቱ ተከታተሉ')} &rarr;</span>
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

      <form onSubmit={handleSubmit} className="space-y-8 bg-white p-6 sm:p-10 rounded-2xl border border-neutral-200 shadow-sm">
        {/* Section 1: Citizen Contact Information */}
        <div>
          <h3 className="text-base font-bold text-neutral-900 border-l-4 border-primary-700 pl-3 mb-4">
            {t('1. የአቤቱታ አቅራቢው መረጃ', '1. Complainant Contact Information', '1. Odeeffannoo Koomii Dhiyeessaa', '1. ሓበሬታ መእተዊ ጥርዓን')}
          </h3>

          <div className="grid grid-cols-1 sm:grid-cols-3 gap-5">
            <Input
              label={t('ሙሉ ስም', 'Full Name', 'Maqaa Guutuu', 'ምሉእ ስም')}
              isRequired
              value={fullName}
              onChange={(e) => setFullName(e.target.value)}
              placeholder={t('ምሳሌ፥ አበበ ከበደ', 'e.g. Abebe Kebede', 'Fkn: Abbabaa Kabbadaa', 'ንኣብነት፦ ኣበበ ከበደ')}
              error={fieldErrors['full_name']}
            />
            <Input
              label={t('ኢሜይል', 'Email Address', 'Imeelii', 'ኢሜይል')}
              type="email"
              isRequired
              value={email}
              onChange={(e) => setEmail(e.target.value)}
              placeholder={t('ምሳሌ፥ name@example.com', 'e.g. name@example.com', 'Fkn: name@example.com', 'ንኣብነት፦ name@example.com')}
              error={fieldErrors['email']}
            />
            <Input
              label={t('ስልክ ቁጥር', 'Phone Number', 'Lakkoofsa Bilbilaa', 'ቁጽሪ ስልኪ')}
              isRequired
              value={phone}
              onChange={(e) => setPhone(e.target.value)}
              placeholder={t('ምሳሌ፥ 0911000000', 'e.g. 0911000000', 'Fkn: 0911000000', 'ንኣብነት፦ 0911000000')}
              helperText={t('የማረጋገጫ አጭር የጽሁፍ መልዕክት (SMS) ይላክልዎታል', 'SMS confirmation will be sent here', 'Ergaan gabaabaan mirkaneessaa lakk. kanatti ni ergama', 'ናይ መረጋገጺ ሓጺር ናይ ጽሑፍ መልእኽቲ (SMS) ይልኣኸልኩም')}
              error={fieldErrors['phone']}
            />
          </div>

          <div className="mt-4 flex items-center gap-2.5">
            <input
              type="checkbox"
              id="anonymous-check"
              checked={isAnonymous}
              onChange={(e) => setIsAnonymous(e.target.checked)}
              className="w-4 h-4 text-primary-800 rounded border-neutral-300 focus:ring-primary-600"
            />
            <label htmlFor="anonymous-check" className="text-xs text-neutral-700 select-none cursor-pointer">
              {t('ስሜና መረጃዬ ለተከሳሹ ወይም ለሶስተኛ ወገን እንዳይገለጽ', 'Keep my identity confidential from violator', 'Eenyummaan koo qaama miidheef akka hin ibsamne', 'ስመይን መንነተይን ንተኸሳሲ ወይ ንሳልሳይ ወገን ከይግለጽ')}
            </label>
          </div>
        </div>

        <hr className="border-neutral-100" />

        {/* Section 2: Violation Details */}
        <div>
          <h3 className="text-base font-bold text-neutral-900 border-l-4 border-primary-700 pl-3 mb-4">
            {t('2. የደንብ ጥሰቱ መረጃ', '2. Violation Classification', '2. Odeeffannoo Dambii Darbaa', '2. ሓበሬታ ጥሕሰት ደንቢ')}
          </h3>

          <div className="grid grid-cols-1 sm:grid-cols-2 gap-5">
            <Select
              label={t('የጥሰቱ አይነት', 'Violation Category', 'Gosa Dambii Darbaa', 'ዓይነት ጥሕሰት')}
              isRequired
              value={complaintType}
              onChange={(e) => setComplaintType(e.target.value)}
              placeholder={t('ይምረጡ', 'Select Category', 'Filadhaa', 'ምረጹ')}
              error={fieldErrors['complaint_type']}
              options={
                metadata?.complaint_types?.map((ct) => ({
                  value: ct.key || '',
                  label: locale === 'en' ? (ct.label_en || ct.label_am || '') : (ct.label_am || ct.label_en || ''),
                })) || [
                  { value: 'illegal_trade', label: t('ያልተፈቀደ ንግድ', 'Illegal Trade', 'Daldala Seeraan Alaa', 'ዘይሕጋዊ ንግዲ') },
                  { value: 'corruption', label: t('ሙስና እና ብልሹ አሰራር', 'Corruption', 'Malaammaltummaa', 'ግዕዝይናን ብልሹ ኣሰራርሓን') },
                  { value: 'misconduct', label: t('የስነ-ምግባር ጉድለት', 'Officer Misconduct', 'Hanqina Naamusa Hojjetaa', 'ናይ ስነ-ምግባር ጉድለት') },
                  { value: 'property_dispute', label: t('የይዞታ ክርክር', 'Property Dispute', 'Falmii Qabeenyaa', 'ናይ ይዞታ ክርክር') },
                  { value: 'harassment', label: t('ትንኮሳ', 'Harassment', 'Gidirsuu / Walitti Bu\'iinsa', 'ትንኮሳ') },
                  { value: 'fraud', label: t('ማታለል / ማጭበርበር', 'Fraud', 'Gowwoomsaa', 'ምድንጋር') },
                  { value: 'environmental', label: t('አካባቢያዊ ደንብ መተላለፍ', 'Environmental Violation', 'Dambii Naannoo Cabsuu', 'ጥሕሰት ደንቢ ከባቢ') },
                  { value: 'other', label: t('ሌላ', 'Other', 'Kan biroo', 'ካልእ') },
                ]
              }
            />

            <Input
              label={t('የተፈጸመበት ቀን', 'Incident Date', 'Guyyaa Gochi Raawwatame', 'ዝተፈጸመሉ መዓልቲ')}
              type="date"
              isRequired
              max={new Date().toISOString().split('T')[0]}
              value={incidentDate}
              onChange={(e) => setIncidentDate(e.target.value)}
              error={fieldErrors['incident_date']}
            />

            {complaintType === 'other' && (
              <div className="sm:col-span-2">
                <Input
                  label={t('ሌላ የአቤቱታ ዘርፍ ይግለጹ', 'Specify Other Category', 'Gosa Koomii Biraa Ibsaa', 'ካልእ ዓይነት ጥርዓን ግለጹ')}
                  isRequired
                  value={complaintTypeOther}
                  onChange={(e) => setComplaintTypeOther(e.target.value)}
                  placeholder={t('የአቤቱታውን አይነት እዚህ ይፃፉ...', 'Type the complaint category...', 'Gosa koomii asitti barreessaa...', 'ዓይነት ጥርዓን ኣብዚ ጸሓፉ...')}
                  error={fieldErrors['complaint_type_other']}
                />
              </div>
            )}
          </div>
        </div>

        <hr className="border-neutral-100" />

        {/* Section 3: Geographic Location */}
        <div>
          <h3 className="text-base font-bold text-neutral-900 border-l-4 border-primary-700 pl-3 mb-4">
            {t('3. የክስተቱ ቦታ', '3. Incident Location', '3. Bakka Mudannoo', '3. ቦታ ክስተት')}
          </h3>

          <div className="grid grid-cols-1 sm:grid-cols-3 gap-5">
            <Select
              label={t('ክፍለ ከተማ', 'Sub-City', 'Kutaa Magaalaa', 'ክፍለ ከተማ')}
              isRequired
              value={selectedSubCityId}
              onChange={(e) => handleSubCityChange(e.target.value)}
              placeholder={t('ክፍለ ከተማ ይምረጡ', 'Select Sub-City', 'Kutaa Magaalaa Filadhaa', 'ክፍለ ከተማ ምረጹ')}
              error={fieldErrors['sub_city_id']}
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
              value={selectedWoredaId}
              onChange={(e) => setSelectedWoredaId(e.target.value)}
              options={availableWoredas.map((w) => ({
                value: w.id || 0,
                label: locale === 'en' ? (w.name_en || w.name_am || '') : (w.name_am || w.name_en || ''),
              }))}
            />

            <Input
              label={t('ዝርዝር ቦታ ወይም መለያ ምልክት', 'Specific Landmark or Block', 'Iddoo Addaa ykn Mallattoo', 'ዝርዝር ቦታ ወይ ምልክት')}
              isRequired
              value={incidentLocation}
              onChange={(e) => setIncidentLocation(e.target.value)}
              placeholder={t('ምሳሌ፥ ቦሌ መድኃኒዓለም ጀርባ፣ ብሎክ 12', 'e.g. Behind Bole Medhanealem, Block 12', 'Fkn: Bolee Madhaani\'aalem Duuba, Bilookii 12', 'ንኣብነት፦ ቦሌ መድኃኔዓለም ድሕሪት፣ ብሎክ 12')}
              error={fieldErrors['incident_location']}
            />
          </div>
        </div>

        <hr className="border-neutral-100" />

        {/* Section 4: Complaint Description & Officer Details */}
        <div>
          <h3 className="text-base font-bold text-neutral-900 border-l-4 border-primary-700 pl-3 mb-4">
            {t('4. የአቤቱታው ዝርዝር መግለጫ', '4. Complaint Details & Narrative', '4. Ibsa Bal\'aa Koomii', '4. ዝርዝር መግለጺ ጥርዓን')}
          </h3>

          <div className="space-y-5">
            <Input
              label={t('የአቤቱታው ርዕስ', 'Subject Title', 'Mata Duree Koomii', 'ኣርእስቲ ጥርዓን')}
              isRequired
              value={subject}
              onChange={(e) => setSubject(e.target.value)}
              placeholder={t('ምሳሌ፥ በህገ-ወጥ መንገድ የተዘጋ የህዝብ መተላለፊያ መንገድ', 'e.g. Unlawfully blocked public pedestrian walkway', 'Fkn: Daandii uummataa seeraan ala cufame', 'ንኣብነት፦ ብዘይሕጋዊ መንገዲ ዝተዓጸወ ናይ ህዝቢ መተሓላለፊ መንገዲ')}
              error={fieldErrors['subject']}
            />

            <Textarea
              label={t('ዝርዝር ማብራሪያ', 'Detailed Description', 'Ibsa Bal\'aa', 'ዝርዝር መብርሂ')}
              isRequired
              rows={5}
              value={description}
              onChange={(e) => setDescription(e.target.value)}
              placeholder={t('የተፈጸመውን የደንብ ጥሰት በዝርዝር፣ የተሳተፉ ሰዎችን ወይም ድርጅቶችን ሁኔታ ይግለጹ...', 'Describe the violation in detail, individuals or entities involved, and circumstances...', 'Dambii darbaa raawwatame, namoota ykn dhaabbilee hirmaatan bal\'inaan ibsaa...', 'ዝተፈጸመ ናይ ደንቢ ጥሕሰት ብዝርዝር፣ ዝተሳተፉ ሰባት ወይ ትካላት ኩነታት ግለጹ...')}
              error={fieldErrors['description']}
            />

            <div className="grid grid-cols-1 sm:grid-cols-3 gap-5">
              <Select
                label={t('አስቸኳይነት', 'Priority Level', 'Sadarkaa Ariifachiisummaa', 'ደረጃ ህጹጽነት')}
                value={priority}
                onChange={(e) => setPriority(e.target.value as any)}
                options={[
                  { value: 'low', label: t('መደበኛ', 'Standard', 'Idilee', 'ስሩዕ') },
                  { value: 'medium', label: t('መካከለኛ', 'Medium', 'Giddu-galeessa', 'ማእከላይ') },
                  { value: 'high', label: t('ከፍተኛ እና አስቸኳይ', 'Urgent', 'Olaanaa', 'ልዑል ህጹጽ') },
                  { value: 'critical', label: t('እጅግ ከፍተኛ እና አፋጣኝ', 'Critical', 'Ariifachiisaa', 'ኣዝዩ ህጹጽ') },
                ]}
              />

              <Input
                label={t('የባለሙያ ስም (ካለ)', 'Officer Involved (Optional)', 'Maqaa Ogeessaa (Yoo jiraate)', 'ስም ኦፊሰር (እንተሃልዩ)')}
                value={officerName}
                onChange={(e) => setOfficerName(e.target.value)}
                placeholder={t('አማራጭ', 'Optional', 'Filannoo', 'ኣማራጺ')}
              />

              <Input
                label={t('የባጅ ቁጥር (ካለ)', 'Badge Number (Optional)', 'Lakk. Baajii (Yoo jiraate)', 'ቁጽሪ ባጅ (እንተሃልዩ)')}
                value={officerBadge}
                onChange={(e) => setOfficerBadge(e.target.value)}
                placeholder={t('አማራጭ', 'Optional', 'Filannoo', 'ኣማራጺ')}
              />
            </div>
          </div>
        </div>

        <hr className="border-neutral-100" />

        {/* Section 5: Evidence Attachments */}
        <div>
          <h3 className="text-base font-bold text-neutral-900 border-l-4 border-primary-700 pl-3 mb-4">
            {t('5. የማስረጃ ፎቶዎችና ሰነዶች', '5. Supporting Evidence & Attachments', '5. Ragaalee Suuraafi Galmee', '5. ናይ መረዳእታ ፎቶታትን ሰነዳትን')}
          </h3>

          <FileUploader
            files={attachments}
            onChange={(files) => setAttachments(files)}
            maxFiles={5}
            maxSizeMb={10}
            browseText={t('ለመምረጥ እዚህ ይጫኑ', 'Click to browse', 'Filachuuf as tuqaa', 'ንምምራጽ ኣብዚ ጠውቑ')}
            dragDropText={t('ወይም ጎትተው እዚህ ያኑሩ', 'or drag and drop', 'ykn as harkisaa', 'ወይ ስሒብኩም ኣብዚ ኣቐምጡ')}
            helperText={t('የጥሰቱን ፎቶዎች፣ ውሎች ወይም ማስታወቂያዎች ይጫኑ (PNG, JPG, PDF እስከ 10MB)', 'Upload photos of violation, contracts, or notices (PNG, JPG, PDF up to 10MB each)', 'Suuraa dambii darbaa, sanada ykn beeksisa fe\'aa (PNG, JPG, PDF hanga 10MB)', 'ናይቲ ጥሕሰት ፎቶታት፣ ውዕላት ወይ ምልክታታት ጽዓኑ (PNG, JPG, PDF ክሳብ 10MB)')}
          />
        </div>

        {/* Action Button */}
        <div className="pt-4 flex flex-col sm:flex-row items-center justify-between gap-4">
          <p className="text-xs text-neutral-500">
            {t('አቤቱታውን በማስገባትዎ ህጋዊ ሀላፊነት ያለውን መረጃ መስጠትዎን ያረጋግጣሉ።', 'By submitting this complaint, you certify that all information provided is accurate under municipal law.', 'Koomii kana galchuudhaan odeeffannoo sirrii ta\'e kennuu keessan seeraan mirkaneessitu.', 'እዚ ጥርዓን ብምእታውኩም ሕጋዊ ሓላፍነት ዘለዎ ሓበሬታ ምሃብኩም ተረጋግጹ።')}
          </p>

          <Button type="submit" size="lg" isLoading={isSubmitting} className="w-full sm:w-auto px-8">
            {t('አቤቱታውን አስገባ', 'Submit Complaint', 'Koomii Galchi', 'ጥርዓን ኣእትው')}
          </Button>
        </div>
      </form>

      {/* Success Modal */}
      {successTicket && (
        <Modal
          isOpen={Boolean(successTicket)}
          onClose={() => setSuccessTicket(null)}
          title={t('አቤቱታዎ በተሳካ ሁኔታ ተመዝግቧል', 'Complaint Successfully Registered', 'Koomiin Keessan Galmaa\'eera', 'ጥርዓንኩም ብዓወት ተመዝጊቡ')}
          size="md"
        >
          <div className="text-center space-y-4 py-3">
            <div className="w-16 h-16 rounded-full bg-emerald-100 text-emerald-600 mx-auto flex items-center justify-center">
              <svg className="w-8 h-8" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2.5" d="M5 13l4 4L19 7" />
              </svg>
            </div>

            <div>
              <span className="text-xs text-neutral-500 uppercase tracking-wider block">
                {t('የክትትል ቲኬት ቁጥር', 'Tracking Ticket Number', 'Lakk. Tikkeettii Hordoffii', 'ቁጽሪ ቲከት ምክትታል')}
              </span>
              <div className="text-3xl font-extrabold text-primary-900 font-mono tracking-wider mt-1 select-all bg-neutral-50 p-2.5 rounded-xl border border-neutral-200 inline-block">
                {successTicket}
              </div>
            </div>

            <p className="text-xs text-neutral-600 leading-relaxed max-w-sm mx-auto">
              {t(
                'አቤቱታዎ በሲስተሙ ተመዝግቦ ለሚመለከተው ክፍለ ከተማ ተመድቧል። የማረጋገጫ መልዕክት በስልክ ቁጥርዎ ደርሶዎታል።',
                'Your complaint has been registered and dispatched to the responsible Sub-City. A confirmation SMS has been sent to your phone.',
                'Koomiin keessan galmaa\'ee kutaa magaalaa dhimmi ilaallatutti ergameera. Ergaan gabaabaan bilbila keessan irratti dhiyaateera.',
                'ጥርዓንኩም ኣብ ሲስተም ተመዝጊቡ ንዝምልከቶ ክፍለ ከተማ ተመዲቡ ኣሎ። ናይ መረጋገጺ መልእኽቲ ብስልኪ ቁጽርኹም በጺሑኩም ኣሎ።'
              )}
            </p>

            <div className="pt-2 flex flex-col gap-2">
              <Link
                href={`/track?q=${encodeURIComponent(successTicket)}`}
                className="w-full bg-primary-800 hover:bg-primary-900 text-white py-2.5 px-4 rounded-xl text-sm font-semibold transition-colors text-center"
              >
                {t('የጉዳዩን ሂደት ይከታተሉ', 'Track Status', 'Haala Isaa Hordofaa', 'ኩነታት ተከታተሉ')}
              </Link>
              <Button
                variant="outline"
                onClick={async () => {
                  navigator.clipboard.writeText(successTicket);
                  await alert({
                    type: 'success',
                    title: t('ተገልብጧል', 'Copied', 'Garagalfameera', 'ተቀዲሉ'),
                    message: t(
                      'የቲኬት ቁጥር ወደ ቅንጥብ ሰሌዳ ተገልብጧል።',
                      'Ticket number has been copied to your clipboard.',
                      'Lakkoofsi tiikeettii garagalfameera.',
                      'ቁጽሪ ቲከት ናብ ክሊብ ቦርድ ተቀዲሉ።'
                    ),
                  });
                }}
              >
                {t('ቁጥሩን ኮፒ አድርግ', 'Copy Ticket', 'Tiikeettii Garagalchi', 'ቁጽሪ ቅደሉ')}
              </Button>
            </div>
          </div>
        </Modal>
      )}
    </div>
  );
}
