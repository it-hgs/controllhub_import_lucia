<?php

namespace App\Filament\Resources\SoApprovalConfigs\Schemas;

use App\Models\SoApprovalConfig;
use Filament\Infolists\Components\IconEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Schema;

class SoApprovalConfigInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextEntry::make('code'),
                TextEntry::make('name'),
                TextEntry::make('description')
                    ->placeholder('-')
                    ->columnSpanFull(),
                TextEntry::make('threshold_type'),
                TextEntry::make('min_percent')
                    ->numeric()
                    ->placeholder('-'),
                TextEntry::make('max_percent')
                    ->numeric()
                    ->placeholder('-'),
                TextEntry::make('min_amount')
                    ->numeric()
                    ->placeholder('-'),
                TextEntry::make('max_amount')
                    ->numeric()
                    ->placeholder('-'),
                TextEntry::make('approval_level')
                    ->numeric(),
                TextEntry::make('approver_role')
                    ->placeholder('-'),
                TextEntry::make('priority')
                    ->numeric(),
                IconEntry::make('is_active')
                    ->boolean(),
                TextEntry::make('created_at')
                    ->dateTime()
                    ->placeholder('-'),
                TextEntry::make('updated_at')
                    ->dateTime()
                    ->placeholder('-'),
                TextEntry::make('deleted_at')
                    ->dateTime()
                    ->visible(fn (SoApprovalConfig $record): bool => $record->trashed()),
            ]);
    }
}
