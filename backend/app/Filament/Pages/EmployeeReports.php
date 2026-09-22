<?php

namespace App\Filament\Pages;

use App\Models\Employee;
use App\Models\SubCity;
use App\Models\Woreda;
use App\Support\Filament\PanelAccess;
use Filament\Forms;
use Filament\Pages\Page;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Symfony\Component\HttpFoundation\StreamedResponse;
use UnitEnum;
use BackedEnum;

class EmployeeReports extends Page
{
    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-chart-bar-square';

    public static function getNavigationGroup(): ?string
    {
        return __('Human Resources');
    }

    public static function getNavigationLabel(): string
    {
        return __('Employee Reports');
    }

    public function getTitle(): \Illuminate\Contracts\Support\Htmlable|string
    {
        return __('Employee Reports');
    }

    protected static ?int $navigationSort = 8;

    protected string $view = 'filament.pages.employee-reports';

    public ?array $data = [];

    public array $clothingSizes = ['S', 'M', 'L', 'XL', 'XXL', 'XXXL'];

    public array $shoeSizes = ['36', '37', '38', '39', '40', '41', '42', '43', '44', '45'];

    public array $hatSizes = ['54', '55', '56'];

    public static function canAccess(): bool
    {
        return auth()->user()?->hasAnyRole(['super_admin', 'admin', 'woreda_coordinator']);
    }

    public static function shouldRegisterNavigation(): bool
    {
        return static::canAccess();
    }

    public function mount(): void
    {
        $this->form->fill([
            'group_by' => 'sub_city',
            'status' => 'active',
        ]);
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->schema([
                Section::make(__('Ad hoc filters'))
                    ->schema([
                        Forms\Components\Select::make('group_by')
                            ->label(__('Group by'))
                            ->options([
                                'sub_city' => __('Sub City'),
                                'woreda' => __('Woreda'),
                            ])
                            ->required()
                            ->live(),
                        Forms\Components\Select::make('sub_city_id')
                            ->label(__('Sub City'))
                            ->options(function () {
                                $query = SubCity::query();
                                $user = auth()->user();
                                if ($user->hasRole('admin') || $user->hasRole('woreda_coordinator')) {
                                    $query->where('id', \App\Helpers\JurisdictionHelper::getSubCityId($user));
                                }
                                return $query->orderBy('code')->pluck('name_am', 'id')->all();
                            })
                            ->searchable()
                            ->preload()
                            ->visible(fn () => auth()->user()->hasRole('super_admin'))
                            ->live()
                            ->afterStateUpdated(fn ($state, callable $set) => $set('woreda_id', null)),
                        Forms\Components\Select::make('woreda_id')
                            ->label(__('Woreda'))
                            ->options(function (callable $get) {
                                $query = Woreda::query();
                                $user = auth()->user();
                                
                                if ($user->hasRole('woreda_coordinator')) {
                                    $query->where('id', \App\Helpers\JurisdictionHelper::getWoredaId($user));
                                } else {
                                    $subCityId = $get('sub_city_id') ?: ($user->hasRole('admin') ? \App\Helpers\JurisdictionHelper::getSubCityId($user) : null);
                                    if ($subCityId) {
                                        $query->where('sub_city_id', $subCityId);
                                    }
                                }

                                return $query->orderBy('code')->pluck('name_am', 'id')->all();
                            })
                            ->searchable()
                            ->visible(fn () => auth()->user()->hasAnyRole(['super_admin', 'admin']))
                            ->preload(),
                        Forms\Components\Select::make('status')
                            ->label(__('Status'))
                            ->options([
                                'active' => __('Active'),
                                'suspended' => __('Suspended'),
                                'on_leave' => __('On Leave'),
                                'retired' => __('Retired'),
                                'terminated' => __('Terminated'),
                            ])
                            ->placeholder(__('All statuses')),
                        Forms\Components\Select::make('employee_type')
                            ->label(__('Employee Type'))
                            ->options([
                                'para_military_officer' => __('Para Military Officer'),
                                'civil_employee' => __('Civil Employee'),
                                'district_para_military' => __('District Para Military'),
                            ])
                            ->placeholder(__('All types')),
                        Forms\Components\Select::make('position')
                            ->label(__('Job Position'))
                            ->options(fn (): array => Employee::jobPositionOptions())
                            ->searchable()
                            ->placeholder(__('All positions')),
                    ])
                    ->columns(4),
            ])
            ->statePath('data');
    }

