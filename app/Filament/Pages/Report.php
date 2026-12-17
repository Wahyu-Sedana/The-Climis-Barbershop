<?php

namespace App\Filament\Pages;

use App\Enums\ReservationStatus;
use App\Models\Reservation;
use Filament\Actions\Action;
use Filament\Forms\Components\DatePicker;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\Summarizers\Count;
use Filament\Tables\Columns\Summarizers\Sum;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Enums\FiltersLayout;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use UnitEnum;

class Report extends Page implements HasTable
{
    use InteractsWithTable;

    protected string $view = 'filament.pages.report';

    protected static string|UnitEnum|null $navigationGroup = 'Reservasi';

    protected static ?int $navigationSort = 3;

    protected static ?string $navigationLabel = 'Laporan';

    protected static ?string $title = 'Laporan Reservasi';

    protected function getHeaderActions(): array
    {
        return [
            Action::make('print')
                ->label('Cetak Laporan')
                ->icon(Heroicon::OutlinedPrinter)
                ->url(fn (): string => route('reports.reservations.print', [
                    'from' => $this->tableFilters['period']['from'] ?? null,
                    'until' => $this->tableFilters['period']['until'] ?? null,
                    'status' => $this->tableFilters['status']['value'] ?? null,
                    'branch' => $this->tableFilters['branch']['value'] ?? null,
                ]))
                ->openUrlInNewTab(),
        ];
    }

    public function table(Table $table): Table
    {
        return $table
            ->query(Reservation::query()->with(['user', 'branch', 'services', 'barber']))
            ->defaultSort('reservation_date')
            ->columns([
                TextColumn::make('code')->label('Kode')->searchable(),
                TextColumn::make('reservation_date')->label('Tanggal')->date('d M Y')->sortable(),
                TextColumn::make('start_time')->label('Jam')
                    ->formatStateUsing(fn (Reservation $record): string => substr($record->start_time, 0, 5)),
                TextColumn::make('user.name')->label('Pelanggan')->searchable(),
                TextColumn::make('branch.name')->label('Cabang'),
                TextColumn::make('services.name')->label('Layanan')->listWithLineBreaks(),
                TextColumn::make('barber.name')->label('Kapster'),
                TextColumn::make('status')->label('Status')->badge()
                    ->summarize(Count::make()->label('Jumlah reservasi')),
                TextColumn::make('price')->label('Harga')->money('IDR', locale: 'id', decimalPlaces: 0)
                    ->summarize(
                        Sum::make()
                            ->label('Pendapatan (selesai)')
                            ->money('IDR', locale: 'id', decimalPlaces: 0)
                            ->query(fn ($query) => $query->where('status', ReservationStatus::Completed->value)),
                    ),
            ])
            ->filters([
                Filter::make('period')
                    ->schema([
                        DatePicker::make('from')->label('Dari tanggal')->default(now()->startOfMonth()),
                        DatePicker::make('until')->label('Sampai tanggal')->default(now()->endOfMonth()),
                    ])
                    ->columns(2)
                    ->query(fn (Builder $query, array $data): Builder => $query
                        ->when($data['from'] ?? null, fn (Builder $query, $date) => $query->whereDate('reservation_date', '>=', $date))
                        ->when($data['until'] ?? null, fn (Builder $query, $date) => $query->whereDate('reservation_date', '<=', $date))),
                SelectFilter::make('status')->label('Status')->options(ReservationStatus::class),
                SelectFilter::make('branch')->label('Cabang')->relationship('branch', 'name'),
            ])
            ->filtersLayout(FiltersLayout::AboveContent)
            ->filtersFormColumns(4)
            ->deferFilters(false);
    }
}
