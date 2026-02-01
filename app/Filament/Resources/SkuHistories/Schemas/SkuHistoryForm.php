<?php

namespace App\Filament\Resources\SkuHistories\Schemas;

use Filament\Schemas\Components\Section;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\ViewField;
use Filament\Schemas\Schema;

class SkuHistoryForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Search SKU History')
                    ->description('Masukkan BKB Code atau Invoice Number untuk melihat hierarchy')
                    ->schema([
                        TextInput::make('bkb_code')
                            ->label('BKB Code')
                            ->placeholder('Contoh: TGU0008-INVO-202512-0013')
                            ->helperText('Masukkan BKB code untuk melihat alur dari BKB → Dispatch → Picking List → Invoice → SKU')
                            ->required()
                            ->maxLength(255),
                    ]),
            ]);
    }
}
