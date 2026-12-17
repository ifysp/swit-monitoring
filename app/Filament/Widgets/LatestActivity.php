<?php

namespace App\Filament\Widgets;

// File: app/Filament/Widgets/LatestActivity.php  (FILE BARU)
// Widget dasbor: 10 aktivitas terbaru.

use App\Filament\Resources\ActivityLogs\ActivityLogResource;
use App\Models\ActivityLog;
use Filament\Actions\Action;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;

class LatestActivity extends TableWidget
{
    protected static ?int $sort = 7;

    protected int|string|array $columnSpan = 'full';

    public function table(Table $table): Table
    {
        return $table
            ->heading('Aktivitas terbaru')
            ->query(fn () => ActivityLog::query()->with('user')->latest('created_at')->limit(10))
            ->paginated(false)
            ->columns([
                TextColumn::make('description')
                    ->label('Aktivitas')
                    ->state(fn (ActivityLog $record) => $record->description)
                    ->wrap(),
                TextColumn::make('created_at')
                    ->label('Waktu')
                    ->dateTime('d/m/Y H:i')
                    ->description(fn (ActivityLog $record) => $record->created_at?->locale('id')->diffForHumans())
                    ->alignEnd(),
            ])
            ->headerActions([
                Action::make('all')
                    ->label('Semua')
                    ->link()
                    ->url(ActivityLogResource::getUrl()),
            ])
            ->emptyStateHeading('Belum ada aktivitas');
    }
}