<?php

namespace App\Filament\Resources\ActivityLogs\Tables;

use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Tables\Table;
use Filament\Support\Colors\Color;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use App\Models\ActivityLog;
use App\Models\User;

class ActivityLogsTable
{
public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('log_name')
                    ->label('Type')
                    ->badge()
                    ->color(Color::Gray)
                    ->sortable(),

                // Event (created / updated / login / logout / etc)
                TextColumn::make('event')
                    ->label('Event')
                    ->badge()
                    ->formatStateUsing(fn ($state) => ucfirst($state ?? '-'))
                    ->colors([
                        'success' => fn ($state) => in_array($state, ['created', 'login', 'approve_supervisor', 'approve_manager']),
                        'warning' => fn ($state) => in_array($state, ['updated']),
                        'danger'  => fn ($state) => in_array($state, ['deleted', 'rejected', 'login_failed']),
                    ])
                    ->sortable(),

                // Subject model (Order #12, Overtime #3)
                TextColumn::make('subject_id')
                    ->label('Subject')
                    ->formatStateUsing(fn ($state, $record) =>
                        $record->subject_type
                            ? class_basename($record->subject_type).' #'.$state
                            : '—'
                    )
                    ->sortable(),

                // Causer (User)
                TextColumn::make('causer_id')
                    ->label('User')
                    ->formatStateUsing(function ($state) {
                        if (! $state) {
                            return '—';
                        }
                        return User::find($state)?->name
                            ?? User::find($state)?->email
                            ?? "User #{$state}";
                    })
                    ->sortable()
                    ->searchable(),

                // Optional — show some key properties only
                TextColumn::make('properties')
                    ->label('Details')
                    ->formatStateUsing(function ($state) {
                        if (! is_array($state)) {
                            return '—';
                        }

                        // tampilkan sebagian properties: from_status, to_status, actor_role
                        $keys = collect($state)->only(['from_status', 'to_status', 'actor_role', 'note']);

                        if ($keys->isEmpty()) {
                            return '—';
                        }

                        return $keys->map(fn ($v, $k) => "$k: $v")->join(", ");
                    })
                    ->limit(50)
                    ->wrap(),

                // Timestamp
                TextColumn::make('created_at')
                    ->label('Logged at')
                    ->dateTime('d/m/Y H:i:s')
                    ->sortable()
                    ->searchable(),
            ])
            ->defaultSort('created_at', 'desc')
            ->filters([
                SelectFilter::make('log_name')
                    ->label('Type')
                    ->options(fn () => ActivityLog::query()
                        ->distinct()
                        ->pluck('log_name', 'log_name')
                        ->filter()
                        ->toArray()),

                SelectFilter::make('event')
                    ->label('Event')
                    ->options(fn () => ActivityLog::query()
                        ->distinct()
                        ->pluck('event', 'event')
                        ->filter()
                        ->toArray()),

                SelectFilter::make('causer_id')
                    ->label('User')
                    ->options(fn () =>
                        User::query()
                            ->orderBy('name')
                            ->get()
                            ->mapWithKeys(fn ($u) => [
                                $u->id => $u->name ?? $u->email ?? "User #{$u->id}"
                            ])
                            ->toArray()
                    ),
            ])
            ->recordActions([
                ViewAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                ]),
            ]);
    }
}
