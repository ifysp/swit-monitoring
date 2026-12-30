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
    protected static ?int $navigationSort = 2;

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

    public static function tableColumns(bool $withCustomer = true): array
    {
        return array_values(array_filter([
            TextColumn::make('visited_at')->label('Tanggal')->date('d/m/Y')->sortable(),
            $withCustomer
                ? TextColumn::make('customer.name')->label('Customer')->searchable()
                    ->description(fn (ServiceVisit $record) => $record->room?->name)
                : TextColumn::make('room.name')->label('Ruangan')->placeholder('-'),
            TextColumn::make('type')->label('Jenis')->badge(),
            TextColumn::make('complaint')->label('Keluhan')->limit(60)->wrap()->placeholder('-')->searchable(),
            TextColumn::make('action_taken')->label('Tindakan')->limit(60)->wrap()->placeholder('-')->toggleable(),
            TextColumn::make('result')->label('Status')->badge(),
            TextColumn::make('technician')->label('Teknisi')->placeholder('-')->toggleable(),
            TextColumn::make('attachments')
                ->label('Lampiran')
                ->state(fn (ServiceVisit $record) => count($record->attachments ?? []) ?: null)
                ->formatStateUsing(fn ($state) => "{$state} file")
                ->placeholder('-')
                ->toggleable(isToggledHiddenByDefault: true),
        ]));
    }

    public static function tableFilters(): array
    {
        return [
            SelectFilter::make('type')->label('Jenis')->options(VisitType::class),
            SelectFilter::make('result')->label('Status')->options(VisitResult::class),
        ];
    }

    public static function tableActions(): array
    {
        return [
            ViewAction::make()->iconButton()->tooltip('Lihat')->slideOver()->modalWidth('2xl'),
            ActionGroup::make([
                EditAction::make()->slideOver()->modalWidth('2xl')->modalHeading('Ubah Catatan Kunjungan'),
                DeleteAction::make(),
            ]),
        ];
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->with(['customer', 'room']))
            ->defaultSort('visited_at', 'desc')
            ->columns(static::tableColumns())
            ->filters([
                SelectFilter::make('customer_id')
                    ->label('Customer')
                    ->searchable()
                    ->options(fn () => Customer::query()->orderBy('name')->pluck('name', 'id')->all()),
                ...static::tableFilters(),
            ])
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
