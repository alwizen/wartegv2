<?php

namespace App\Filament\Pages;

use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Section;
use Filament\Forms\Form;
use Filament\Pages\Dashboard\Concerns\HasFiltersForm;
use Filament\Pages\Dashboard as BaseDashboard;
use App\Filament\Widgets\QuickActions;
use Filament\Facades\Filament;

class Dashboard extends BaseDashboard
{
    use HasFiltersForm;

    public function filtersForm(Form $form): Form
    {
        return $form
            ->schema([
            Section::make()
            ->schema([
                DatePicker::make('startDate')
                ->label('Dari Tanggal'),
                DatePicker::make('endDate')
                ->label('Sampai Tanggal'),
            ])
            ->columns(2),
        ]);
    }

    public function getHeaderWidgets(): array
    {
        return [
            QuickActions::class ,
        ];
    }

    public function getWidgets(): array
    {
        return collect(Filament::getWidgets())
            ->reject(fn(string $widget) => $widget === QuickActions::class)
            ->values()
            ->toArray();
    }
}