<?php

namespace App\Filament\Resources\ServiceVisits;

// File: app/Filament/Resources/ServiceVisits/ServiceVisitResource.php  (FILE BARU — R-03)
// Menu "Kunjungan & TS": catatan troubleshoot / maintenance / pendataan per customer.
// Form & tabel dipakai juga di tab "Kunjungan" detail customer.
// ATURAN: closure Filament memakai nama parameter bawaan ($query, $record, $state, $get, $set, $data).

use App\Enums\VisitResult;
use App\Enums\VisitType;
use App\Filament\Resources\ServiceVisits\Pages\ManageServiceVisits;
use App\Models\Customer;
use App\Models\Installation;
use App\Models\Room;
use App\Models\ServiceVisit;
use BackedEnum;
use Filament\Actions\ActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\ToggleButtons;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use UnitEnum;

class ServiceVisitResource extends Resource
{
    protected static ?string $model = ServiceVisit::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedWrenchScrewdriver;
    protected static string|UnitEnum|null $navigationGroup = 'Lapangan';
    protected static ?string $navigationLabel = 'Kunjungan & Troubleshooting';
    protected static ?string $modelLabel = 'catatan kunjungan';
    protected static ?string $pluralModelLabel = 'Kunjungan & Troubleshooting';
    protected static ?string $slug = 'kunjungan';
    protected static ?int $navigationSort = 1;

    public static function getNavigationBadge(): ?string
    {
        $open = ServiceVisit::query()->where('result', '!=', VisitResult::Selesai->value)->count();

        return $open ? (string) $open : null;
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'warning';
    }

    public static function getNavigationBadgeTooltip(): ?string
    {
        return 'Pending / Perlu Follow Up';
    }

    // ================= FORM (dipakai juga di tab customer) =================

    /** @param bool $withCustomer false = customer sudah diketahui (tab di detail customer) */
    public static function formFields(bool $withCustomer = true): array
    {
        $customerId = fn ($get, $livewire) => $withCustomer
            ? $get('customer_id')
            : $livewire->getOwnerRecord()->getKey();

        // 1 kolom di HP, 2 kolom di laptop
        $cols = ['default' => 1, 'md' => 2];

        return [
            Section::make('Kunjungan')
                ->columnSpanFull()
                ->icon(Heroicon::OutlinedCalendarDays)
                ->columns($cols)
                ->schema([
                    Select::make('customer_id')
                        ->label('Customer')
                        ->options(fn () => Customer::query()->orderBy('name')->pluck('name', 'id')->all())
                        ->searchable()
                        ->required()
                        ->live()
                        ->afterStateUpdated(function ($set) {
                            $set('room_id', null);
                            $set('installation_id', null);
                        })
                        ->visible($withCustomer)
                        ->columnSpanFull(),
                    DatePicker::make('visited_at')
                        ->label('Tanggal Kunjungan')
                        ->native(false)
                        ->displayFormat('d/m/Y')
                        ->maxDate(now()->addDay())
                        ->default(now())
                        ->required(),
                    TextInput::make('technician')
                        ->label('Teknisi')
                        ->default(fn () => Auth::user()?->name)
                        ->maxLength(100),
                    \Filament\Forms\Components\TimePicker::make('started_at')
                        ->label('Jam Mulai')
                        ->seconds(false)
                        ->live(onBlur: true),
                    \Filament\Forms\Components\TimePicker::make('ended_at')
                        ->label('Jam Selesai')
                        ->seconds(false)
                        ->rule(fn ($get) => function (string $attribute, $value, \Closure $fail) use ($get) {
                            $start = $get('started_at');
                            if ($value && $start && substr((string) $value, 0, 5) <= substr((string) $start, 0, 5)) {
                                $fail('Jam Selesai Harus Setelah Jam Mulai.');
                            }
                        }),
                    ToggleButtons::make('type')
                        ->label('Jenis Kunjungan')
                        ->options(VisitType::class)
                        ->default(VisitType::Troubleshoot->value)
                        ->inline()
                        ->required()
                        ->columnSpanFull(),
                ]),

            Section::make('Lokasi')
                ->columnSpanFull()
                ->icon(Heroicon::OutlinedMapPin)
                ->description('Opsional')
                ->columns($cols)
                ->collapsible()
                ->schema([
                    Select::make('room_id')
                        ->label('Ruangan')
                        ->options(fn ($get, $livewire) => Room::query()
                            ->where('customer_id', $customerId($get, $livewire))
                            ->orderBy('name')->pluck('name', 'id')->all())
                        ->searchable()
                        ->live()
                        ->afterStateUpdated(fn ($set) => $set('installation_id', null)),
                    Select::make('installation_id')
                        ->label('Instalasi Terkait')
                        ->options(fn ($get, $livewire) => Installation::query()
                            ->with(['room', 'usgUnit'])
                            ->whereHas('room', fn (Builder $query) => $query->where('customer_id', $customerId($get, $livewire)))
                            ->when($get('room_id'), fn (Builder $query) => $query->where('room_id', $get('room_id')))
                            ->get()
                            ->mapWithKeys(fn (Installation $installation) => [$installation->id => collect([
                                $installation->product?->getLabel(),
                                $installation->room?->name,
                                $installation->usgUnit ? 'USG ' . $installation->usgUnit->serial_number : null,
                                $installation->site_id ? 'Site ' . $installation->site_id : null,
                            ])->filter()->implode(' · ')])
                            ->all())
                        ->searchable(),
                ]),

            Section::make('Hasil Kunjungan')
                ->columnSpanFull()
                ->icon(Heroicon::OutlinedClipboardDocumentCheck)
                ->schema([
                    Textarea::make('complaint')->label('Keluhan / Kondisi Awal')->rows(3)->autosize(),
                    Textarea::make('action_taken')->label('Tindakan')->rows(3)->autosize(),
                    ToggleButtons::make('result')
                        ->label('Status')
                        ->options(VisitResult::class)
                        ->default(VisitResult::Selesai->value)
                        ->inline()
                        ->required(),
                ]),

            Section::make('Lampiran & Catatan')
                ->columnSpanFull()
                ->icon(Heroicon::OutlinedPaperClip)
                ->description('Opsional')
                ->collapsible()
                ->schema([
                    FileUpload::make('attachments')
                        ->label('Foto / PDF')
                        ->disk('public')
                        ->directory('kunjungan')
                        ->multiple()
                        ->maxFiles(10)
                        ->acceptedFileTypes(['application/pdf', 'image/jpeg', 'image/png'])
                        ->maxSize(10240)
                        ->panelLayout('grid')
                        ->imagePreviewHeight('120')
                        ->downloadable()
                        ->openable(),
                    Textarea::make('notes')->label('Catatan Lain')->rows(2)->autosize(),
                ]),
        ];
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components(static::formFields());
    }

