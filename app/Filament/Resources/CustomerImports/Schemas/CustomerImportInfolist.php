<?php

namespace App\Filament\Resources\CustomerImports\Schemas;

use Filament\Infolists\Components\Grid;
use Filament\Infolists\Components\Group;
use Filament\Infolists\Components\IconEntry;
use Filament\Infolists\Components\RepeatableEntry;
use Filament\Schemas\Components\Section;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Schema;
use Filament\Support\Enums\FontWeight;
use Illuminate\Support\HtmlString;

class CustomerImportInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->columns(3)
            ->components([
                // Import Status Section
                Section::make('Import Status')
                    ->icon('heroicon-o-clipboard-document-check')
                    ->columnSpan(3)
                    ->columns(4)
                    ->schema([
                        TextEntry::make('import_batch_id')
                            ->label('Batch ID')
                            ->copyable(),
                        TextEntry::make('source')
                            ->badge()
                            ->color(fn (string $state): string => match ($state) {
                                'lucia' => 'primary',
                                'manual' => 'gray',
                                'external' => 'warning',
                                'csv' => 'info',
                                default => 'gray',
                            }),
                        TextEntry::make('import_status')
                            ->label('Status')
                            ->badge()
                            ->color(fn (string $state): string => match ($state) {
                                'pending' => 'gray',
                                'validated' => 'info',
                                'approved' => 'warning',
                                'synced' => 'success',
                                'rejected' => 'danger',
                                default => 'gray',
                            }),
                        IconEntry::make('retailer_exists')
                            ->label('Exists in SQL Server')
                            ->boolean()
                            ->trueIcon('heroicon-o-check-circle')
                            ->falseIcon('heroicon-o-plus-circle')
                            ->trueColor('warning')
                            ->falseColor('success'),
                    ]),
                
                // Changes Summary (only show if retailer exists)
                Section::make('Changes Detected')
                    ->icon('heroicon-o-arrow-path')
                    ->columnSpan(3)
                    ->visible(fn ($record) => $record->retailer_exists && $record->changes_count > 0)
                    ->schema([
                        TextEntry::make('changes_count')
                            ->label('Total Changes')
                            ->badge()
                            ->color('warning'),
                        TextEntry::make('retailer_code')
                            ->label('Changed Fields')
                            ->state(fn ($record) => 'changes_summary')
                            ->formatStateUsing(function ($state, $record) {
                                if (empty($record->changes_detected)) {
                                    return 'No changes detected';
                                }
                                
                                $changedFields = $record->changes_detected;
                                $originalValues = $record->original_values ?? [];
                                
                                $html = '<div class="space-y-2">';
                                foreach ($changedFields as $field) {
                                    $oldValue = $originalValues[$field] ?? null;
                                    $newValue = $record->$field ?? null;
                                    
                                    $oldDisplay = $oldValue !== null && $oldValue !== '' 
                                        ? htmlspecialchars((string) $oldValue) 
                                        : '<i class="text-gray-400">empty</i>';
                                    $newDisplay = $newValue !== null && $newValue !== '' 
                                        ? htmlspecialchars((string) $newValue) 
                                        : '<i class="text-gray-400">empty</i>';
                                    
                                    $html .= sprintf(
                                        '<div class="rounded-lg border border-warning-200 bg-warning-50 dark:border-warning-700 dark:bg-warning-900/20 p-3">
                                            <div class="font-medium text-warning-700 dark:text-warning-300 mb-1">%s</div>
                                            <div class="grid grid-cols-2 gap-4 text-sm">
                                                <div>
                                                    <span class="text-gray-500 dark:text-gray-400">Old:</span>
                                                    <span class="ml-1 line-through text-red-600 dark:text-red-400">%s</span>
                                                </div>
                                                <div>
                                                    <span class="text-gray-500 dark:text-gray-400">New:</span>
                                                    <span class="ml-1 font-medium text-green-600 dark:text-green-400">%s</span>
                                                </div>
                                            </div>
                                        </div>',
                                        str_replace('_', ' ', ucwords($field)),
                                        $oldDisplay,
                                        $newDisplay
                                    );
                                }
                                $html .= '</div>';
                                
                                return new HtmlString($html);
                            })
                            ->columnSpanFull(),
                    ]),

                // Retailer Identity
                Section::make('Retailer Identity')
                    ->icon('heroicon-o-identification')
                    ->columnSpan(1)
                    ->collapsible()
                    ->schema([
                        TextEntry::make('retailer_code')
                            ->label('Retailer Code')
                            ->weight(FontWeight::Bold)
                            ->copyable(),
                        TextEntry::make('business_name')
                            ->label('Business Name')
                            ->placeholder('-'),
                        TextEntry::make('sales_attribute')
                            ->placeholder('-'),
                        IconEntry::make('special_retail')
                            ->boolean(),
                        TextEntry::make('status')
                            ->placeholder('-'),
                        TextEntry::make('Branch')
                            ->placeholder('-'),
                    ]),
                
                // Contact Information
                Section::make('Contact Information')
                    ->icon('heroicon-o-phone')
                    ->columnSpan(1)
                    ->collapsible()
                    ->schema([
                        TextEntry::make('telephone')
                            ->placeholder('-'),
                        TextEntry::make('mobile')
                            ->placeholder('-'),
                        TextEntry::make('email')
                            ->placeholder('-'),
                        TextEntry::make('fax')
                            ->placeholder('-'),
                        TextEntry::make('contact_person')
                            ->placeholder('-'),
                    ]),
                
                // Location
                Section::make('Location')
                    ->icon('heroicon-o-map-pin')
                    ->columnSpan(1)
                    ->collapsible()
                    ->schema([
                        TextEntry::make('latitude')
                            ->formatStateUsing(fn ($state) => $state ? number_format((float) $state, 8, '.', '') : '-')
                            ->copyable()
                            ->placeholder('-'),
                        TextEntry::make('longitude')
                            ->formatStateUsing(fn ($state) => $state ? number_format((float) $state, 8, '.', '') : '-')
                            ->copyable()
                            ->placeholder('-'),
                        TextEntry::make('credit_limit')
                            ->money('IDR')
                            ->placeholder('-'),
                    ]),
                
                // Primary Address
                Section::make('Primary Address')
                    ->icon('heroicon-o-home')
                    ->columnSpan(2)
                    ->collapsible()
                    ->collapsed()
                    ->columns(2)
                    ->schema([
                        TextEntry::make('address_line1')
                            ->label('Address Line 1')
                            ->placeholder('-'),
                        TextEntry::make('address_line2')
                            ->label('Address Line 2')
                            ->placeholder('-'),
                        TextEntry::make('address_line3')
                            ->label('Address Line 3')
                            ->placeholder('-'),
                        TextEntry::make('village')
                            ->placeholder('-'),
                        TextEntry::make('sub_district')
                            ->placeholder('-'),
                        TextEntry::make('district')
                            ->placeholder('-'),
                        TextEntry::make('city')
                            ->placeholder('-'),
                        TextEntry::make('state')
                            ->placeholder('-'),
                        TextEntry::make('postcode')
                            ->placeholder('-'),
                        TextEntry::make('country')
                            ->placeholder('-'),
                    ]),
                
                // Secondary Address
                Section::make('Secondary Address')
                    ->icon('heroicon-o-building-office')
                    ->columnSpan(1)
                    ->collapsible()
                    ->collapsed()
                    ->schema([
                        TextEntry::make('retailer_address_address_line1_2')
                            ->label('Address Line 1')
                            ->placeholder('-'),
                        TextEntry::make('retailer_address_address_line2_2')
                            ->label('Address Line 2')
                            ->placeholder('-'),
                        TextEntry::make('retailer_address_city_2')
                            ->label('City')
                            ->placeholder('-'),
                        TextEntry::make('retailer_address_state_2')
                            ->label('State')
                            ->placeholder('-'),
                        TextEntry::make('retailer_address_postcode_2')
                            ->label('Postcode')
                            ->placeholder('-'),
                        TextEntry::make('retailer_address_contact_person_2')
                            ->label('Contact Person')
                            ->placeholder('-'),
                    ]),
                
                // Tax Information
                Section::make('Tax Information')
                    ->icon('heroicon-o-document-text')
                    ->columnSpan(3)
                    ->collapsible()
                    ->collapsed()
                    ->columns(3)
                    ->schema([
                        TextEntry::make('company_tax_identifier')
                            ->label('Company NPWP')
                            ->placeholder('-'),
                        TextEntry::make('retailer_tax_identifier')
                            ->label('Retailer NPWP')
                            ->placeholder('-'),
                        TextEntry::make('tax_registration_date')
                            ->date()
                            ->placeholder('-'),
                        TextEntry::make('tax_name')
                            ->placeholder('-'),
                        TextEntry::make('customer_tax_name')
                            ->placeholder('-'),
                        TextEntry::make('customer_tax_address_line1')
                            ->label('Tax Address 1')
                            ->placeholder('-'),
                        TextEntry::make('customer_tax_address_line2')
                            ->label('Tax Address 2')
                            ->placeholder('-'),
                        TextEntry::make('customer_tax_city')
                            ->label('Tax City')
                            ->placeholder('-'),
                        TextEntry::make('customer_tax_state')
                            ->label('Tax State')
                            ->placeholder('-'),
                        TextEntry::make('customer_tax_postcode')
                            ->label('Tax Postcode')
                            ->placeholder('-'),
                        TextEntry::make('customer_tax_country')
                            ->label('Tax Country')
                            ->placeholder('-'),
                        TextEntry::make('customer_tax_contact_person')
                            ->label('Tax Contact')
                            ->placeholder('-'),
                    ]),
                
                // Approval Information
                Section::make('Approval & Sync')
                    ->icon('heroicon-o-shield-check')
                    ->columnSpan(3)
                    ->columns(4)
                    ->schema([
                        TextEntry::make('approver.name')
                            ->label('Approved By')
                            ->placeholder('-'),
                        TextEntry::make('approved_at')
                            ->label('Approved At')
                            ->dateTime()
                            ->placeholder('-'),
                        TextEntry::make('syncer.name')
                            ->label('Synced By')
                            ->placeholder('-'),
                        TextEntry::make('synced_at')
                            ->label('Synced At')
                            ->dateTime()
                            ->placeholder('-'),
                        TextEntry::make('rejection_reason')
                            ->label('Rejection Reason')
                            ->placeholder('-')
                            ->columnSpanFull()
                            ->visible(fn ($record) => $record->import_status === 'rejected'),
                        TextEntry::make('validation_errors')
                            ->label('Validation Errors')
                            ->formatStateUsing(function ($state) {
                                if (empty($state)) {
                                    return null;
                                }
                                $errors = is_array($state) ? $state : json_decode($state, true);
                                if (empty($errors)) {
                                    return null;
                                }
                                return new HtmlString('<ul class="list-disc list-inside text-red-600 dark:text-red-400">' . 
                                    implode('', array_map(fn($e) => "<li>$e</li>", $errors)) . 
                                    '</ul>');
                            })
                            ->placeholder('-')
                            ->columnSpanFull()
                            ->visible(fn ($record) => !empty($record->validation_errors)),
                    ]),
                
                // Timestamps
                Section::make('Timestamps')
                    ->icon('heroicon-o-clock')
                    ->columnSpan(3)
                    ->columns(2)
                    ->collapsed()
                    ->collapsible()
                    ->schema([
                        TextEntry::make('created_at')
                            ->dateTime()
                            ->placeholder('-'),
                        TextEntry::make('updated_at')
                            ->dateTime()
                            ->placeholder('-'),
                    ]),
            ]);
    }
}
