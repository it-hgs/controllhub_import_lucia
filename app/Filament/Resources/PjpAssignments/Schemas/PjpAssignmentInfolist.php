<?php

namespace App\Filament\Resources\PjpAssignments\Schemas;

use Filament\Infolists\Components\IconEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Schema;

class PjpAssignmentInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextEntry::make('retailer_code'),
                TextEntry::make('retailer_name')
                    ->placeholder('-'),
                TextEntry::make('sr_code')
                    ->placeholder('-'),
                TextEntry::make('sr_name')
                    ->placeholder('-'),
                TextEntry::make('pjp_code'),
                TextEntry::make('pjp_code_id')
                    ->numeric()
                    ->placeholder('-'),
                TextEntry::make('original_alternate_route')
                    ->placeholder('-'),
                IconEntry::make('has_change')
                    ->boolean(),
                IconEntry::make('is_synced')
                    ->boolean(),
                TextEntry::make('synced_at')
                    ->dateTime()
                    ->placeholder('-'),
                TextEntry::make('synced_by')
                    ->numeric()
                    ->placeholder('-'),
                TextEntry::make('import_batch_id')
                    ->placeholder('-'),
                TextEntry::make('imported_by')
                    ->numeric()
                    ->placeholder('-'),
                TextEntry::make('created_at')
                    ->dateTime()
                    ->placeholder('-'),
                TextEntry::make('updated_at')
                    ->dateTime()
                    ->placeholder('-'),
            ]);
    }
}
