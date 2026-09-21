{{-- Custom Logout Confirmation Modal --}}
<div id="logout-modal-backdrop"
     x-data="logoutModal()"
     @open-logout-modal.window="open()"
     x-show="show"
     x-transition:enter="transition ease-out duration-200"
     x-transition:enter-start="opacity-0"
     x-transition:enter-end="opacity-100"
     x-transition:leave="transition ease-in duration-150"
     x-transition:leave-start="opacity-100"
     x-transition:leave-end="opacity-0"
     style="display: none; position: fixed; top: 0; left: 0; right: 0; bottom: 0; width: 100vw; height: 100vh; z-index: 999999; background: rgba(15,23,42,0.45); backdrop-filter: blur(4px); -webkit-backdrop-filter: blur(4px);">

    {{-- Centering wrapper --}}
    <div style="display: flex; align-items: center; justify-content: center; width: 100%; height: 100%; padding: 1rem;">

        {{-- Card --}}
        <div @click.outside="close()"
             x-transition:enter="transition ease-out duration-200"
             x-transition:enter-start="opacity-0 transform scale-95"
             x-transition:enter-end="opacity-100 transform scale-100"
             style="background: #fff; border-radius: 1rem; padding: 1.75rem; width: 100%; max-width: 24rem; box-shadow: 0 25px 50px -12px rgba(0,0,0,0.25); border: 1px solid #e2e8f0;">

            {{-- Header row --}}
            <div style="display: flex; align-items: center; gap: 1rem; margin-bottom: 1.5rem;">
                <div style="display: flex; align-items: center; justify-content: center; width: 3rem; height: 3rem; border-radius: 9999px; background: #fef2f2; color: #ef4444; flex-shrink: 0;">
                    <svg style="width: 1.5rem; height: 1.5rem;" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1" />
                    </svg>
                </div>
                <div>
                    <h3 style="margin: 0; font-size: 1.125rem; font-weight: 700; color: #111827; line-height: 1.2;">{{ __('Sign Out') }}</h3>
                    <p style="margin: 4px 0 0 0; font-size: 0.875rem; color: #6b7280;">{{ __('Are you sure you want to sign out?') }}</p>
                </div>
            </div>

            {{-- Buttons --}}
            <div style="display: flex; gap: 0.75rem;">
                <button type="button" @click="close()"
                        style="flex: 1; padding: 0.625rem 1rem; background: #fff; color: #374151; font-weight: 600; font-size: 0.875rem; border-radius: 0.75rem; border: 1px solid #d1d5db; cursor: pointer; transition: background 0.15s;"
                        onmouseover="this.style.background='#f9fafb'" onmouseout="this.style.background='#fff'">
                    {{ __('Cancel') }}
                </button>
                <button type="button" @click="confirmLogout()"
                        style="flex: 1; padding: 0.625rem 1rem; background: #ef4444; color: #fff; font-weight: 600; font-size: 0.875rem; border-radius: 0.75rem; border: none; cursor: pointer; box-shadow: 0 4px 6px -1px rgba(239,68,68,0.3); transition: background 0.15s;"
                        onmouseover="this.style.background='#dc2626'" onmouseout="this.style.background='#ef4444'">
                    {{ __('Sign Out') }}
                </button>
            </div>
        </div>
    </div>
</div>


<script data-navigate-once>
    // Register the Alpine component
    document.addEventListener('alpine:init', () => {
        Alpine.data('logoutModal', () => ({
            show: false,
            open()  { this.show = true;  },
            close() { this.show = false; },
            confirmLogout() {
                this.show = false;
                // Always use a fresh native form to bypass Livewire SPA completely
                const f = document.createElement('form');
                f.method = 'POST';
                f.action = '/admin/logout';
                f.setAttribute('data-turbo', 'false');        // skip Turbo
                f.setAttribute('wire:ignore', '');             // skip Livewire
                f.setAttribute('data-navigate-ignore', '');    // skip SPA navigate
                f.dataset.confirmed = 'true';
                const csrf = document.querySelector('meta[name="csrf-token"]');
                if (csrf) {
                    const t = document.createElement('input');
                    t.type = 'hidden'; t.name = '_token'; t.value = csrf.content;
                    f.appendChild(t);
                }
                document.body.appendChild(f);
                f.submit();
            }
        }));
    });

    // Intercept clicks on the logout button using the CAPTURE phase
    // so we fire BEFORE Livewire / Alpine can process the click.
    document.addEventListener('click', function (e) {
        const btn = e.target.closest('button, a');
        if (!btn) return;

        const form = btn.closest('form');
        if (form && form.action && form.action.includes('logout') && !form.dataset.confirmed) {
            e.preventDefault();
            e.stopImmediatePropagation();
            window._logoutForm = form;
            window.dispatchEvent(new CustomEvent('open-logout-modal'));
            return false;
        }
    }, true);  // true = capture phase — fires before bubble listeners
</script>
