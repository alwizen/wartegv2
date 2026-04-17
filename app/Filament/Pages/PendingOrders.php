<?php

namespace App\Filament\Pages;

use App\Models\Order;
use Filament\Pages\Page;
use Filament\Tables;
use Filament\Tables\Table;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\BadgeColumn;
use Filament\Tables\Columns\Summarizers\Sum;
use Illuminate\Database\Eloquent\Builder;
use Filament\Forms;
use Filament\Forms\Components\DatePicker;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Filament\Notifications\Notification;
use Filament\Infolists\Components\TextEntry;
use Filament\Infolists\Components\Section;
use Filament\Infolists\Components\RepeaterEntry;
use Filament\Infolists\Components\RepeatableEntry;

class PendingOrders extends Page implements Tables\Contracts\HasTable
{
    use Tables\Concerns\InteractsWithTable;

    protected static ?string $navigationIcon = 'heroicon-o-exclamation-circle';

    protected static ?string $navigationLabel = 'Pesanan Belum Lunas';

    protected static ?string $title = 'Pesanan Belum Lunas';

    protected static ?string $navigationGroup = 'Transaksi';

    protected static ?int $navigationSort = 11; // Set this to control where it appears in the navigation

    protected static string $view = 'filament.pages.pending-orders';

    public static function getNavigationBadge(): ?string
    {
        return Order::where('payment_status', 'pending')->count();
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'warning';
    }

