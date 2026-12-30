<?php

namespace App\Filament\Support;

// File: app/Filament/Support/PaymentActions.php  (FILE BARU — di app/Filament/Support)
// Aksi penagihan: atur jadwal termin (per invoice), catat & batalkan pembayaran (per termin).
// ATURAN: closure Filament memakai nama parameter bawaan ($query, $record, $state, $get, $set, $data, $action).

use App\Enums\PaymentMethod;
use App\Models\Invoice;
use App\Models\PaymentTerm;
use App\Support\Rupiah;
use Closure;
use Filament\Actions\Action;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Infolists\Components\TextEntry;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Actions;
use Filament\Schemas\Components\Section;
use Filament\Support\Icons\Heroicon;
use Filament\Support\RawJs;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class PaymentActions
{
    /** "50.000.000" / "50000000" -> 50000000 */
    protected static function toInt(mixed $value): int
    {
        return (int) preg_replace('/\D/', '', (string) $value);
    }

    /** Bagi rata total ke N termin; sisa pembulatan masuk termin terakhir. */
    public static function split(int $total, int $count, string $firstDue, int $intervalMonths): array
    {
        $count = max(1, $count);
        $base = intdiv($total, $count);
        $terms = [];

        for ($i = 0; $i < $count; $i++) {
            $terms['t' . $i] = [
                'due_date' => Carbon::parse($firstDue)->addMonthsNoOverflow($i * $intervalMonths)->toDateString(),
                'amount' => $i === $count - 1 ? $total - $base * ($count - 1) : $base,
            ];
        }

        return $terms;
    }

    // ================= ATUR JADWAL (record = Invoice) =================

    /**
     * @param  Closure(): Invoice  $invoice  pengambil invoice (mis. fn () => $this->getOwnerRecord())
     */
    public static function schedule(Closure $invoice): Action
    {
        // Cash: 1 termin otomatis (tidak bisa diubah di sini). Cicilan: jumlah termin dari form invoice,
        // di sini hanya ubah tanggal & nominal per termin.
        return Action::make('schedule')
            ->label(fn () => $invoice()->paymentTerms()->exists() ? 'Ubah Jadwal Termin' : 'Atur Jadwal Termin')
            ->icon(Heroicon::OutlinedCalendarDays)
            ->color(fn () => $invoice()->isScheduleValid() ? 'gray' : 'primary')
            ->visible(fn () => $invoice()->payment_method === PaymentMethod::Cicil)
            ->disabled(fn () => $invoice()->hasPayments())
            ->tooltip(fn () => $invoice()->hasPayments() ? 'Sudah Ada Pembayaran' : null)
            ->modalHeading('Jadwal Termin')
            ->modalDescription(fn () => 'Harga Final ' . Rupiah::format($invoice()->final_price))
            ->modalWidth('2xl')
            ->modalSubmitActionLabel('Simpan')
            ->fillForm(function () use ($invoice): array {
                $inv = $invoice();
                $firstDue = ($inv->invoice_date ?? now())->copy()->addDays(30)->toDateString();

                return [
                    'terms' => $inv->paymentTerms->isNotEmpty()
                        ? $inv->paymentTerms->sortBy('term_number')->mapWithKeys(fn (PaymentTerm $t) => ['t' . $t->id => [
                            'due_date' => $t->due_date?->toDateString(),
                            'amount' => $t->amount,
                        ]])->all()
                        : static::split((int) $inv->final_price, 2, $firstDue, 1),
                ];
            })
            ->schema(function () use ($invoice): array {
                $inv = $invoice();
                $total = (int) $inv->final_price;

                return [
                    Repeater::make('terms')
                        ->hiddenLabel()
                        ->columns(['default' => 1, 'md' => 2])
                        ->live()
                        ->reorderable(false)
                        ->addable(false)
                        ->deletable(false)
                        ->itemLabel('Termin')
                        ->itemNumbers()
                        ->schema([
                            DatePicker::make('due_date')
                                ->label('Jatuh Tempo')
                                ->native(false)
                                ->displayFormat('d/m/Y')
                                ->required(),
                            TextInput::make('amount')
                                ->label('Nominal')
                                ->prefix('Rp')
                                ->mask(RawJs::make('$money($input, \',\', \'.\', 0)'))
                                ->stripCharacters('.')
                                ->numeric()
                                ->minValue(1)
                                ->required()
                                ->live(onBlur: true),
                        ]),

                    TextEntry::make('total_check')
                        ->hiddenLabel()
                        ->state(function ($get) use ($total): string {
                            $sum = collect($get('terms') ?? [])->sum(fn ($t) => static::toInt($t['amount'] ?? 0));
                            $diff = $total - $sum;

                            return 'Total ' . Rupiah::format($sum) . ' Dari ' . Rupiah::format($total)
                                . ($diff === 0 ? '  ✓ Sesuai' : '  ✗ Selisih ' . Rupiah::format(abs($diff)));
                        })
                        ->color(function ($get) use ($total): string {
                            $sum = collect($get('terms') ?? [])->sum(fn ($t) => static::toInt($t['amount'] ?? 0));

                            return $sum === $total ? 'success' : 'danger';
                        })
                        ->weight('semibold'),
                ];
            })
            ->action(function (array $data, Action $action) use ($invoice): void {
                $inv = $invoice();
                $terms = collect($data['terms'] ?? [])
                    ->map(fn ($t) => ['due_date' => $t['due_date'], 'amount' => static::toInt($t['amount'])])
                    ->sortBy('due_date')
                    ->values();

                $sum = $terms->sum('amount');

                $error = match (true) {
                    $sum !== (int) $inv->final_price => 'Total Termin (' . Rupiah::format($sum) . ') Harus Sama Dengan Harga Final (' . Rupiah::format($inv->final_price) . ')',
                    $inv->hasPayments() => 'Sudah Ada Pembayaran',
                    default => null,
                };

                if ($error) {
                    Notification::make()->title('Jadwal Belum Disimpan')->body($error)->danger()->send();
                    $action->halt();
                }

                DB::transaction(function () use ($inv, $terms) {
                    $inv->paymentTerms()->delete();

                    foreach ($terms as $i => $t) {
                        $inv->paymentTerms()->create([
                            'term_number' => $i + 1,
                            'due_date' => $t['due_date'],
                            'amount' => $t['amount'],
                        ]);
                    }
                });

                Notification::make()->title('Jadwal Termin Tersimpan')->success()->send();
            });
    }

    // ================= CATAT / BATALKAN PEMBAYARAN (record = PaymentTerm) =================

    public static function recordPayment(): Action
    {
        return Action::make('recordPayment')
            ->label('Catat lunas')
            ->icon(Heroicon::OutlinedBanknotes)
            ->color('success')
            ->visible(fn (PaymentTerm $record) => ! $record->isPaid())
            ->disabled(fn (PaymentTerm $record) => $record->invoice?->paymentBlockedReason() !== null)
            ->tooltip(fn (PaymentTerm $record) => $record->invoice?->paymentBlockedReason())
            ->modalHeading(fn (PaymentTerm $record) => "Pembayaran termin {$record->term_number}")
            ->modalDescription(fn (PaymentTerm $record) => Rupiah::format($record->amount)
                . ' · jatuh tempo ' . $record->due_date?->format('d/m/Y'))
            ->modalWidth('xl')
            ->modalSubmitActionLabel('Simpan pembayaran')
            ->fillForm(fn () => ['paid_at' => now()->toDateString()])
            ->schema(fn (PaymentTerm $record) => [
                DatePicker::make('paid_at')
                    ->label('Tanggal bayar')
                    ->native(false)
                    ->displayFormat('d/m/Y')
                    ->minDate($record->invoice?->invoice_date)
                    ->maxDate(now())
                    ->required(),
                FileUpload::make('proof_file')
                    ->label('Bukti bayar')
                    ->disk('public')
                    ->directory('bukti-bayar')
                    ->acceptedFileTypes(['application/pdf', 'image/jpeg', 'image/png'])
                    ->maxSize(10240)
                    ->required(),
                Textarea::make('notes')->label('Catatan')->rows(2),
            ])
            ->action(function (PaymentTerm $record, array $data): void {
                $record->update([...$data, 'user_id' => Auth::id()]);

                $invoice = $record->invoice->fresh();

                Notification::make()
                    ->title($invoice->isCleared()
                        ? "Invoice {$invoice->invoice_number} CLEAR — semua termin lunas 🎉"
                        : 'Pembayaran tersimpan. Sisa tagihan ' . Rupiah::format($invoice->outstanding_amount))
                    ->success()
                    ->send();
            });
    }

    public static function cancelPayment(): Action
    {
        return Action::make('cancelPayment')
            ->label('Batalkan pembayaran')
            ->icon(Heroicon::OutlinedArrowUturnLeft)
            ->color('danger')
            ->visible(fn (PaymentTerm $record) => $record->isPaid())
            ->requiresConfirmation()
            ->modalDescription('Status termin kembali "Belum dibayar". File bukti bayar dilepas dari termin ini.')
            ->action(function (PaymentTerm $record): void {
                $record->update(['paid_at' => null, 'proof_file' => null, 'user_id' => null]);
                Notification::make()->title('Pembayaran dibatalkan.')->success()->send();
            });
    }
}