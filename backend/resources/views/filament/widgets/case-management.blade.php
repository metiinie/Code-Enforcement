<x-filament-widgets::widget class="fi-case-management-widget">
    <x-filament::section>
        <div style="padding: 0.5rem 0;">
            <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 1.25rem;">
                <h2 style="font-size: 1.125rem; font-weight: 700; color: #0f172a; margin: 0;">
                    ፈጣን ተግባራት እና የጉዳዮች ሁኔታ (Quick Case Management)
                </h2>
                <div style="display: flex; gap: 0.5rem;">
                    <a href="{{ \App\Filament\Resources\ComplaintResource::getUrl('index') }}"
                        style="background: #0c66be; color: #ffffff; padding: 0.4rem 0.85rem; border-radius: 0.5rem; font-size: 0.8rem; font-weight: 600; text-decoration: none; transition: opacity 0.2s;">
                        አቤቱታዎች (Complaints)
                    </a>
                    <a href="{{ \App\Filament\Resources\TipResource::getUrl('index') }}"
                        style="background: #1e293b; color: #ffffff; padding: 0.4rem 0.85rem; border-radius: 0.5rem; font-size: 0.8rem; font-weight: 600; text-decoration: none; transition: opacity 0.2s;">
                        ጥቆማዎች (Tips)
                    </a>
                </div>
            </div>

            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 1rem;">
                <!-- Pending Complaints -->
                <div style="background: #ffffff; border: 1px solid #e2e8f0; border-left: 4px solid #3b82f6; border-radius: 0.75rem; padding: 1rem 1.25rem; box-shadow: 0 2px 8px rgba(0,0,0,0.03);">
                    <div style="font-size: 1.75rem; font-weight: 800; color: #1d4ed8; line-height: 1.2;">
                        {{ $this->getPendingCount() }}
                    </div>
                    <div style="font-size: 0.85rem; font-weight: 600; color: #334155; margin-top: 0.25rem;">
                        በመጠባበቅ ላይ ያሉ አቤቱታዎች
                    </div>
                    <div style="font-size: 0.75rem; color: #64748b; margin-top: 0.125rem;">
                        Pending Complaints
                    </div>
                    <a href="{{ \App\Filament\Resources\ComplaintResource::getUrl('index', ['tableFilters[status][value]' => 'pending']) }}"
                        style="font-size: 0.75rem; font-weight: 600; color: #2563eb; display: inline-block; margin-top: 0.5rem; text-decoration: none;">
                        ዝርዝር ይመልከቱ &rarr;
                    </a>
                </div>

                <!-- Urgent Cases -->
                <div style="background: #ffffff; border: 1px solid #e2e8f0; border-left: 4px solid #ef4444; border-radius: 0.75rem; padding: 1rem 1.25rem; box-shadow: 0 2px 8px rgba(0,0,0,0.03);">
                    <div style="font-size: 1.75rem; font-weight: 800; color: #b91c1c; line-height: 1.2;">
                        {{ $this->getUrgentCount() }}
                    </div>
                    <div style="font-size: 0.85rem; font-weight: 600; color: #334155; margin-top: 0.25rem;">
                        አስቸኳይ ውሳኔ የሚሹ
                    </div>
                    <div style="font-size: 0.75rem; color: #64748b; margin-top: 0.125rem;">
                        Urgent High-Priority Cases
                    </div>
                    <a href="{{ \App\Filament\Resources\ComplaintResource::getUrl('index', ['tableFilters[priority][value]' => 'high']) }}"
                        style="font-size: 0.75rem; font-weight: 600; color: #dc2626; display: inline-block; margin-top: 0.5rem; text-decoration: none;">
                        ዝርዝር ይመልከቱ &rarr;
                    </a>
                </div>

                <!-- Supervisor Queue -->
                <div style="background: #ffffff; border: 1px solid #e2e8f0; border-left: 4px solid #f59e0b; border-radius: 0.75rem; padding: 1rem 1.25rem; box-shadow: 0 2px 8px rgba(0,0,0,0.03);">
                    <div style="font-size: 1.75rem; font-weight: 800; color: #b45309; line-height: 1.2;">
                        {{ $this->getSupervisorQueueCount() }}
                    </div>
                    <div style="font-size: 0.85rem; font-weight: 600; color: #334155; margin-top: 0.25rem;">
                        የተቆጣጣሪ ግምገማ የሚጠብቁ
                    </div>
                    <div style="font-size: 0.75rem; color: #64748b; margin-top: 0.125rem;">
                        Pending Supervisor Review
                    </div>
                    <a href="{{ \App\Filament\Resources\TipResource::getUrl('index', ['tableFilters[status][value]' => \App\Models\Tip::STATUS_PENDING_SUPERVISOR_REVIEW]) }}"
                        style="font-size: 0.75rem; font-weight: 600; color: #d97706; display: inline-block; margin-top: 0.5rem; text-decoration: none;">
                        ዝርዝር ይመልከቱ &rarr;
                    </a>
                </div>

                <!-- Director Queue -->
                <div style="background: #ffffff; border: 1px solid #e2e8f0; border-left: 4px solid #8b5cf6; border-radius: 0.75rem; padding: 1rem 1.25rem; box-shadow: 0 2px 8px rgba(0,0,0,0.03);">
                    <div style="font-size: 1.75rem; font-weight: 800; color: #6d28d9; line-height: 1.2;">
                        {{ $this->getDirectorQueueCount() }}
                    </div>
                    <div style="font-size: 0.85rem; font-weight: 600; color: #334155; margin-top: 0.25rem;">
                        የዳይሬክተር ግምገማ የሚጠብቁ
                    </div>
                    <div style="font-size: 0.75rem; color: #64748b; margin-top: 0.125rem;">
                        Pending Director Review
                    </div>
                    <a href="{{ \App\Filament\Resources\TipResource::getUrl('index', ['tableFilters[status][value]' => \App\Models\Tip::STATUS_PENDING_DIRECTOR_REVIEW]) }}"
                        style="font-size: 0.75rem; font-weight: 600; color: #7c3aed; display: inline-block; margin-top: 0.5rem; text-decoration: none;">
                        ዝርዝር ይመልከቱ &rarr;
                    </a>
                </div>
            </div>
        </div>
    </x-filament::section>
</x-filament-widgets::widget>
