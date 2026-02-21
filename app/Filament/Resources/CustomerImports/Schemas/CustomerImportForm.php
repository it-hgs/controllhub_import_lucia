<?php

namespace App\Filament\Resources\CustomerImports\Schemas;

use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;

class CustomerImportForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('import_batch_id')
                    ->required(),
                TextInput::make('source')
                    ->required()
                    ->default('manual'),
                TextInput::make('retailer_code')
                    ->required(),
                TextInput::make('business_name'),
                TextInput::make('sales_attribute'),
                TextInput::make('latitude')
                    ->numeric(),
                TextInput::make('longitude')
                    ->numeric(),
                TextInput::make('credit_limit')
                    ->numeric(),
                TextInput::make('telephone')
                    ->tel(),
                TextInput::make('mobile'),
                TextInput::make('email')
                    ->label('Email address')
                    ->email(),
                TextInput::make('fax'),
                TextInput::make('contact_person'),
                TextInput::make('address_line1'),
                TextInput::make('address_line2'),
                TextInput::make('address_line3'),
                TextInput::make('city'),
                TextInput::make('postcode'),
                TextInput::make('state'),
                TextInput::make('district'),
                TextInput::make('sub_district'),
                TextInput::make('village'),
                TextInput::make('country')
                    ->default('Indonesia'),
                TextInput::make('retailer_address_address_line1_2'),
                TextInput::make('retailer_address_address_line2_2'),
                TextInput::make('retailer_address_address_line3_2'),
                TextInput::make('retailer_address_district_2'),
                TextInput::make('retailer_address_sub_district_2'),
                TextInput::make('retailer_address_village_2'),
                TextInput::make('retailer_address_city_2'),
                TextInput::make('retailer_address_postcode_2'),
                TextInput::make('retailer_address_state_2'),
                TextInput::make('retailer_address_contact_person_2'),
                TextInput::make('company_tax_identifier'),
                TextInput::make('retailer_tax_identifier'),
                DatePicker::make('tax_registration_date'),
                TextInput::make('tax_name'),
                TextInput::make('customer_tax_name'),
                TextInput::make('customer_tax_address_line1'),
                TextInput::make('customer_tax_address_line2'),
                TextInput::make('customer_tax_address_line3'),
                TextInput::make('customer_tax_district'),
                TextInput::make('customer_tax_sub_district'),
                TextInput::make('customer_tax_postcode'),
                TextInput::make('customer_tax_city'),
                TextInput::make('customer_tax_state'),
                TextInput::make('customer_tax_country'),
                TextInput::make('customer_tax_area'),
                TextInput::make('customer_tax_contact_person'),
                TextInput::make('Branch'),
                Toggle::make('special_retail')
                    ->required(),
                TextInput::make('status'),
                Toggle::make('retailer_exists')
                    ->required(),
                TextInput::make('changes_detected'),
                TextInput::make('changes_count')
                    ->required()
                    ->numeric()
                    ->default(0),
                Select::make('import_status')
                    ->options([
            'pending' => 'Pending',
            'validated' => 'Validated',
            'approved' => 'Approved',
            'rejected' => 'Rejected',
            'synced' => 'Synced',
        ])
                    ->default('pending')
                    ->required(),
                TextInput::make('validation_errors'),
                TextInput::make('approved_by')
                    ->numeric(),
                DateTimePicker::make('approved_at'),
                Textarea::make('rejection_reason')
                    ->columnSpanFull(),
                DateTimePicker::make('synced_at'),
                TextInput::make('synced_by')
                    ->numeric(),
            ]);
    }
}
