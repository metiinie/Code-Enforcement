'use client';

import React, { useState, useEffect } from 'react';
import Link from 'next/link';
import {
  portalApi,
  type PortalMetadata,
  type SubCity,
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
  const { t } = useLanguage();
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
    setIsSubmitting(true);
    setFieldErrors({});
    setGeneralError(null);

    if (!selectedSubCityId) {
      setFieldErrors({ sub_city_id: 'እባክዎ ክፍለ ከተማ ይምረጡ (Please select a sub-city)' });
      setGeneralError('እባክዎ የተሳሳቱትን ወይም ያልተሞሉትን መስኮች ያርሙ። (Please select a sub-city)');
      setIsSubmitting(false);
      return;
    }

    const payload: ComplaintSubmissionRequest = {
      full_name: fullName,
      email: email,
      phone: phone,
      sub_city_id: selectedSubCityId ? Number(selectedSubCityId) : undefined,
      woreda_id: selectedWoredaId ? Number(selectedWoredaId) : undefined,
      complaint_type: complaintType,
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
        if (err.isValidationError) {
          const mapped: Record<string, string> = {};
          Object.entries(err.errors).forEach(([field, msgs]) => {
            if (msgs.length > 0) mapped[field] = msgs[0] || '';
          });
          setFieldErrors(mapped);
          setGeneralError('እባክዎ የተሳሳቱትን ወይም ያልተሞሉትን መስኮች ያርሙ። (Please correct the errors in the form)');
        } else {
          setGeneralError(err.message);
        }
      } else {
        setGeneralError('አቤቱታውን ማስገባት አልተቻለም። እባክዎ ግንኙነትዎን ያረጋግጡ። (Submission failed)');
      }
    } finally {
      setIsSubmitting(false);
    }
  };

  return (
    <div className="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 py-12 text-left">
      <div className="space-y-3 mb-10 text-center sm:text-left border-b border-neutral-200 pb-6">
        <div className="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-primary-100 text-primary-900 text-xs font-semibold">
          ኦፊሴላዊ የዜጎች አቤቱታ ማቅረቢያ ፎርም
        </div>
        <h1 className="text-3xl sm:text-4xl font-extrabold text-primary-950 font-ethiopic">
          የህጋዊ አቤቱታ ማቅረቢያ ቅጽ
        </h1>
        <p className="text-sm text-neutral-600">
          File an official civil or code violation complaint directly to the Addis Ababa Law Enforcement Authority.
        </p>
      </div>

      {generalError && (
        <div className="mb-8">
          <Alert type="error" title="ስህተት / Submission Error" onDismiss={() => setGeneralError(null)}>
            {generalError}
          </Alert>
        </div>
      )}

      <form onSubmit={handleSubmit} className="space-y-8 bg-white p-6 sm:p-10 rounded-2xl border border-neutral-200 shadow-sm">
        {/* Section 1: Citizen Contact Information */}
        <div>
          <h3 className="text-base font-bold text-neutral-900 border-l-4 border-primary-700 pl-3 mb-4">
            1. የአቤቱታ አቅራቢው መረጃ / Complainant Details
          </h3>

          <div className="grid grid-cols-1 sm:grid-cols-3 gap-5">
            <Input
              label="ሙሉ ስም / Full Name"
              isRequired
              value={fullName}
              onChange={(e) => setFullName(e.target.value)}
              placeholder="e.g. Abebe Kebede"
              error={fieldErrors['full_name']}
            />
            <Input
              label="ኢሜይል / Email Address"
              type="email"
              isRequired
              value={email}
              onChange={(e) => setEmail(e.target.value)}
              placeholder="e.g. name@example.com"
              error={fieldErrors['email']}
            />
            <Input
              label="ስልክ ቁጥር / Phone Number"
              isRequired
              value={phone}
              onChange={(e) => setPhone(e.target.value)}
              placeholder="e.g. 0911000000"
              helperText="SMS confirmation will be sent here"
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
              ስሜና መረጃዬ ለተከሳሹ ወይም ለሶስተኛ ወገን እንዳይገለጽ (Keep my identity confidential from violator)
            </label>
          </div>
        </div>

        <hr className="border-neutral-100" />

        {/* Section 2: Violation Details */}
        <div>
          <h3 className="text-base font-bold text-neutral-900 border-l-4 border-primary-700 pl-3 mb-4">
            2. የደንብ ጥሰቱ መረጃ / Violation Classification
          </h3>

          <div className="grid grid-cols-1 sm:grid-cols-2 gap-5">
            <Select
              label="የጥሰቱ አይነት / Violation Category"
              isRequired
              value={complaintType}
              onChange={(e) => setComplaintType(e.target.value)}
              placeholder="ይምረጡ / Select Category"
              error={fieldErrors['complaint_type']}
              options={
                metadata?.complaint_types?.map((ct) => ({
                  value: ct.key || '',
                  label: ct.label_en || '',
                  labelAm: ct.label_am || '',
                })) || [
                  { value: 'illegal_construction', label: 'Illegal Construction', labelAm: 'ህገ-ወጥ ግንባታ' },
                  { value: 'land_invasion', label: 'Land Encroachment', labelAm: 'የመሬት ወረራ' },
                  { value: 'waste_disposal', label: 'Illegal Waste Disposal', labelAm: 'ህገ-ወጥ ቆሻሻ ማስወገድ' },
                  { value: 'noise_disturbance', label: 'Noise & Disturbance', labelAm: 'ጫጫታ እና ረብሻ' },
                  { value: 'road_obstruction', label: 'Road Obstruction', labelAm: 'የመንገድ እገዳ' },
                ]
              }
            />

            <Input
              label="የተፈጸመበት ቀን / Incident Date"
              type="date"
              isRequired
              value={incidentDate}
              onChange={(e) => setIncidentDate(e.target.value)}
              error={fieldErrors['incident_date']}
            />
          </div>
        </div>

        <hr className="border-neutral-100" />

        {/* Section 3: Geographic Location */}
        <div>
          <h3 className="text-base font-bold text-neutral-900 border-l-4 border-primary-700 pl-3 mb-4">
            3. የክስተቱ ቦታ / Incident Location
          </h3>

          <div className="grid grid-cols-1 sm:grid-cols-3 gap-5">
            <Select
              label="ክፍለ ከተማ / Sub-City"
              isRequired
              value={selectedSubCityId}
              onChange={(e) => handleSubCityChange(e.target.value)}
              placeholder="ክፍለ ከተማ ይምረጡ"
              error={fieldErrors['sub_city_id']}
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
              value={selectedWoredaId}
              onChange={(e) => setSelectedWoredaId(e.target.value)}
              options={availableWoredas.map((w) => ({
                value: w.id || 0,
                label: w.name_en || '',
                labelAm: w.name_am || '',
              }))}
            />

            <Input
              label="ዝርዝር ቦታ / Specific Landmark or Block"
              isRequired
              value={incidentLocation}
              onChange={(e) => setIncidentLocation(e.target.value)}
              placeholder="e.g. ቦሌ መድኃኒዓለም ጀርባ፣ ብሎክ 12"
              error={fieldErrors['incident_location']}
            />
          </div>
        </div>

        <hr className="border-neutral-100" />

        {/* Section 4: Complaint Description & Officer Details */}
        <div>
          <h3 className="text-base font-bold text-neutral-900 border-l-4 border-primary-700 pl-3 mb-4">
            4. የአቤቱታው ዝርዝር መግለጫ / Complaint Details
          </h3>

          <div className="space-y-5">
            <Input
              label="የአቤቱታው ርዕስ / Subject Title"
              isRequired
              value={subject}
              onChange={(e) => setSubject(e.target.value)}
              placeholder="e.g. በህገ-ወጥ መንገድ የተዘጋ የህዝብ መተላለፊያ መንገድ"
              error={fieldErrors['subject']}
            />

            <Textarea
              label="ዝርዝር ማብራሪያ / Detailed Description"
              isRequired
              rows={5}
              value={description}
              onChange={(e) => setDescription(e.target.value)}
              placeholder="የተፈጸመውን የደንብ ጥሰት በዝርዝር፣ የተሳተፉ ሰዎችን ወይም ድርጅቶችን ሁኔታ ይግለጹ..."
              error={fieldErrors['description']}
            />

            <div className="grid grid-cols-1 sm:grid-cols-3 gap-5">
              <Select
                label="አስቸኳይነት / Priority"
                value={priority}
                onChange={(e) => setPriority(e.target.value as any)}
                options={[
                  { value: 'low', label: 'Low (መደበኛ)' },
                  { value: 'medium', label: 'Medium (መካከለኛ)' },
                  { value: 'high', label: 'High (አስቸኳይ)' },
                  { value: 'critical', label: 'Critical (እጅግ ከፍተኛ)' },
                ]}
              />

              <Input
                label="የባለሙያ ስም (ካለ) / Officer Involved (Optional)"
                value={officerName}
                onChange={(e) => setOfficerName(e.target.value)}
                placeholder="Optional"
              />

              <Input
                label="የባጅ ቁጥር / Badge Number (Optional)"
                value={officerBadge}
                onChange={(e) => setOfficerBadge(e.target.value)}
                placeholder="Optional"
              />
            </div>
          </div>
        </div>

        <hr className="border-neutral-100" />

        {/* Section 5: Evidence Attachments */}
        <div>
          <h3 className="text-base font-bold text-neutral-900 border-l-4 border-primary-700 pl-3 mb-4">
            5. የማስረጃ ፎቶዎችና ሰነዶች / Supporting Evidence
          </h3>

          <FileUploader
            files={attachments}
            onChange={(files) => setAttachments(files)}
            maxFiles={5}
            maxSizeMb={10}
            helperText="Upload photos of violation, contracts, or notices (PNG, JPG, PDF up to 10MB each)"
          />
        </div>

        {/* Action Button */}
        <div className="pt-4 flex flex-col sm:flex-row items-center justify-between gap-4">
          <p className="text-xs text-neutral-500">
            አቤቱታውን በማስገባትዎ ህጋዊ ሀላፊነት ያለውን መረጃ መስጠትዎን ያረጋግጣሉ።
          </p>

          <Button type="submit" size="lg" isLoading={isSubmitting} className="w-full sm:w-auto px-8">
            አቤቱታውን አስገባ / Submit Complaint
          </Button>
        </div>
      </form>

      {/* Success Modal */}
      {successTicket && (
        <Modal
          isOpen={Boolean(successTicket)}
          onClose={() => setSuccessTicket(null)}
          title="አቤቱታዎ በተሳካ ሁኔታ ተመዝግቧል"
          titleAm="Complaint Successfully Registered"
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
                የክትትል ቲኬት ቁጥር / Tracking Ticket
              </span>
              <div className="text-3xl font-extrabold text-primary-900 font-mono tracking-wider mt-1 select-all bg-neutral-50 p-2.5 rounded-xl border border-neutral-200 inline-block">
                {successTicket}
              </div>
            </div>

            <p className="text-xs text-neutral-600 leading-relaxed max-w-sm mx-auto">
              አቤቱታዎ በሲስተሙ ተመዝግቦ ለሚመለከተው ክፍለ ከተማ ተመድቧል። የማረጋገጫ መልዕክት በስልክ ቁጥርዎ ደርሶዎታል።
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
