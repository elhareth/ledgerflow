<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use Filament\Forms\Components\Field;
use Filament\Tables\Columns\Column;
use Filament\Forms\Components\Base\Component as BaseFormComponent;
use Filament\Tables\Columns\Base\Component as BaseColumnComponent;

class FilamentTranslationProvider extends ServiceProvider
{
    /**
     * Register services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap services.
     */
    public function boot(): void
    {
        Field::configureUsing(function (Field $field): void {
            $field->translateLabel();
        });

        Column::configureUsing(function (Column $column): void {
            $column->translateLabel();
        });
    }
}
