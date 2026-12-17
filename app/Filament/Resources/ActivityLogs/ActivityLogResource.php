<?php

namespace App\Filament\Resources\ActivityLogs;

// File: app/Filament/Resources/ActivityLogs/ActivityLogResource.php  (FILE BARU)
// Menu "Log aktivitas" (hanya baca).

use App\Filament\Resources\ActivityLogs\Pages\ManageActivityLogs;
use App\Models\ActivityLog;
use App\Models\User;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\DatePicker;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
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
    protected static ?string $navigationLabel = 'Log aktivitas';
    protected static ?string $modelLabel = 'aktivitas';
    protected static ?string $pluralModelLabel = 'Log aktivitas';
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
            ->columns([
                TextColumn::make('created_at')
                    ->label('Waktu')
                    ->dateTime('d/m/Y H:i')
                    ->sortable()
                    ->description(fn (ActivityLog $record) => $record->created_at?->locale('id')->diffForHumans()),
                TextColumn::make('user.name')
                    ->label('Oleh')
                    ->placeholder('Sistem'),
                TextColumn::make('event')
                    ->label('Aksi')
                    ->formatStateUsing(fn ($state) => ucfirst(ActivityLog::EVENT_LABELS[$state] ?? $state))
                    ->badge()
                    ->color(fn ($state) => ActivityLog::EVENT_COLORS[$state] ?? 'gray'),
                TextColumn::make('subject_type')
                    ->label('Data')
                    ->formatStateUsing(fn ($state) => ActivityLog::TYPE_LABELS[$state] ?? class_basename($state))
                    ->description(fn (ActivityLog $record) => $record->subject_label),
                TextColumn::make('changes')
                    ->label('Kolom berubah')
                    ->state(fn (ActivityLog $record) => $record->event === 'updated' && is_array($record->changes)
                        ? collect(array_keys($record->changes))->map(fn ($f) => ActivityLog::FIELD_LABELS[$f] ?? $f)->implode(', ')
                        : null)
                    ->placeholder('-')
                    ->wrap()
                    ->limit(60),
            ])
            ->filters([
                SelectFilter::make('user_id')
                    ->label('Oleh')
                    ->options(fn () => User::query()->orderBy('name')->pluck('name', 'id')->all()),
                SelectFilter::make('event')
                    ->label('Aksi')
                    ->options(collect(ActivityLog::EVENT_LABELS)->map(fn ($label) => ucfirst($label))->all()),
                SelectFilter::make('subject_type')
                    ->label('Data')
                    ->options(ActivityLog::TYPE_LABELS),
                Filter::make('created_at')
                    ->label('Tanggal')
                    ->schema([
                        DatePicker::make('from')->label('Dari')->native(false)->displayFormat('d/m/Y'),
                        DatePicker::make('until')->label('Sampai')->native(false)->displayFormat('d/m/Y'),
                    ])
                    ->query(fn (Builder $query, array $data) => $query
                        ->when($data['from'] ?? null, fn (Builder $q2, $date) => $q2->whereDate('created_at', '>=', $date))
                        ->when($data['until'] ?? null, fn (Builder $q2, $date) => $q2->whereDate('created_at', '<=', $date))),
            ])
            ->recordActions([
                Action::make('detail')
                    ->label('Detail')
                    ->icon(Heroicon::OutlinedEye)
                    ->color('gray')
                    ->visible(fn (ActivityLog $record) => ! empty($record->changes))
                    ->modalHeading(fn (ActivityLog $record) => ucfirst($record->description))
                    ->modalWidth('3xl')
                    ->modalContent(fn (ActivityLog $record) => view('filament.activity-changes', ['log' => $record]))
                    ->modalSubmitAction(false)
                    ->modalCancelActionLabel('Tutup'),
            ])
            ->emptyStateHeading('Belum ada aktivitas tercatat');
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageActivityLogs::route('/'),
        ];
    }
}