<?php

namespace App\Filament\Resources\ActivityLogs\Schemas;

use Filament\Schemas\Schema;
use Filament\Infolists\Components\TextEntry;
use Filament\Infolists\Components\KeyValueEntry;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Section;
use App\Models\User;

class ActivityLogInfolist
{
    protected static function propsToArray($props): array
    {
        if (is_string($props)) {
            return json_decode($props, true) ?? [];
        }

        if ($props instanceof \Illuminate\Support\Collection) {
            return $props->toArray();
        }

        if (is_array($props)) {
            return $props;
        }

        return [];
    }
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
              Group::make([
                Section::make('Activity Details')
                    ->columns(2)
                    ->schema([
                        TextEntry::make('log_name')
                            ->label('Type')
                            ->badge()
                            ->color('gray')
                            ->placeholder('-'),

                        TextEntry::make('event')
                            ->label('Event')
                            ->badge()
                            ->formatStateUsing(function ($state, $record) {
                                // fallback ke description lama kalau event null
                                $event = $state;

                                if (! $event && $record->description) {
                                    $parts = explode('.', $record->description);
                                    $event = last($parts);
                                }

                                return ucfirst($event ?? '-');
                            })
                            ->colors([
                                'success' => fn ($state) => in_array($state, [
                                    'created', 'login',
                                    'approve_supervisor', 'approve_manager',
                                ]),
                                'warning' => fn ($state) => in_array($state, ['updated']),
                                'danger'  => fn ($state) => in_array($state, [
                                    'deleted', 'rejected',
                                    'reject_supervisor', 'reject_manager',
                                    'login_failed',
                                ]),
                            ])
                            ->placeholder('-'),

                        TextEntry::make('description')
                            ->label('Subject'),

                        TextEntry::make('causer_display')
                            ->label('User')
                            ->state(function ($record): string {
                                if (! $record->causer_id) {
                                    return 'System';
                                }

                                $user = User::find($record->causer_id);

                                return $user?->name
                                    ?? $user?->email
                                    ?? "User #{$record->causer_id}";
                            })
                            ->placeholder('System'),
                    ]),

                // 🔹 Perubahan Baru (attributes)
                Section::make('New Values')
                    ->heading('Perubahan Baru')
                    ->schema([
                        KeyValueEntry::make('properties_attributes')
                            ->label('')
                            ->state(function ($record): array {
                                $props = self::propsToArray($record->properties ?? []);

                                $new = data_get($props, 'attributes', []);

                                return is_array($new) ? $new : [];
                            })
                            ->columnSpanFull(),
                    ])
                    ->hidden(function ($record) {
                        $props = self::propsToArray($record->properties ?? []);
                        return empty(data_get($props, 'attributes'));
                    }),

                // 🔹 Perubahan Lama (old)
                Section::make('Old Values')
                    ->heading('Sebelum Perubahan')
                    ->schema([
                        KeyValueEntry::make('properties_old')
                            ->label('')
                            ->state(function ($record): array {
                                $props = self::propsToArray($record->properties ?? []);

                                $old = data_get($props, 'old', []);

                                return is_array($old) ? $old : [];
                            })
                            ->columnSpanFull(),
                    ])
                    ->hidden(function ($record) {
                        $props = self::propsToArray($record->properties ?? []);
                        return empty(data_get($props, 'old'));
                    }),

                // 🔹 Detail Action (khusus overtime & custom log)
                Section::make('Action Details')
                    ->columns(2)
                    ->schema([
                        TextEntry::make('actor_role')
                            ->label('Actor Role')
                            ->state(function ($record) {
                                $props = self::propsToArray($record->properties ?? []);
                                return data_get($props, 'actor_role', '—');
                            }),

                        TextEntry::make('from_status')
                            ->label('From Status')
                            ->state(function ($record) {
                                $props = self::propsToArray($record->properties ?? []);
                                return data_get($props, 'from_status', '—');
                            }),

                        TextEntry::make('to_status')
                            ->label('To Status')
                            ->state(function ($record) {
                                $props = self::propsToArray($record->properties ?? []);
                                return data_get($props, 'to_status', '—');
                            }),
                    ])
                    ->hidden(function ($record) {
                        $props = self::propsToArray($record->properties ?? []);

                        return empty(data_get($props, 'actor_role'))
                            && empty(data_get($props, 'from_status'))
                            && empty(data_get($props, 'to_status'));
                    }),

            ])->columnSpan(8),

            // 🔸 Kolom Kanan: Meta
            Group::make([
                Section::make('Meta')
                    ->columns(1)
                    ->schema([
                        TextEntry::make('created_at')
                            ->label('Logged at')
                            ->dateTime('d/m/Y H:i:s')
                            ->placeholder('-'),

                        TextEntry::make('updated_at')
                            ->label('Updated at')
                            ->dateTime('d/m/Y H:i:s')
                            ->placeholder('-'),

                        TextEntry::make('ip')
                            ->label('IP Address')
                            ->state(function ($record): string {
                                $props = self::propsToArray($record->properties ?? []);

                                // cek di root: ip
                                $ip = data_get($props, 'ip');

                                // fallback kalau suatu saat kamu simpan di attributes.ip
                                if (! $ip) {
                                    $ip = data_get($props, 'attributes.ip');
                                }

                                return $ip ?: '-';
                            })
                            ->placeholder('-'),

                        TextEntry::make('user_agent')
                            ->label('User Agent')
                            ->state(function ($record): string {
                                $props = self::propsToArray($record->properties ?? []);

                                // cek di root
                                $ua = data_get($props, 'user_agent');

                                // fallback kalau disimpan di attributes.user_agent
                                if (! $ua) {
                                    $ua = data_get($props, 'attributes.user_agent');
                                }

                                return $ua ?: '-';
                            })
                            ->placeholder('-')
                            ->limit(50)
                            ->tooltip(fn ($state): string => $state),

                    ]),
            ])->columnSpan(4),
        ])->columns(12);
    }
}
