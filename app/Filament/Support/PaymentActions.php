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
        return Action::make('schedule')
            ->label(fn () => match (true) {
                $invoice()->payment_method === PaymentMethod::Cash => $invoice()->paymentTerms()->exists() ? 'Ubah Jatuh Tempo' : 'Atur Jatuh Tempo',
                default => $invoice()->paymentTerms()->exists() ? 'Ubah Jadwal Cicilan' : 'Atur Jadwal Cicilan',
            })
            ->icon(Heroicon::OutlinedCalendarDays)
            ->color(fn () => $invoice()->isScheduleValid() ? 'gray' : 'primary')
            ->disabled(fn () => $invoice()->hasPayments())
            ->tooltip(fn () => $invoice()->hasPayments() ? 'Sudah Ada Pembayaran' : null)
            ->modalHeading(fn () => $invoice()->payment_method === PaymentMethod::Cash ? 'Pembayaran Cash' : 'Jadwal Cicilan')
            ->modalDescription(fn () => 'Harga Final ' . Rupiah::format($invoice()->final_price))
            ->modalWidth(fn () => $invoice()->payment_method === PaymentMethod::Cash ? 'md' : '3xl')
            ->modalSubmitActionLabel('Simpan')
            ->fillForm(function () use ($invoice): array {
                $inv = $invoice();
                $isCash = $inv->payment_method === PaymentMethod::Cash;
                $firstDue = ($inv->invoice_date ?? now())->copy()->addDays(30)->toDateString();

                $terms = $inv->paymentTerms->isNotEmpty()
                    ? $inv->paymentTerms->mapWithKeys(fn (PaymentTerm $t) => ['t' . $t->id => [
                        'due_date' => $t->due_date?->toDateString(),
                        'amount' => $t->amount,
                    ]])->all()
                    : static::split((int) $inv->final_price, $isCash ? 1 : 2, $firstDue, 1);

                return [
                    'cash_due' => $inv->paymentTerms->first()?->due_date?->toDateString() ?? $firstDue,
                    'split_count' => $isCash ? 1 : max(2, count($terms)),
                    'first_due' => $firstDue,
                    'interval_months' => 1,
                    'terms' => $terms,
                ];
            })
            ->schema(function () use ($invoice): array {
                $inv = $invoice();
                $total = (int) $inv->final_price;
                $isCash = $inv->payment_method === PaymentMethod::Cash;

                // Cash: langsung 1x bayar, cukup jatuh tempo
                if ($isCash) {
                    return [
                        TextEntry::make('cash_total')
                            ->label('Total Dibayar Sekali')
                            ->state(Rupiah::format($total))
                            ->weight('semibold'),
                        DatePicker::make('cash_due')
                            ->label('Jatuh Tempo')
                            ->native(false)
                            ->displayFormat('d/m/Y')
                            ->required(),
                    ];
                }

                return [
                    Section::make('Bagi Cicilan')
                        ->columns(['default' => 1, 'md' => 3])
                        ->schema([
                            TextInput::make('split_count')
                                ->label('Jumlah Cicilan')
                                ->numeric()
                                ->minValue(2)
                                ->maxValue(36)
                                ->suffix('Kali'),
                            DatePicker::make('first_due')
                                ->label('Jatuh Tempo Cicilan 1')
                                ->native(false)
                                ->displayFormat('d/m/Y'),
                            TextInput::make('interval_months')
                                ->label('Jarak Antar Cicilan')
                                ->numeric()
                                ->minValue(1)
                                ->suffix('Bulan'),
                            Actions::make([
                                Action::make('doSplit')
                                    ->label('Bagi Rata')
                                    ->icon(Heroicon::OutlinedCalculator)
                                    ->action(function ($get, $set) use ($total) {
                                        $set('terms', static::split(
                                            $total,
                                            (int) ($get('split_count') ?: 1),
                                            (string) ($get('first_due') ?: now()->toDateString()),
                                            (int) ($get('interval_months') ?: 1),
                                        ));
                                    }),
                            ])->columnSpanFull(),
                        ]),

                    Repeater::make('terms')
                        ->label('Cicilan')
                        ->columns(['default' => 1, 'md' => 2])
                        ->live()
                        ->reorderable(false)
                        ->addActionLabel('Tambah Cicilan')
                        ->itemLabel('Cicilan')
                        ->itemNumbers()
                        ->minItems(2)
                        ->maxItems(36)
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

                            return 'Total ' . Rupiah::format($sum) . ' Dari Harga Final ' . Rupiah::format($total)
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
                $isCash = $inv->payment_method === PaymentMethod::Cash;
                if ($isCash) {
                    $data['terms'] = [['due_date' => $data['cash_due'], 'amount' => (int) $inv->final_price]];
                }
                $terms = collect($data['terms'] ?? [])
                    ->map(fn ($t) => ['due_date' => $t['due_date'], 'amount' => static::toInt($t['amount'])])
                    ->sortBy('due_date')
                    ->values();

                $sum = $terms->sum('amount');

                $error = match (true) {
                    $sum !== (int) $inv->final_price => 'Total Cicilan (' . Rupiah::format($sum) . ') Harus Sama Dengan Harga Final (' . Rupiah::format($inv->final_price) . ')',
                    $isCash && $terms->count() !== 1 => 'Pembayaran Cash harus 1 termin. Ubah cara bayar invoice ke Cicilan bila lebih dari 1.',
                    ! $isCash && $terms->count() < 2 => 'Cicilan Minimal 2 Kali',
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

                Notification::make()->title('Jadwal Tersimpan')->success()->send();
            });
    }

    /** Hapus seluruh jadwal (kembali kosong) selama belum ada pembayaran. */
    public static function clearSchedule(Closure $invoice): Action
    {
        return Action::make('clearSchedule')
            ->label('Hapus Jadwal')
            ->icon(Heroicon::OutlinedTrash)
            ->color('danger')
            ->outlined()
            ->visible(fn () => $invoice()->paymentTerms()->exists() && ! $invoice()->hasPayments())
            ->requiresConfirmation()
            ->modalHeading('Hapus Jadwal Pembayaran')
            ->modalDescription('Jadwal Akan Dikosongkan & Bisa Dibuat Ulang.')
            ->action(function () use ($invoice): void {
                $invoice()->paymentTerms()->delete();
                Notification::make()->title('Jadwal Dihapus')->success()->send();
            });
    }

    // ================= CATAT / BATALKAN PEMBAYARAN (record = PaymentTerm) =================

    public static function recordPayment(): Action
    {
        return Action::make('recordPayment')
            ->label('Catat Lunas')
            ->icon(Heroicon::OutlinedBanknotes)
            ->color('success')
            ->visible(fn (PaymentTerm $record) => ! $record->isPaid())
            ->disabled(fn (PaymentTerm $record) => $record->invoice?->paymentBlockedReason() !== null)
            ->tooltip(fn (PaymentTerm $record) => $record->invoice?->paymentBlockedReason())
            ->modalHeading(fn (PaymentTerm $record) => $record->invoice?->payment_method === PaymentMethod::Cash
                ? 'Catat Pembayaran Cash'
                : "Catat Pembayaran Cicilan {$record->term_number}")
            ->modalDescription(fn (PaymentTerm $record) => Rupiah::format($record->amount)
                . ' · Jatuh Tempo ' . $record->due_date?->format('d/m/Y'))
            ->modalWidth('xl')
            ->modalSubmitActionLabel('Simpan')
            ->fillForm(fn () => ['paid_at' => now()->toDateString()])
            ->schema(fn (PaymentTerm $record) => [
                DatePicker::make('paid_at')
                    ->label('Tanggal Bayar')
                    ->native(false)
                    ->displayFormat('d/m/Y')
                    ->minDate($record->invoice?->invoice_date)
                    ->maxDate(now())
                    ->required(),
                FileUpload::make('proof_file')
                    ->label('Bukti Bayar (PDF / Gambar)')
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
                        ? "Invoice {$invoice->invoice_number} Clear, Semua Lunas"
                        : 'Pembayaran Tersimpan · Sisa ' . Rupiah::format($invoice->outstanding_amount))
                    ->success()
                    ->send();
            });
    }

    public static function cancelPayment(): Action
    {
        return Action::make('cancelPayment')
            ->label('Batalkan Pembayaran')
            ->icon(Heroicon::OutlinedArrowUturnLeft)
            ->color('danger')
            ->visible(fn (PaymentTerm $record) => $record->isPaid())
            ->requiresConfirmation()
            ->modalHeading('Batalkan Pembayaran')
            ->modalDescription('Status Kembali Belum Dibayar & Bukti Bayar Dilepas.')
            ->action(function (PaymentTerm $record): void {
                $record->update(['paid_at' => null, 'proof_file' => null, 'user_id' => null]);
                Notification::make()->title('Pembayaran Dibatalkan')->success()->send();
            });
    }
}