    public function resetFilters(): void
    {
        $this->form->fill([
            'group_by' => 'sub_city',
            'status' => 'active',
        ]);
    }

    public function getRowsProperty(): array
    {
        $employees = $this->employeeQuery()->get();
        $groups = $this->groups();

        return $groups
            ->map(function (array $group, int $index) use ($employees): array {
                $groupEmployees = $employees->filter(function (Employee $employee) use ($group): bool {
                    return $this->groupBy() === 'woreda'
                        ? (int) $employee->woreda_id === (int) $group['id']
                        : (int) $employee->sub_city_id === (int) $group['id'];
                });

                return $this->buildRow($index + 1, $group['name'], $groupEmployees);
            })
            ->filter(fn (array $row): bool => $row['total'] > 0)
            ->values()
            ->all();
    }

    public function getTotalsProperty(): array
    {
        return $this->buildRow(null, __('Total'), $this->employeeQuery()->get());
    }

    public function getUniformGroupsProperty(): array
    {
        return [
            'shirt' => [
                'label' => __('Shirt'),
                'field' => 'shirt_size',
                'sizes' => $this->clothingSizes,
            ],
            'pant' => [
                'label' => __('Pant'),
                'field' => 'pant_size',
                'sizes' => $this->clothingSizes,
            ],
            'casual_shoe' => [
                'label' => __('Casual Shoe'),
                'field' => 'shoe_size_casual',
                'sizes' => $this->shoeSizes,
            ],
            'leather_shoe' => [
                'label' => __('Leather Shoe'),
                'field' => 'shoe_size_leather',
                'sizes' => $this->shoeSizes,
            ],
            'hat' => [
                'label' => __('Hat'),
                'field' => 'hat_size',
                'sizes' => $this->hatSizes,
            ],
            'cloth' => [
                'label' => __('Cloth'),
                'field' => 'cloth_size',
                'sizes' => $this->clothingSizes,
            ],
            'rain_cloth' => [
                'label' => __('Rain Cloth'),
                'field' => 'rain_cloth_size',
                'sizes' => $this->clothingSizes,
            ],
            'jacket' => [
                'label' => __('Jacket'),
                'field' => 'jacket_size',
                'sizes' => $this->clothingSizes,
            ],
            't_shirt' => [
                'label' => __('T-Shirt'),
                'field' => 't_shirt_size',
                'sizes' => $this->clothingSizes,
            ],
        ];
    }

    public function exportCsv(): StreamedResponse
    {
        $filename = 'employee-report-' . now('Africa/Addis_Ababa')->format('Y-m-d-His') . '.csv';

        return response()->streamDownload(function (): void {
            $handle = fopen('php://output', 'w');

            fputcsv($handle, $this->csvHeaders());

            foreach ($this->rows as $row) {
                fputcsv($handle, $this->csvRow($row));
            }

            fputcsv($handle, $this->csvRow($this->totals));
            fclose($handle);
        }, $filename);
    }