    // ================= TABEL (dipakai juga di tab customer) =================

    /** Tabel kunjungan: 1 baris = 1 kartu ringkas (di HP otomatis bertumpuk). */
    public static function tableColumns(bool $withCustomer = true): array
    {
        return [
            \Filament\Tables\Columns\Layout\Split::make([
                \Filament\Tables\Columns\Layout\Stack::make([
                    TextColumn::make('visited_at')->date('d M Y')->weight('semibold'),
                    TextColumn::make('time_range')
                        ->icon(Heroicon::OutlinedClock)
                        ->color('gray')
                        ->size('sm'),
                    TextColumn::make('technician')
                        ->icon(Heroicon::OutlinedUser)
                        ->color('gray')
                        ->size('sm')
                        ->placeholder('-'),
                ])->grow(false)->extraAttributes(['style' => 'min-width: 8rem']),

                \Filament\Tables\Columns\Layout\Stack::make(array_values(array_filter([
                    $withCustomer ? TextColumn::make('customer.name')->weight('semibold')->searchable() : null,
                    TextColumn::make('room.name')
                        ->icon(Heroicon::OutlinedMapPin)
                        ->color('gray')
                        ->size('sm'),
                ])))->grow(false)->extraAttributes(['style' => 'min-width: 13rem']),

                \Filament\Tables\Columns\Layout\Stack::make([
                    TextColumn::make('complaint')
                        ->limit(90)
                        ->wrap()
                        ->placeholder('Tanpa Keluhan')
                        ->searchable(),
                    TextColumn::make('action_taken')
                        ->limit(90)
                        ->wrap()
                        ->color('gray')
                        ->size('sm')
                        ->icon(Heroicon::OutlinedWrenchScrewdriver)
                        ->searchable(),
                    TextColumn::make('attachments')
                        ->state(fn (ServiceVisit $record) => count($record->attachments ?? []) ?: null)
                        ->formatStateUsing(fn ($state) => "{$state} Lampiran")
                        ->icon(Heroicon::OutlinedPaperClip)
                        ->color('gray')
                        ->size('xs'),
                ])->space(1),

                \Filament\Tables\Columns\Layout\Stack::make([
                    TextColumn::make('type')->badge(),
                    TextColumn::make('result')->badge(),
                ])->space(1)->grow(false)->alignment(\Filament\Support\Enums\Alignment::End)->extraAttributes(['style' => 'min-width: 10rem']),
            ])->from('md'),
        ];
    }

