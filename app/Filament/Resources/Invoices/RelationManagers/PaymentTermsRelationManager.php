<?php

namespace App\Filament\Resources\Invoices\RelationManagers;

// File: app/Filament/Resources/Invoices/RelationManagers/PaymentTermsRelationManager.php  (GANTI SELURUH ISI — versi T-14)
// Tabel "Penagihan" di halaman detail invoice.
// ATURAN: closure Filament memakai nama parameter bawaan ($query, $record, $state, $get, $set, $data).

use App\Filament\Support\PaymentActions;
use App\Models\PaymentTerm;
use App\Support\Rupiah;
use Filament\Actions\ActionGroup;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\Summarizers\Sum;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

class PaymentTermsRelationManager extends RelationManager
{
    use \App\Filament\Resources\Invoices\Concerns\SyncsInvoicePage;

    protected static string $relationship = 'paymentTerms';

    protected static ?string $title = 'Penagihan';

    /** Badge di tab: "Clear" atau jumlah termin lunas, contoh "1/3". */
    public static function getBadge(Model $ownerRecord, string $pageClass): ?string
    {
        if ($ownerRecord->isCleared()) {
            return 'Clear';
        }

        $total = $ownerRecord->paymentTerms()->count();

        return $total ? $ownerRecord->paymentTerms()->whereNotNull('paid_at')->count() . '/' . $total : null;
    }

    public static function getBadgeColor(Model $ownerRecord, string $pageClass): ?string
    {
        return match (true) {
            $ownerRecord->isCleared() => 'success',
            $ownerRecord->paymentTerms()->overdue()->exists() => 'danger',
            default => 'warning',
        };
    }

    public function isReadOnly(): bool
    {
        return false;
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('term_number')
            ->defaultSort('term_number')
            ->paginated(false)
            ->description(function (): string {
                $invoice = $this->getOwnerRecord();

                $text = 'Harga Final ' . Rupiah::format($invoice->final_price)
                    . ' · Terbayar ' . Rupiah::format($invoice->paid_amount)
                    . ' · Sisa ' . Rupiah::format($invoice->outstanding_amount);

                if ($invoice->paymentTerms()->exists() && ! $invoice->isScheduleValid()) {
                    $text .= '  ⚠ Total Cicilan Tidak Sama Dengan Harga Final';
                }
                if ($invoice->isCleared()) {
                    $text .= '  ✅ Clear';
                }
                if ($reason = $invoice->paymentBlockedReason()) {
                    $text .= "  🔒 {$reason}";
                }

                return $text;
            })
            ->columns([
                TextColumn::make('term_number')
                    ->label(fn () => $this->getOwnerRecord()->payment_method === \App\Enums\PaymentMethod::Cash ? 'Pembayaran' : 'Cicilan')
                    ->formatStateUsing(fn ($state) => $this->getOwnerRecord()->payment_method === \App\Enums\PaymentMethod::Cash
                        ? 'Cash'
                        : "Cicilan {$state}")
                    ->weight('semibold'),

                TextColumn::make('due_date')
                    ->label('Jatuh Tempo')
                    ->date('d/m/Y')
                    ->description(fn (PaymentTerm $record) => $record->isPaid() ? null : $record->due_info),

                TextColumn::make('amount')
                    ->label('Nominal')
                    ->formatStateUsing(fn ($state) => Rupiah::format($state))
                    ->alignEnd()
                    ->summarize(Sum::make()->label('Total')->formatStateUsing(fn ($state) => Rupiah::format($state))),

                TextColumn::make('status')
                    ->label('Status')
                    ->formatStateUsing(fn ($state) => PaymentTerm::statusLabel($state))
                    ->badge()
                    ->color(fn ($state) => PaymentTerm::statusColor($state)),

                TextColumn::make('paid_at')
                    ->label('Dibayar')
                    ->date('d/m/Y')
                    ->placeholder('-')
                    ->description(fn (PaymentTerm $record) => $record->user?->name),

                TextColumn::make('proof_file')
                    ->label('Bukti')
                    ->formatStateUsing(fn ($state) => $state ? 'Lihat' : null)
                    ->placeholder('-')
                    ->url(fn (PaymentTerm $record) => $record->proof_url, shouldOpenInNewTab: true)
                    ->color('primary')
                    ->icon(Heroicon::OutlinedPaperClip),
            ])
            ->headerActions([
                PaymentActions::clearSchedule(fn () => $this->getOwnerRecord()),
                PaymentActions::schedule(fn () => $this->getOwnerRecord()),
            ])
            ->recordActions([
                PaymentActions::recordPayment(),
                ActionGroup::make([
                    PaymentActions::cancelPayment(),
                ]),
            ])
            ->emptyStateHeading('Jadwal Pembayaran Belum Dibuat');
    }
}