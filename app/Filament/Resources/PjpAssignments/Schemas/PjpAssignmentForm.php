<?php

namespace App\Filament\Resources\PjpAssignments\Schemas;

use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;

class PjpAssignmentForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('retailer_code')
                    ->required(),
                TextInput::make('retailer_name'),
                TextInput::make('sr_code'),
                TextInput::make('sr_name'),
                TextInput::make('pjp_code')
                    ->required(),
                TextInput::make('pjp_code_id')
                    ->numeric(),
                TextInput::make('original_alternate_route'),
                Toggle::make('has_change')
                    ->required(),
                Toggle::make('is_synced')
                    ->required(),
                DateTimePicker::make('synced_at'),
                TextInput::make('synced_by')
                    ->numeric(),
                TextInput::make('import_batch_id'),
                TextInput::make('imported_by')
                    ->numeric(),
            ]);
    }
}
