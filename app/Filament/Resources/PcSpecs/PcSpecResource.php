<?php

namespace App\Filament\Resources\PcSpecs;

// File: app/Filament/Resources/PcSpecs/PcSpecResource.php  (FILE BARU)

use App\Enums\PcRole;
use App\Enums\PcSource;
use App\Filament\Resources\PcSpecs\Pages\ManagePcSpecs;
use App\Models\PcSpec;
use BackedEnum;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ForceDeleteAction;
use Filament\Actions\ReplicateAction;
use Filament\Actions\RestoreAction;
use Filament\Actions\RestoreBulkAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\ToggleButtons;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use UnitEnum;

class PcSpecResource extends Resource
{
    protected static ?string $model = PcSpec::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCpuChip;
    protected static string|UnitEnum|null $navigationGroup = 'Master Data';
    protected static ?string $navigationLabel = 'Spesifikasi PC';
    protected static ?string $modelLabel = 'spesifikasi PC';
    protected static ?string $pluralModelLabel = 'Spesifikasi PC';
    protected static ?int $navigationSort = 2;
    protected static ?string $recordTitleAttribute = 'name';

    // ---------------- FORM ----------------
    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Identitas')
                ->columns(2)
                ->columnSpanFull()
                ->schema([
                    TextInput::make('name')
                        ->label('Nama spesifikasi')
                        ->placeholder('contoh: Paket VP6 Standar 2026')
                        ->required()
                        ->maxLength(150)
                        ->unique(ignoreRecord: true)
                        ->columnSpanFull(),

                    ToggleButtons::make('source')
                        ->label('Asal PC')
                        ->options(PcSource::class)
                        ->inline()
                        ->required()
                        ->default(PcSource::PaketViewpoint->value)
                        ->helperText('Paket ViewPoint = PC dibeli bersama ViewPoint. Milik RS = PC yang sudah ada di rumah sakit.'),

                    Select::make('role')
                        ->label('Peran')
                        ->options(PcRole::class)
                        ->native(false)
                        ->placeholder('Pilih peran'),
                ]),

            Section::make('Spesifikasi')
                ->description('Boleh dikosongkan untuk PC milik RS yang speknya belum diketahui.')
                ->columns(2)
                ->columnSpanFull()
                ->schema([
                    TextInput::make('cpu')->label('CPU')->maxLength(150)
                        ->placeholder('Intel Core i5-10400F'),
                    TextInput::make('ram')->label('RAM')->maxLength(100)
                        ->placeholder('16 GB DDR4'),
                    TextInput::make('storage')->label('Storage')->maxLength(150)
                        ->placeholder('SSD NVMe 256 GB'),
                    TextInput::make('vga')->label('VGA')->maxLength(150)
                        ->placeholder('Nvidia GTX 750 Ti 4 GB'),
                    TextInput::make('os')->label('Sistem operasi')->maxLength(100)
                        ->placeholder('Windows 11 Pro 64-bit'),
                    Toggle::make('is_active')->label('Aktif')->default(true)->inline(false),
                    Textarea::make('notes')->label('Catatan')->rows(2)->columnSpanFull(),
                ]),
        ]);
    }

    // ---------------- TABEL ----------------
    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('name')
            ->striped()
            ->columns([
                TextColumn::make('name')
                    ->label('Nama')
                    ->weight('medium')
                    ->searchable()
                    ->sortable()
                    ->description(fn (PcSpec $r) => $r->summary ?: '—'),

                TextColumn::make('source')
                    ->label('Asal')
                    ->badge()
                    ->sortable(),

                TextColumn::make('role')
                    ->label('Peran')
                    ->placeholder('—')
                    ->sortable(),

                ToggleColumn::make('is_active')->label('Aktif'),

                TextColumn::make('cpu')->label('CPU')->searchable()->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('ram')->label('RAM')->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('storage')->label('Storage')->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('vga')->label('VGA')->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('os')->label('OS')->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('source')->label('Asal')->options(PcSource::class),
                SelectFilter::make('role')->label('Peran')->options(PcRole::class),
                TernaryFilter::make('is_active')->label('Status')->trueLabel('Aktif')->falseLabel('Nonaktif'),
                TrashedFilter::make()->label('Data terhapus'),
            ])
            ->recordActions([
                EditAction::make()->iconButton()->tooltip('Ubah')->modalWidth('3xl'),
                ReplicateAction::make()
                    ->iconButton()
                    ->tooltip('Duplikat')
                    ->modalHeading('Duplikat spesifikasi')
                    ->modalDescription('Membuat salinan spesifikasi ini dengan nama "(salinan)". Ubah setelahnya.')
                    ->beforeReplicaSaved(function (PcSpec $replica): void {
                        // beri nama baru yang unik
                        $base = $replica->name . ' (salinan)';
                        $replica->name = $base;
                        $i = 2;
                        while (PcSpec::withTrashed()->where('name', $replica->name)->exists()) {
                            $replica->name = "{$base} {$i}";
                            $i++;
                        }
                    }),
                DeleteAction::make()->iconButton()->tooltip('Hapus'),
                RestoreAction::make()->iconButton()->tooltip('Pulihkan'),
                ForceDeleteAction::make()->iconButton()->tooltip('Hapus permanen'),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                    RestoreBulkAction::make(),
                ]),
            ])
            ->emptyStateHeading('Belum ada spesifikasi PC')
            ->emptyStateDescription('Klik "Tambah spesifikasi PC" untuk mulai.');
    }

    public static function getPages(): array
    {
        return [
            'index' => ManagePcSpecs::route('/'),
        ];
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->withoutGlobalScopes([SoftDeletingScope::class]);
    }
}