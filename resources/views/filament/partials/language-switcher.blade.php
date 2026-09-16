@php
    $currentLocale = app()->getLocale();
    $supportedLocales = config('app.supported_locales', ['en', 'am']);
    $labels = [
        'en' => 'ENG',
        'am' => 'AMH',
    ];
@endphp

<div class="flex items-center gap-1.5 px-2">
    @foreach($supportedLocales as $locale)
        @php
            $isActive = $currentLocale === $locale;
            $abbr = $labels[$locale] ?? strtoupper($locale);
        @endphp
        <a
            href="{{ route('locale.switch', ['locale' => $locale]) }}"
            style="{{ $isActive ? 'background-color: #ffffff !important; color: #0c66be !important; font-weight: 800 !important;' : 'background-color: rgba(255, 255, 255, 0.2) !important; color: #ffffff !important; font-weight: 600 !important;' }}"
            class="inline-flex items-center justify-center rounded-full px-3 py-1 text-xs tracking-wider transition-all shadow-sm hover:bg-white/30 border border-white/30"
        >
            {{ $abbr }}
        </a>
    @endforeach
</div>