    /** Dikelompokkan per bulan + garis penanda kunjungan yang belum selesai (dipakai menu & tab Customer). */
    public static function decorateTable(Table $table): Table
    {
        return $table
            ->defaultGroup(
                \Filament\Tables\Grouping\Group::make('visited_at')
                    ->getKeyFromRecordUsing(fn (ServiceVisit $record) => $record->visited_at?->format('Y-m'))
                    ->getTitleFromRecordUsing(fn (ServiceVisit $record) => $record->visited_at?->locale('id')->translatedFormat('F Y'))
                    ->orderQueryUsing(fn (Builder $query, string $direction) => $query->orderBy('visited_at', 'desc'))
                    ->titlePrefixedWithLabel(false)
                    ->collapsible()
            )
            ->groupingSettingsHidden()
            ->filtersFormColumns(2)
            ->filtersFormWidth('2xl')
            ->deferFilters(false)
            ->recordClasses(fn (ServiceVisit $record) => match ($record->result) {
                VisitResult::FollowUp => 'swit-row-followup',
                VisitResult::Pending => 'swit-row-pending',
                default => null,
            });
    }

    public static function tableFilters(bool $withCustomer = false): array
    {
        return array_values(array_filter([
            // Filter waktu: Bulan + Tahun (cepat) atau rentang tanggal
            SelectFilter::make('bulan')
                ->label('Bulan')
                ->options(collect(range(1, 12))->mapWithKeys(fn ($m) => [$m => \Illuminate\Support\Carbon::create(2000, $m, 1)->locale('id')->translatedFormat('F')])->all())
                ->query(fn (Builder $query, array $data) => $query->when($data['value'] ?? null, fn ($query, $month) => $query->whereMonth('visited_at', (int) $month))),
            SelectFilter::make('tahun')
                ->label('Tahun')
                ->options(fn () => collect(range((int) (ServiceVisit::query()->min('visited_at') ? \Illuminate\Support\Carbon::parse(ServiceVisit::query()->min('visited_at'))->year : now()->year), now()->year))
                    ->reverse()->mapWithKeys(fn ($y) => [$y => (string) $y])->all())
                ->query(fn (Builder $query, array $data) => $query->when($data['value'] ?? null, fn ($query, $year) => $query->whereYear('visited_at', (int) $year))),
            \Filament\Tables\Filters\Filter::make('tanggal')
                ->schema([
                    DatePicker::make('dari')->label('Dari Tanggal')->native(false)->displayFormat('d/m/Y'),
                    DatePicker::make('sampai')->label('Sampai Tanggal')->native(false)->displayFormat('d/m/Y'),
                ])
                ->columns(2)
                ->columnSpan(2)
                ->query(fn (Builder $query, array $data) => $query
                    ->when($data['dari'] ?? null, fn ($query, $date) => $query->whereDate('visited_at', '>=', $date))
                    ->when($data['sampai'] ?? null, fn ($query, $date) => $query->whereDate('visited_at', '<=', $date)))
                ->indicateUsing(fn (array $data) => array_values(array_filter([
                    ($data['dari'] ?? null) ? 'Dari ' . \Illuminate\Support\Carbon::parse($data['dari'])->format('d/m/Y') : null,
                    ($data['sampai'] ?? null) ? 'Sampai ' . \Illuminate\Support\Carbon::parse($data['sampai'])->format('d/m/Y') : null,
                ]))),
            $withCustomer
                ? SelectFilter::make('customer_id')
                    ->label('Customer')
                    ->searchable()
                    ->options(fn () => Customer::query()->orderBy('name')->pluck('name', 'id')->all())
                : null,
            SelectFilter::make('type')->label('Jenis')->options(VisitType::class),
            SelectFilter::make('result')->label('Status')->options(VisitResult::class),
            \Filament\Tables\Filters\TrashedFilter::make(),
        ]));
    }

    public static function tableActions(): array
    {
        return [
            ViewAction::make()->iconButton()->tooltip('Lihat')->slideOver()->modalWidth('2xl'),
            ActionGroup::make([
                EditAction::make()->slideOver()->modalWidth('2xl')->modalHeading('Ubah Catatan Kunjungan'),
                DeleteAction::make(),
                \Filament\Actions\RestoreAction::make(),
                \Filament\Actions\ForceDeleteAction::make()->label('Hapus Permanen'),
            ]),
        ];
    }

    public static function table(Table $table): Table
    {
        return static::decorateTable($table)
            ->modifyQueryUsing(fn (Builder $query) => $query->with(['customer', 'room'])->withoutGlobalScopes([\Illuminate\Database\Eloquent\SoftDeletingScope::class]))
            ->defaultSort('visited_at', 'desc')
            ->columns(static::tableColumns())
            ->filters(static::tableFilters(withCustomer: true))
            ->recordActions(static::tableActions())
            ->emptyStateHeading('Belum Ada Catatan Kunjungan');
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageServiceVisits::route('/'),
        ];
    }
}