    public function table(Table $table): Table
    {
        return $table
        ->query(
            Order::query()
            ->where('payment_status', 'pending')
            ->latest('created_at')
        )
        ->columns([
            TextColumn::make('#')
            ->rowIndex(),
                  TextColumn::make('order_date')
                  ->date('d M Y')
                  ->sortable()
                  ->searchable(),
                  TextColumn::make('order_number')
                  ->searchable(),
                  TextColumn::make('customer_name')
                  ->searchable(),
                  BadgeColumn::make('payment_status')
                  ->colors([
                      'warning' => 'pending',
                  ]),
                  TextColumn::make('total_amount')
                  ->money('IDR')
                  ->sortable()
                  ->summarize(
                      Sum::make()
                      ->label('Total')
                      ->formatStateUsing(fn(string $state): string => 'Rp ' . number_format($state, 0, ',', '.')),
                  ),
                  TextColumn::make('created_at')
                  ->dateTime('d M Y, H:i')
                  ->sortable()
                  ->toggleable(isToggledHiddenByDefault: true),
        ])
        ->defaultPaginationPageOption(50)
        ->defaultSort('created_at', 'desc')
        ->modifyQueryUsing(fn(Builder $query) => $query->with('orderItems.product')) // Eager loading
        ->filters([
            Tables\Filters\Filter::make('order_date')
            ->form([
                DatePicker::make('from'),
                   DatePicker::make('until'),
            ])
            ->query(function (Builder $query, array $data): Builder {
                return $query
                ->when(
                    $data['from'],
                    fn(Builder $query, $date): Builder => $query->whereDate('order_date', '>=', $date),
                )
                ->when(
                    $data['until'],
                    fn(Builder $query, $date): Builder => $query->whereDate('order_date', '<=', $date),
                );
            }),
            Tables\Filters\Filter::make('today')
            ->label('Hari Ini')
            ->query(fn(Builder $query): Builder => $query->whereDate('order_date', Carbon::today()))
            ->toggle(),
        ])
        ->actions([
            // Print action
            Tables\Actions\Action::make('print')
            ->label('Print')
            ->icon('heroicon-o-printer')
            ->action(function (Order $record) {
                // Generate print view
                return response()->streamDownload(function () use ($record) {
                    echo view('orders.print-receipt', [
                        'order' => $record,
                        'orderItems' => $record->orderItems,
                    ])->render();
                }, $record->order_number . '_' . $record->customer_name . '.txt');
            })
            ->tooltip('Print struk pesanan'),

                  Tables\Actions\Action::make('view')
                  ->label('Lihat')
                  ->icon('heroicon-o-eye')
                  ->modalHeading('Detail Pesanan')
                  ->modalContent(function (Order $record) {
                      return \Filament\Infolists\Infolist::make()
                      ->record($record)
                      ->schema([
                          Section::make('Informasi Pemesan')
                          ->schema([
                              TextEntry::make('order_number')->label('No Pesanan'),
                                   TextEntry::make('order_date')->date('d M Y'),
                                   TextEntry::make('customer_name')->label('Nama Customer'),
                          ])
                          ->columns(3),
                               Section::make('Item Pesanan')
                               ->schema([
                                   // Add a custom header row
                                   \Filament\Infolists\Components\Grid::make(3)
                                   ->schema([
                                       TextEntry::make('Produk')
                                       // ->label('Produk')
                                       // ->state('Produk')
                                       ->weight('bold'),
                                            TextEntry::make('Jumlah')
                                            // ->label('Jumlah')
                                            // ->state('Jumlah')
                                            ->weight('bold'),
                                            TextEntry::make('Subtotal')
                                            // ->label('Subtotal')
                                            // ->state('Subtotal')
                                            ->weight('bold'),
                                   ]),

                                   // Items list without repeating labels
                                   RepeatableEntry::make('orderItems')
                                   ->schema([
                                       TextEntry::make('product.name')->label(false),
                                            TextEntry::make('quantity')->label(false),
                                            TextEntry::make('subtotal')->money('IDR')->label(false),
                                   ])
                                   ->columns(3)
                                   ->contained(false)
                                   ->hiddenLabel(), // Hide the "Order Items" label
                               ])
                               ->columns(1),
                               Section::make('Pembayaran')
                               ->schema([
                                   TextEntry::make('payment_status')->label('Status Pembayaran'),
                                        TextEntry::make('total_amount')->label('Total')->money('IDR'),
                               ])
                               ->columns(2),
                      ]);
                  }),
                  // Mark as paid action
                  Tables\Actions\Action::make('mark_as_paid')
                  ->label('Tandai Lunas')
                  ->icon('heroicon-o-check-circle')
                  ->color('success')
                  ->action(function (Order $record): void {
                      $record->payment_status = 'paid';
                      $record->save();

                      // Show notification
                      Notification::make()
                      ->title('Pesanan ditandai sebagai lunas')
                      ->success()
                      ->send();

                      // Refresh the table
                      // $this->refreshTable();
                  })
                  ->requiresConfirmation()
                  ->modalHeading('Tandai Pesanan Sebagai Lunas')
                  ->modalDescription('Apakah Anda yakin ingin menandai pesanan ini sebagai lunas?')
                  ->modalSubmitActionLabel('Ya, Tandai Lunas'),

                  // Edit order
                  Tables\Actions\Action::make('edit')
                  ->label('Edit')
                  ->icon('heroicon-o-pencil')
                  ->url(fn(Order $record): string => route('filament.admin.resources.orders.edit', ['record' => $record])),
        ])
        ->bulkActions([
            Tables\Actions\BulkAction::make('mark_as_paid_bulk')
            ->label('Tandai Semua Lunas')
            ->icon('heroicon-o-check-circle')
            ->color('success')
            ->action(function ($records): void {
                $count = $records->count();
                foreach ($records as $record) {
                    $record->payment_status = 'paid';
                    $record->save();
                }

                // Show notification
                Notification::make()
                ->title($count . ' pesanan ditandai sebagai lunas')
                ->success()
                ->send();

                $this->refreshTable();
            })
            ->requiresConfirmation()
            ->modalHeading('Tandai Semua Pesanan Sebagai Lunas')
            ->modalDescription('Apakah Anda yakin ingin menandai semua pesanan yang dipilih sebagai lunas?')
            ->modalSubmitActionLabel('Ya, Tandai Semua Lunas')
            ->deselectRecordsAfterCompletion(),
        ]);
    }
}