    protected function employeeQuery(): Builder
    {
        $filters = $this->data ?? [];
        $user = auth()->user();

        $query = Employee::query()->with(['subCity', 'woreda']);

        if ($user->hasRole('admin')) {
            $query->where('sub_city_id', \App\Helpers\JurisdictionHelper::getSubCityId($user));
        } elseif ($user->hasRole('woreda_coordinator')) {
            $query->where('woreda_id', \App\Helpers\JurisdictionHelper::getWoredaId($user));
        }

        return $query
            ->when($filters['sub_city_id'] ?? null, fn ($q, $id) => $q->where('sub_city_id', $id))
            ->when($filters['woreda_id'] ?? null, fn ($q, $id) => $q->where('woreda_id', $id))
            ->when($filters['status'] ?? null, fn ($q, $status) => $q->where('status', $status))
            ->when($filters['employee_type'] ?? null, fn ($q, $type) => $q->where('employee_type', $type))
            ->when($filters['position'] ?? null, fn ($q, $position) => $q->where('position', $position));
    }

    protected function groups(): Collection
    {
        $filters = $this->data ?? [];
        $user = auth()->user();

        if ($this->groupBy() === 'woreda') {
            $query = Woreda::query()->with('subCity');
            
            if ($user->hasRole('admin')) {
                $query->where('sub_city_id', \App\Helpers\JurisdictionHelper::getSubCityId($user));
            } elseif ($user->hasRole('woreda_coordinator')) {
                $query->where('id', \App\Helpers\JurisdictionHelper::getWoredaId($user));
            }

            return $query
                ->when($filters['sub_city_id'] ?? null, fn ($q, $id) => $q->where('sub_city_id', $id))
                ->when($filters['woreda_id'] ?? null, fn ($q, $id) => $q->where('id', $id))
                ->orderBy('sub_city_id')
                ->orderBy('code')
                ->get()
                ->map(fn (Woreda $woreda): array => [
                    'id' => $woreda->id,
                    'name' => trim(($woreda->subCity?->name_am ? $woreda->subCity->name_am . ' - ' : '') . $woreda->name_am),
                ]);
        }

        $query = SubCity::query();
        
        if ($user->hasRole('admin') || $user->hasRole('woreda_coordinator')) {
            $query->where('id', \App\Helpers\JurisdictionHelper::getSubCityId($user));
        }

        return $query
            ->when($filters['sub_city_id'] ?? null, fn ($q, $id) => $q->where('id', $id))
            ->orderBy('code')
            ->get()
            ->map(fn (SubCity $subCity): array => [
                'id' => $subCity->id,
                'name' => $subCity->name_am,
            ]);
    }

    protected function buildRow(?int $number, string $name, Collection $employees): array
    {
        $uniforms = [];

        foreach ($this->uniformGroups as $key => $group) {
            $uniforms[$key] = $this->countBySize($employees, $group['field'], $group['sizes']);
        }

        return [
            'number' => $number,
            'name' => $name,
            'total' => $employees->count(),
            'uniforms' => $uniforms,
        ];
    }

    protected function countBySize(Collection $employees, string $field, array $sizes): array
    {
        $counts = [];

        foreach ($sizes as $size) {
            $counts[$size] = $employees
                ->filter(fn (Employee $employee): bool => strtoupper(trim((string) $employee->{$field})) === strtoupper((string) $size))
                ->count();
        }

        $counts['total'] = array_sum($counts);

        return $counts;
    }

    protected function groupBy(): string
    {
        return (string) ($this->data['group_by'] ?? 'sub_city');
    }

    protected function csvHeaders(): array
    {
        $headers = [__('No'), __('Group'), __('Employees')];

        foreach ($this->uniformGroups as $group) {
            foreach ($group['sizes'] as $size) {
                $headers[] = $group['label'] . ' ' . $size;
            }

            $headers[] = $group['label'] .  ' ' . __('Total');
        }

        return $headers;
    }

    protected function csvRow(array $row): array
    {
        $values = [$row['number'], $row['name'], $row['total']];

        foreach ($this->uniformGroups as $key => $group) {
            foreach ($group['sizes'] as $size) {
                $values[] = $row['uniforms'][$key][$size];
            }

            $values[] = $row['uniforms'][$key]['total'];
        }

        return $values;
    }
}
