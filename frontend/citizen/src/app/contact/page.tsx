'use client';

import React, { useState } from 'react';
import { Button, Input, Textarea, Alert } from '@icams/shared';

export default function ContactPage() {
  const [name, setName] = useState('');
  const [email, setEmail] = useState('');
  const [phone, setPhone] = useState('');
  const [message, setMessage] = useState('');
  const [isSent, setIsSent] = useState(false);

  const subCityOffices = [
    { nameAm: 'ቦሌ ክፍለ ከተማ', nameEn: 'Bole Sub-City', phone: '011-662-1100', location: 'መድኃኒዓለም አደባባይ አጠገብ' },
    { nameAm: 'የካ ክፍለ ከተማ', nameEn: 'Yeka Sub-City', phone: '011-646-2200', location: 'ኮተቤ ብረታብረት ፊት ለፊት' },
    { nameAm: 'ቂርቆስ ክፍለ ከተማ', nameEn: 'Kirkos Sub-City', phone: '011-467-3300', location: 'ለገሃር አጠገብ' },
    { nameAm: 'አራዳ ክፍለ ከተማ', nameEn: 'Arada Sub-City', phone: '011-155-4400', location: 'ፒያሳ፣ ቴዎድሮስ አደባባይ' },
    { nameAm: 'አዲስ ከተማ ክፍለ ከተማ', nameEn: 'Addis Ketema', phone: '011-277-5500', location: 'መርካቶ ተራ' },
    { nameAm: 'ልደታ ክፍለ ከተማ', nameEn: 'Lideta Sub-City', phone: '011-551-6600', location: 'ባልቻ አደባባይ አጠገብ' },
    { nameAm: 'ንፋስ ስልክ ላፍቶ', nameEn: 'Nifas Silk Lafto', phone: '011-442-7700', location: 'ሳሪስ አቦ አጠገብ' },
    { nameAm: 'ኮልፌ ቀራኒዮ', nameEn: 'Kolfe Keranio', phone: '011-279-8800', location: 'አጠና ተራ' },
    { nameAm: 'ጉለሌ ክፍለ ከተማ', nameEn: 'Gulele Sub-City', phone: '011-123-9900', location: 'ሺሮ ሜዳ መንገድ' },
    { nameAm: 'አቃቂ ቃሊቲ', nameEn: 'Akaky Kaliti', phone: '011-434-1010', location: 'ቃሊቲ ማረሚያ ፊት ለፊት' },
    { nameAm: 'ለሚ ኩራ ክፍለ ከተማ', nameEn: 'Lemi Kura Sub-City', phone: '011-678-2020', location: 'አያት አደባባይ' },
  ];

  const handleSend = (e: React.FormEvent) => {
    e.preventDefault();
    setIsSent(true);
  };

  return (
    <div className="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 py-12 text-left space-y-12">
      <div className="text-center space-y-3 max-w-3xl mx-auto">
        <div className="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-primary-100 text-primary-900 text-xs font-semibold">
          የአድራሻና የመረጃ ማዕከል
        </div>
        <h1 className="text-3xl sm:text-4xl font-extrabold text-primary-950 font-ethiopic">
          አድራሻ እና የክፍለ ከተማ ቢሮዎች
        </h1>
        <p className="text-sm text-neutral-600">
          Contact the Addis Ababa Law Enforcement Authority headquarters and 11 sub-city branch directorates.
        </p>
      </div>

      <div className="grid grid-cols-1 lg:grid-cols-3 gap-8">
        {/* Left Column: Headquarters Info */}
        <div className="space-y-6">
          <div className="bg-primary-900 text-white rounded-2xl p-7 shadow-sm space-y-5">
            <h3 className="text-lg font-bold font-ethiopic text-accent-400">
              ዋና መስሪያ ቤት / Central Headquarters
            </h3>

            <div className="space-y-3 text-xs leading-relaxed">
              <p>📍 ፒያሳ፣ ከከተማው ማዘጋጃ ቤት አጠገብ፣ አዲስ አበባ፣ ኢትዮጵያ</p>
              <p>📍 Piazza, Adjacent to City Hall, Addis Ababa, Ethiopia</p>
              <p>📧 ኢሜይል: contact@aalea.gov.et</p>
              <p>🌐 ፖርታል: denb.addisababa.gov.et</p>
            </div>

            <hr className="border-primary-800" />

            <div className="space-y-2">
              <span className="text-xs text-neutral-400 block font-ethiopic">የአደጋና አፋጣኝ ጥሪ (24/7)</span>
              <a href="tel:991" className="text-2xl font-extrabold text-accent-400 font-mono hover:underline">
                991
              </a>
            </div>

            <div>
              <span className="text-xs text-neutral-400 block font-ethiopic">የደንብ ጥሰት ቀጥታ ስልክ መስመር</span>
              <a href="tel:0111264444" className="text-lg font-bold text-white font-mono hover:underline">
                011-126-4444
              </a>
            </div>
          </div>

          <div className="bg-white rounded-2xl p-6 border border-neutral-200 shadow-xs space-y-2 text-xs text-neutral-600">
            <h4 className="font-bold text-neutral-900 text-sm font-ethiopic">የህዝብ አገልግሎት ሰዓት</h4>
            <p>ሰኞ እስከ አርብ፡ ጠዋት 2:30 - 6:30 | ከሰዓት 7:30 - 11:30</p>
            <p className="text-neutral-400">ቅዳሜ እና እሁድ የመስክ አስቸኳይ ተረኛ ቡድኖች በ991 ጥሪ ብቻ ይንቀሳቀሳሉ።</p>
          </div>
        </div>

        {/* Right Column: Inquiry Message Form */}
        <div className="lg:col-span-2 bg-white rounded-2xl p-7 sm:p-9 border border-neutral-200 shadow-sm space-y-6">
          <h3 className="text-xl font-bold text-neutral-900 font-ethiopic">
            መልዕክት ወይም ጥያቄ ይላኩ / Send an Inquiry
          </h3>

          {isSent ? (
            <Alert type="success" title="መልዕክትዎ ደርሶናል!">
              መልዕክትዎ ለህዝብ ግንኙነትና ቅሬታ ሰሚ ክፍል ተላልፏል። በተቻለ ፍጥነት ምላሽ ይሰጥዎታል።
            </Alert>
          ) : (
            <form onSubmit={handleSend} className="space-y-5">
              <div className="grid grid-cols-1 sm:grid-cols-2 gap-5">
                <Input
                  label="ስም / Name"
                  isRequired
                  value={name}
                  onChange={(e) => setName(e.target.value)}
                  placeholder="e.g. Abebe"
                />
                <Input
                  label="ስልክ ቁጥር / Phone"
                  isRequired
                  value={phone}
                  onChange={(e) => setPhone(e.target.value)}
                  placeholder="0911..."
                />
              </div>

              <Input
                label="ኢሜይል / Email"
                type="email"
                value={email}
                onChange={(e) => setEmail(e.target.value)}
                placeholder="name@example.com"
              />

              <Textarea
                label="መልዕክት / Message"
                isRequired
                rows={4}
                value={message}
                onChange={(e) => setMessage(e.target.value)}
                placeholder="ጥያቄዎትን ወይም አስተያየትዎትን እዚህ ያስፍሩ..."
              />

              <div className="flex justify-end">
                <Button type="submit" size="md" className="px-6">
                  መልዕክት ላክ / Send Message
                </Button>
              </div>
            </form>
          )}
        </div>
      </div>

      {/* Sub-City Offices Directory */}
      <div className="pt-6">
        <h3 className="text-2xl font-bold text-neutral-900 font-ethiopic mb-6 text-center sm:text-left">
          የ11ዱ ክፍለ ከተሞች የደንብ ማስከበር ጽህፈት ቤቶች
        </h3>

        <div className="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
          {subCityOffices.map((sc, i) => (
            <div
              key={i}
              className="bg-white p-5 rounded-xl border border-neutral-200/80 shadow-xs hover:border-primary-400 transition-colors space-y-2 text-xs"
            >
              <div className="flex items-center justify-between">
                <h4 className="font-bold text-sm text-neutral-900 font-ethiopic">{sc.nameAm}</h4>
                <span className="text-[11px] font-semibold text-primary-800">{sc.nameEn}</span>
              </div>
              <p className="text-neutral-500">📍 {sc.location}</p>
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
