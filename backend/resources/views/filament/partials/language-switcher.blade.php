@php
    $currentLocale = app()->getLocale();
    $rawReturnUri = request()->getRequestUri();
    
    // Clean out existing ?locale= or &locale= from returnUri so we don't accumulate duplicates
    $cleanUri = preg_replace('/([?&])locale=[^&]+(&|$)/', '$1', $rawReturnUri);
    $cleanUri = rtrim($cleanUri, '?&');
    if (empty($cleanUri)) {
        $cleanUri = '/admin';
    }

    $localeNames = [
        'en' => 'English',
        'am' => 'አማርኛ',
        'om' => 'Afaan Oromoo',
        'ti' => 'ትግርኛ',
    ];

    $currentLabel = $localeNames[$currentLocale] ?? 'English';
@endphp

<div 
    x-data="{ open: false }" 
    class="fi-lang-pill-container"
    x-cloak
    style="position: relative; display: inline-flex; align-items: center; margin-right: 0.75rem; z-index: 50;"
>
    {{-- Main Pill Button (Exact match to reference pill design) --}}
    <button
        type="button"
        @click="open = !open"
        class="fi-lang-pill-btn"
        aria-expanded="false"
        aria-haspopup="true"
        title="Select Language / ቋንቋ ይምረጡ / Afaan Filadhaa / ቋንቋ ምረጹ"
        style="display: inline-flex; align-items: center; justify-content: center; height: 34px; max-height: 34px; padding: 0 13px 0 10px; border-radius: 9999px; background-color: #ffffff; color: #000000; border: 1.5px solid #000000; font-size: 13px; font-weight: 600; letter-spacing: -0.01em; gap: 7px; cursor: pointer; text-decoration: none; box-shadow: 0 1px 3px rgba(0, 0, 0, 0.1); line-height: 1; outline: none; user-select: none; box-sizing: border-box;"
    >
        {{-- Circular Wireframe Globe Icon --}}
        <svg 
            class="fi-lang-globe-icon" 
            viewBox="0 0 24 24" 
            fill="none" 
            stroke="#000000" 
            stroke-width="1.8" 
            stroke-linecap="round" 
            stroke-linejoin="round"
            style="width: 18px !important; height: 18px !important; min-width: 18px !important; max-width: 18px !important; min-height: 18px !important; max-height: 18px !important; display: block !important; flex-shrink: 0 !important; color: #000000 !important;"
        >
            <circle cx="12" cy="12" r="10"></circle>
            <line x1="2" y1="12" x2="22" y2="12"></line>
            <path d="M12 2a15.3 15.3 0 0 1 4 10 15.3 15.3 0 0 1-4 10 15.3 15.3 0 0 1-4-10 15.3 15.3 0 0 1 4-10z"></path>
        </svg>

        {{-- Current Language Label --}}
        <span style="color: #000000 !important; font-size: 13px !important; font-weight: 600 !important; line-height: 1 !important;">
            {{ $currentLabel }}
        </span>

        {{-- Chevron Down Icon --}}
        <svg 
            class="fi-lang-chevron-icon" 
            viewBox="0 0 24 24" 
            fill="none" 
            stroke="#000000" 
            stroke-width="2.5" 
            stroke-linecap="round" 
            stroke-linejoin="round"
            style="width: 11px !important; height: 11px !important; min-width: 11px !important; max-width: 11px !important; min-height: 11px !important; max-height: 11px !important; display: block !important; flex-shrink: 0 !important; color: #000000 !important;"
            :style="open ? 'transform: rotate(180deg);' : 'transform: rotate(0deg);'"
        >
            <path d="m6 9 6 6 6-6"></path>
        </svg>
    </button>

    {{-- Dropdown Menu --}}
    <div
        x-show="open"
        @click.outside="open = false"
        x-transition:enter="transition ease-out duration-100"
        x-transition:enter-start="transform opacity-0 scale-95"
        x-transition:enter-end="transform opacity-100 scale-100"
        x-transition:leave="transition ease-in duration-75"
        x-transition:leave-start="transform opacity-100 scale-100"
        x-transition:leave-end="transform opacity-0 scale-95"
        class="fi-lang-dropdown"
        style="position: absolute !important; right: 0 !important; top: calc(100% + 6px) !important; min-width: 155px !important; background-color: #ffffff !important; border: 1.5px solid #000000 !important; border-radius: 14px !important; padding: 5px !important; box-shadow: 0 10px 25px -5px rgba(0, 0, 0, 0.2), 0 8px 10px -6px rgba(0, 0, 0, 0.1) !important; z-index: 999999 !important; display: none;"
    >
        @foreach($localeNames as $code => $label)
            @php
                $isActive = ($currentLocale === $code);
                $switchUrl = '/locale/' . $code . '?return_url=' . rawurlencode($cleanUri);
            @endphp
            <a
                href="{{ $switchUrl }}"
                data-navigate-ignore="true"
                wire:navigate.skip
                x-on:click="window.location.assign('{{ $switchUrl }}'); $event.preventDefault();"
                class="fi-lang-dropdown-item {{ $isActive ? 'is-active' : '' }}"
                style="display: flex !important; align-items: center !important; justify-content: space-between !important; width: 100% !important; padding: 8px 12px !important; border-radius: 8px !important; font-size: 13px !important; font-weight: {{ $isActive ? '700' : '500' }} !important; color: #000000 !important; text-decoration: none !important; cursor: pointer !important; box-sizing: border-box !important; line-height: 1.2 !important; background-color: {{ $isActive ? '#f1f5f9' : 'transparent' }} !important;"
            >
                <span style="color: #000000 !important;">{{ $label }}</span>
                @if($isActive)
                    <svg style="width: 14px !important; height: 14px !important; stroke: #000000 !important; stroke-width: 2.5 !important; flex-shrink: 0 !important;" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"></path>
                    </svg>
                @endif
            </a>
        @endforeach
    </div>
</div>
