<?php

namespace App\Filament\Resources\SoInvoices\Schemas;

use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class SoInvoiceForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Invoice Information')
                    ->schema([
                        TextInput::make('invoice_number')
                            ->label('Invoice Number')
                            ->disabled()
                            ->dehydrated(false),
                            
                        TextInput::make('order_code_h')
                            ->label('Order Code')
                            ->disabled()
                            ->dehydrated(false),
                            
                        DatePicker::make('invoice_date')
                            ->label('Invoice Date')
                            ->disabled()
                            ->dehydrated(false),
                            
                        Select::make('invoice_status')
                            ->label('Invoice Status')
                            ->options([
                                'NOT_GENERATED' => 'Not Generated',
                                'GENERATED' => 'Generated',
                                'SENT' => 'Sent',
                                'FAILED' => 'Failed',
                            ])
                            ->disabled()
                            ->dehydrated(false),
                    ])
                    ->columns(2),
                    
                Section::make('Notes')
                    ->schema([
                        Textarea::make('approval_notes')
                            ->label('Approval Notes')
                            ->rows(3)
                            ->disabled()
                            ->dehydrated(false),
                            
                        Textarea::make('sync_message')
                            ->label('Sync Message')
                            ->rows(3)
                            ->disabled()
                            ->dehydrated(false),
                    ]),
            ]);
    }
}

