'use client';

import React, { useState } from 'react';
import { Button, Input, Textarea, Alert } from '@icams/shared';
import { useLanguage } from '@/context/LanguageContext';

export default function ContactPage() {
  const { locale, t } = useLanguage();
  const [name, setName] = useState('');
  const [email, setEmail] = useState('');
  const [phone, setPhone] = useState('');
  const [message, setMessage] = useState('');
  const [isSent, setIsSent] = useState(false);

  const subCityOffices = [
    {
      nameAm: 'ቦሌ ክፍለ ከተማ',
      nameEn: 'Bole Sub-City',
      nameOm: 'Kutaa Magaalaa Boolee',
      phone: '011-662-1100',
      locationAm: 'መድኃኒዓለም አደባባይ አጠገብ',
      locationEn: 'Near Medhanealem Square',
    },
    {
      nameAm: 'የካ ክፍለ ከተማ',
      nameEn: 'Yeka Sub-City',
      nameOm: 'Kutaa Magaalaa Yakkawwa',
      phone: '011-646-2200',
      locationAm: 'ኮተቤ ብረታብረት ፊት ለፊት',
      locationEn: 'Opposite Kotebe Metal Works',
    },
    {
      nameAm: 'ቂርቆስ ክፍለ ከተማ',
      nameEn: 'Kirkos Sub-City',
      nameOm: 'Kutaa Magaalaa Qirqoos',
      phone: '011-467-3300',
      locationAm: 'ለገሃር አጠገብ',
      locationEn: 'Near Legehar',
    },
    {
      nameAm: 'አራዳ ክፍለ ከተማ',
      nameEn: 'Arada Sub-City',
      nameOm: 'Kutaa Magaalaa Aradaa',
      phone: '011-155-4400',
      locationAm: 'ፒያሳ፣ ቴዎድሮስ አደባባይ',
      locationEn: 'Piazza, Tewodros Square',
    },
    {
      nameAm: 'አዲስ ከተማ ክፍለ ከተማ',
      nameEn: 'Addis Ketema',
      nameOm: 'Kutaa Magaalaa Haaraa',
      phone: '011-277-5500',
      locationAm: 'መርካቶ ተራ',
      locationEn: 'Merkato District',
    },
    {
      nameAm: 'ልደታ ክፍለ ከተማ',
      nameEn: 'Lideta Sub-City',
      nameOm: 'Kutaa Magaalaa Lidataa',
      phone: '011-551-6600',
      locationAm: 'ባልቻ አደባባይ አጠገብ',
      locationEn: 'Near Balcha Square',
    },
    {
      nameAm: 'ንፋስ ስልክ ላፍቶ',
      nameEn: 'Nifas Silk Lafto',
      nameOm: 'Kutaa Magaalaa Nifas Silk Laaftoo',
      phone: '011-442-7700',
      locationAm: 'ሳሪስ አቦ አጠገብ',
      locationEn: 'Near Saris Abo',
    },
    {
      nameAm: 'ኮልፌ ቀራኒዮ',
      nameEn: 'Kolfe Keranio',
      nameOm: 'Kutaa Magaalaa Kolfee Qaraaniyoo',
      phone: '011-279-8800',
      locationAm: 'አጠና ተራ',
      locationEn: 'Atena Tera District',
    },
    {
      nameAm: 'ጉለሌ ክፍለ ከተማ',
      nameEn: 'Gulele Sub-City',
      nameOm: 'Kutaa Magaalaa Gullallee',
      phone: '011-123-9900',
      locationAm: 'ሺሮ ሜዳ መንገድ',
      locationEn: 'Shiro Meda Road',
    },
    {
      nameAm: 'አቃቂ ቃሊቲ',
      nameEn: 'Akaky Kaliti',
      nameOm: 'Kutaa Magaalaa Aqaaqii Qaallittii',
      phone: '011-434-1010',
      locationAm: 'ቃሊቲ ማረሚያ ፊት ለፊት',
      locationEn: 'Opposite Kaliti Facility',
    },
    {
      nameAm: 'ለሚ ኩራ ክፍለ ከተማ',
      nameEn: 'Lemi Kura Sub-City',
      nameOm: 'Kutaa Magaalaa Lammii Kuuraa',
      phone: '011-678-2020',
      locationAm: 'አያት አደባባይ',
      locationEn: 'Ayat Square',
    },
  ];

  const handleSend = (e: React.FormEvent) => {
    e.preventDefault();
    setIsSent(true);
  };

  return (
    <div className="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 py-12 text-left space-y-12">
      <div className="text-center space-y-3 max-w-3xl mx-auto">
        <div className="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-primary-100 text-primary-900 text-xs font-semibold">
          {t('የአድራሻና የመረጃ ማዕከል', 'Contact & Information Directory', 'Giddu-gala Odeeffannoofi Quunnamtii', 'ማእከል ሓበሬታን ርክብን')}
        </div>
        <h1 className="text-3xl sm:text-4xl font-extrabold text-primary-950 font-ethiopic">
          {t('አድራሻ እና የክፍለ ከተማ ቢሮዎች', 'Headquarters & Sub-City Directory', 'Waajjiraalee Kutaa Magaalaafi Teessoo', 'ኣድራሻን ኣብያተ ጽሕፈት ክፍለ ከተማታትን')}
        </h1>
        <p className="text-sm text-neutral-600">
          {t(
            'የአዲስ አበባ ደንብ ማስከበር ባለስልጣን ዋና መስሪያ ቤት እና የ11ዱ ክፍለ ከተሞች ቅርንጫፍ ጽህፈት ቤቶች አድራሻ።',
            'Contact the Addis Ababa Law Enforcement Authority headquarters and 11 sub-city branch directorates.',
            'Teessoo waajjira muummeefi dameewwan kutaa magaalaa 11 Abbaa Taayitaa Dambii Magaalaa Finfinnee.',
            'ናይ ኣዲስ ኣበባ ባለስልጣን ምክባር ደንቢ ዋና ቤት ጽሕፈትን ናይ 11 ክፍለ ከተማታት ጨንፈር ኣብያተ ጽሕፈትን ኣድራሻ።'
          )}
        </p>
      </div>

      <div className="grid grid-cols-1 lg:grid-cols-3 gap-8">
        {/* Left Column: Headquarters Info */}
        <div className="space-y-6">
          <div className="bg-primary-900 text-white rounded-2xl p-7 shadow-sm space-y-5">
            <h3 className="text-lg font-bold font-ethiopic text-accent-400">
              {t('ዋና መስሪያ ቤት', 'Central Headquarters', 'Waajjira Muummee', 'ቀንዲ ቤት ጽሕፈት')}
            </h3>

            <div className="space-y-3 text-xs leading-relaxed">
              <p>
                {t(
                  '📍 ፒያሳ፣ ከከተማው ማዘጋጃ ቤት አጠገብ፣ አዲስ አበባ፣ ኢትዮጵያ',
                  '📍 Piazza, Adjacent to City Hall, Addis Ababa, Ethiopia',
                  '📍 Piyaasaa, Galma Magaalaa Cinaa, Finfinnee, Itoophiyaa',
                  '📍 ፒያሳ፣ ጥቓ ማዘጋጃ ቤት፣ ኣዲስ ኣበባ፣ ኢትዮጵያ'
                )}
              </p>
              <p>📧 contact@aalea.gov.et</p>
              <p>🌐 denb.addisababa.gov.et</p>
            </div>

            <hr className="border-primary-800" />

            <div className="space-y-2">
              <span className="text-xs text-neutral-400 block font-ethiopic">
                {t('የአደጋና አፋጣኝ ጥሪ (24/7)', 'Emergency Hotline (24/7)', 'Waamicha Balaa Ariifachiisaa (24/7)', 'ናይ ሓደጋን ህጹጽን ጻውዒት (24/7)')}
              </span>
              <a href="tel:991" className="text-2xl font-extrabold text-accent-400 font-mono hover:underline">
                991
              </a>
            </div>

            <div>
              <span className="text-xs text-neutral-400 block font-ethiopic">
                {t('የደንብ ጥሰት ቀጥታ ስልክ መስመር', 'Direct Enforcement Inquiry Line', 'Sarara Bilbila Dambii Darbaa', 'ቀጥታ ናይ ደንቢ ጥሕሰት ስልኪ መስመር')}
              </span>
              <a href="tel:0111264444" className="text-lg font-bold text-white font-mono hover:underline">
                011-126-4444
              </a>
            </div>
          </div>

          <div className="bg-white rounded-2xl p-6 border border-neutral-200 shadow-xs space-y-2 text-xs text-neutral-600">
            <h4 className="font-bold text-neutral-900 text-sm font-ethiopic">
              {t('የህዝብ አገልግሎት ሰዓት', 'Citizen Service Hours', 'Sa\'aatii Tajaajila Uummataa', 'ናይ ህዝቢ ኣገልግሎት ሰዓታት')}
            </h4>
            <p>
              {t(
                'ሰኞ እስከ አርብ፡ ጠዋት 2:30 - 6:30 | ከሰዓት 7:30 - 11:30',
                'Monday to Friday: 8:30 AM - 12:30 PM | 1:30 PM - 5:30 PM',
                'Wiixata hanga Jimaataatti: Ganama 2:30 - 6:30 | Waaree Booda 7:30 - 11:30',
                'ሰኑይ ክሳብ ዓርቢ፡ ንጉሆ 2:30 - 6:30 | ድሕሪ ቐትሪ 7:30 - 11:30'
              )}
            </p>
            <p className="text-neutral-400">
              {t(
                'ቅዳሜ እና እሁድ የመስክ አስቸኳይ ተረኛ ቡድኖች በ991 ጥሪ ብቻ ይንቀሳቀሳሉ።',
                'Weekend emergency squads respond 24/7 via hotline 991.',
                'Sanbataafi Dilbata gareen dirree waamicha 991 qofaan socho\'a.',
                'ቀዳምን ሰንበትን ናይ ባይታ ህጹጽ ጓንታታት ብ991 ጥራይ ይነቀሳቐሱ።'
              )}
            </p>
          </div>
        </div>

        {/* Right Column: Inquiry Message Form */}
        <div className="lg:col-span-2 bg-white rounded-2xl p-7 sm:p-9 border border-neutral-200 shadow-sm space-y-6">
          <h3 className="text-xl font-bold text-neutral-900 font-ethiopic">
            {t('መልዕክት ወይም ጥያቄ ይላኩ', 'Send an Inquiry or Message', 'Ergaa ykn Gaaffii Ergaa', 'መልእኽቲ ወይ ሕቶ ስደዱ')}
          </h3>

          {isSent ? (
            <Alert type="success" title={t('መልዕክትዎ ደርሶናል!', 'Message Received!', 'Ergaan Keessan Gaheera!', 'መልእኽትኹም በጺሑና ኣሎ!')}>
              {t(
                'መልዕክትዎ ለህዝብ ግንኙነትና ቅሬታ ሰሚ ክፍል ተላልፏል። በተቻለ ፍጥነት ምላሽ ይሰጥዎታል።',
                'Your message has been routed to the Public Relations & Citizens Affairs unit. A response will be provided promptly.',
                'Ergaan keessan kutaa dhimma uummataatti darbeera. Yeroo dhiyootti deebiin ni kennama.',
                'መልእኽትኹም ንክፍሊ ህዝባዊ ርክብን ጥርዓን ሰማዕን ተመሓላሊፉ ኣሎ። ብዝተኻእለ መጠን ቀልጢፍና ክንምልሰልኩም ኢና።'
              )}
            </Alert>
          ) : (
            <form onSubmit={handleSend} className="space-y-5">
              <div className="grid grid-cols-1 sm:grid-cols-2 gap-5">
                <Input
                  label={t('ስም', 'Full Name', 'Maqaa', 'ስም')}
                  isRequired
                  value={name}
                  onChange={(e) => setName(e.target.value)}
                  placeholder={t('ምሳሌ፥ አበበ', 'e.g. Abebe', 'Fkn: Abbabaa', 'ንኣብነት፦ ኣበበ')}
                />
                <Input
                  label={t('ስልክ ቁጥር', 'Phone Number', 'Bilbila', 'ቁጽሪ ስልኪ')}
                  isRequired
                  value={phone}
                  onChange={(e) => setPhone(e.target.value)}
                  placeholder={t('ምሳሌ፥ 0911000000', 'e.g. 0911000000', 'Fkn: 0911000000', 'ንኣብነት፦ 0911000000')}
                />
              </div>

              <Input
                label={t('ኢሜይል', 'Email Address', 'Imeelii', 'ኢሜይል')}
                type="email"
                value={email}
                onChange={(e) => setEmail(e.target.value)}
                placeholder={t('ምሳሌ፥ name@example.com', 'e.g. name@example.com', 'Fkn: name@example.com', 'ንኣብነት፦ name@example.com')}
              />

              <Textarea
                label={t('መልዕክት', 'Message', 'Ergaa', 'መልእኽቲ')}
                isRequired
                rows={4}
                value={message}
                onChange={(e) => setMessage(e.target.value)}
                placeholder={t('ጥያቄዎትን ወይም አስተያየትዎትን እዚህ ያስፍሩ...', 'Type your question, inquiry, or suggestion here...', 'Gaaffii ykn yaada keessan asitti barreessaa...', 'ሕቶኹም ወይ ርእይቶኹም ኣብዚ ጸሓፉ...')}
              />

              <div className="flex justify-end">
                <Button type="submit" size="md" className="px-6">
                  {t('መልዕክት ላክ', 'Send Message', 'Ergaa Ergi', 'መልእኽቲ ስደዱ')}
                </Button>
              </div>
            </form>
          )}
        </div>
      </div>

      {/* Sub-City Offices Directory */}
      <div className="pt-6">
        <h3 className="text-2xl font-bold text-neutral-900 font-ethiopic mb-6 text-center sm:text-left">
          {t(
            'የ11ዱ ክፍለ ከተሞች የደንብ ማስከበር ጽህፈት ቤቶች',
            'Sub-City Enforcement Directorates (11 Districts)',
            'Waajjiraalee Dambii Kabachiisaa Kutaalee Magaalaa 11',
            'ናይ 11 ክፍለ ከተማታት ቤት ጽሕፈት ምክባር ደንቢ'
          )}
        </h3>

        <div className="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
          {subCityOffices.map((sc, i) => (
            <div
              key={i}
              className="bg-white p-5 rounded-xl border border-neutral-200/80 shadow-xs hover:border-primary-400 transition-colors space-y-2 text-xs"
            >
              <div className="flex items-center justify-between">
                <h4 className="font-bold text-sm text-neutral-900 font-ethiopic">
                  {locale === 'en' ? sc.nameEn : (locale === 'om' ? (sc.nameOm || sc.nameAm) : sc.nameAm)}
                </h4>
                <span className="text-[11px] font-semibold text-primary-800">
                  {locale === 'en' ? sc.nameAm : sc.nameEn}
                </span>
              </div>
              <p className="text-neutral-500">
                📍 {locale === 'en' ? sc.locationEn : sc.locationAm}
              </p>
              <div className="pt-1 flex items-center gap-1.5 font-mono text-primary-900 font-semibold">
                <span>📞</span>
                <a href={`tel:${sc.phone.replace(/-/g, '')}`} className="hover:underline">
                  {sc.phone}
                </a>
              </div>
            </div>
          ))}
        </div>
      </div>
    </div>
  );
}
