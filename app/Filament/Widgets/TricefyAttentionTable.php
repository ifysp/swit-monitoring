<?php

namespace App\Filament\Widgets;

// File: app/Filament/Widgets/TricefyAttentionTable.php  (FILE BARU)
// Akun Tricefy yang belum aktivasi / segera berakhir (<= 60 hari) / sudah berakhir.

use App\Enums\Product;
use App\Filament\Resources\TricefyAccounts\TricefyAccountResource;
use App\Models\Installation;
use App\Models\TricefyActivation;
use Filament\Actions\Action;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;
use Illuminate\Database\Eloquent\Builder;

class TricefyAttentionTable extends TableWidget
{
    protected static ?int $sort = 4;

    public function table(Table $table): Table
    {
        $warn = now()->addDays(TricefyActivation::WARNING_DAYS)->toDateString();

        return $table
            ->heading('Tricefy perlu perhatian')
            ->description('Belum aktivasi atau berakhir ≤ ' . TricefyActivation::WARNING_DAYS . ' hari')
            ->query(fn () => Installation::query()
                ->with(['room.customer', 'activation'])
                ->whereHas('invoiceItem', fn (Builder $item) => $item->where('product', Product::Tricefy->value))
                ->where(fn (Builder $w) => $w
                    ->whereDoesntHave('activation')
                    ->orWhereHas('activation', fn (Builder $a) => $a->whereDate('expires_at', '<=', $warn)))
                ->leftJoin('tricefy_activations', 'tricefy_activations.installation_id', '=', 'installations.id')
                ->select('installations.*')
                ->orderByRaw('tricefy_activations.expires_at IS NOT NULL, tricefy_activations.expires_at ASC'))
            ->defaultPaginationPageOption(5)
            ->recordUrl(fn () => TricefyAccountResource::getUrl())
            ->columns([
                TextColumn::make('room.customer.name')
                    ->label('Customer')
                    ->description(fn (Installation $record) => $record->account_email)
                    ->wrap(),
                TextColumn::make('activation.expires_at')
                    ->label('Berakhir')
                    ->date('d/m/Y')
                    ->placeholder('-')
                    ->description(fn (Installation $record) => match (true) {
                        ! $record->activation => null,
                        $record->activation->days_left < 0 => 'lewat ' . abs($record->activation->days_left) . ' hari',
                        default => 'sisa ' . $record->activation->days_left . ' hari',
                    }),
                TextColumn::make('tricefy_status')
                    ->label('Status')
                    ->formatStateUsing(fn ($state) => Installation::tricefyStatusLabel($state))
                    ->badge()
                    ->color(fn ($state) => Installation::tricefyStatusColor($state)),
            ])
            ->headerActions([
                Action::make('all')
                    ->label('Semua')
                    ->link()
                    ->url(TricefyAccountResource::getUrl()),
            ])
            ->emptyStateHeading('Semua akun Tricefy aman')
            ->emptyStateIcon('heroicon-o-check-circle');
    }
}