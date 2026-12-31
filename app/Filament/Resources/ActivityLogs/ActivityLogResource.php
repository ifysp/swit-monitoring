<?php

namespace App\Filament\Resources\ActivityLogs;

// Menu "Log aktivitas" (hanya baca).

use App\Filament\Resources\ActivityLogs\Pages\ManageActivityLogs;
use App\Models\ActivityLog;
use App\Models\User;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\DatePicker;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\Layout\Split;
use Filament\Tables\Columns\Layout\Stack;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Grouping\Group;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use UnitEnum;

class ActivityLogResource extends Resource
{
    protected static ?string $model = ActivityLog::class;

    protected static ?string $slug = 'log-aktivitas';
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedClipboardDocumentList;
    protected static string|UnitEnum|null $navigationGroup = 'Lainnya';
    protected static ?string $navigationLabel = 'Log Aktivitas';
    protected static ?string $modelLabel = 'Aktivitas';
    protected static ?string $pluralModelLabel = 'Log Aktivitas';
    protected static ?int $navigationSort = 2;

    public static function canCreate(): bool
    {
        return false;
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->modifyQueryUsing(fn (Builder $query) => $query->with('user'))
            ->defaultGroup(
                Group::make('day')
                    ->label('Tanggal')
                    ->titlePrefixedWithLabel(false)
                    ->getKeyFromRecordUsing(fn (ActivityLog $record) => $record->created_at?->toDateString())
                    ->getTitleFromRecordUsing(fn (ActivityLog $record) => self::dayTitle($record->created_at))
                    ->orderQueryUsing(fn (Builder $query, string $direction) => $query->orderBy('created_at', 'desc'))
                    ->collapsible()
            )
            ->groupingSettingsHidden()
            ->paginated([25, 50, 100])
            ->defaultPaginationPageOption(25)
            ->recordAction('detail')
            ->columns([
                Split::make([
                    TextColumn::make('event')
                        ->formatStateUsing(fn ($state) => ucwords(ActivityLog::EVENT_LABELS[$state] ?? $state))
                        ->badge()
                        ->icon(fn ($state) => match ($state) {
                            'created' => Heroicon::OutlinedPlus,
                            'updated' => Heroicon::OutlinedPencilSquare,
                            'deleted' => Heroicon::OutlinedTrash,
                            'restored' => Heroicon::OutlinedArrowUturnLeft,
                            'force_deleted' => Heroicon::OutlinedXCircle,
                            default => null,
                        })
                        ->color(fn ($state) => ActivityLog::EVENT_COLORS[$state] ?? 'gray')
                        ->grow(false)
                        ->extraAttributes(['style' => 'min-width: 9.5rem']),

                    Stack::make([
                        TextColumn::make('subject_type')
                            ->formatStateUsing(fn ($state, ActivityLog $record) => trim((ActivityLog::TYPE_LABELS[$state] ?? class_basename($state)) . ' ' . $record->subject_label))
                            ->weight('semibold')
                            ->searchable(['subject_label']),
                        TextColumn::make('user.name')
                            ->default('Sistem')
                            ->icon(Heroicon::OutlinedUser)
                            ->color('gray')
                            ->size('sm'),
                        TextColumn::make('changes')
                            ->state(fn (ActivityLog $record) => $record->event === 'updated' && is_array($record->changes)
                                ? collect(array_keys($record->changes))->map(fn ($field) => ActivityLog::FIELD_LABELS[$field] ?? $field)->take(6)->all()
                                : null)
                            ->badge()
                            ->color('gray'),
                    ])->space(1),

                    Stack::make([
                        TextColumn::make('created_at')
                            ->dateTime('H:i')
                            ->weight('semibold')
                            ->alignEnd(),
                        TextColumn::make('ago')
                            ->state(fn (ActivityLog $record) => $record->created_at?->locale('id')->diffForHumans())
                            ->color('gray')
                            ->size('sm')
                            ->alignEnd(),
                    ])->grow(false)->extraAttributes(['style' => 'min-width: 7rem']),
                ])->from('md'),
            ])
            ->filters([
                SelectFilter::make('user_id')
                    ->label('Oleh')
                    ->options(fn () => User::query()->orderBy('name')->pluck('name', 'id')->all()),
                SelectFilter::make('subject_type')
                    ->label('Data')
                    ->options(ActivityLog::TYPE_LABELS),
                Filter::make('created_at')
                    ->schema([
                        DatePicker::make('from')->label('Dari Tanggal')->native(false)->displayFormat('d/m/Y'),
                        DatePicker::make('until')->label('Sampai Tanggal')->native(false)->displayFormat('d/m/Y'),
                    ])
                    ->columns(2)
                    ->columnSpanFull()
                    ->query(fn (Builder $query, array $data) => $query
                        ->when($data['from'] ?? null, fn (Builder $query, $date) => $query->whereDate('created_at', '>=', $date))
                        ->when($data['until'] ?? null, fn (Builder $query, $date) => $query->whereDate('created_at', '<=', $date))),
            ])
            ->filtersFormColumns(2)
            ->deferFilters(false)
            ->recordActions([
                Action::make('detail')
                    ->label('Detail')
                    ->icon(Heroicon::OutlinedEye)
                    ->iconButton()
                    ->color('gray')
                    ->visible(fn (ActivityLog $record) => ! empty($record->changes))
                    ->modalHeading(fn (ActivityLog $record) => ucwords(ActivityLog::EVENT_LABELS[$record->event] ?? $record->event) . ' ' . $record->type_label . ' ' . $record->subject_label)
                    ->modalDescription(fn (ActivityLog $record) => ($record->user?->name ?? 'Sistem') . ' · ' . $record->created_at?->format('d/m/Y H:i'))
                    ->modalWidth('3xl')
                    ->modalContent(fn (ActivityLog $record) => view('filament.activity-changes', ['log' => $record]))
                    ->modalSubmitAction(false)
                    ->modalCancelActionLabel('Tutup'),
            ])
            ->emptyStateHeading('Belum Ada Aktivitas');
    }

    /** Judul grup: Hari Ini / Kemarin / Senin, 28 Desember 2026. */
    protected static function dayTitle($date): string
    {
        if (! $date) {
            return '-';
        }

        return match (true) {
            $date->isToday() => 'Hari Ini',
            $date->isYesterday() => 'Kemarin',
            default => $date->locale('id')->translatedFormat('l, j F Y'),
        };
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageActivityLogs::route('/'),
        ];
    }
}