<?php

namespace App\Filament\Developer\Resources\Workflows;

use App\Filament\Developer\Resources\Workflows\Pages\CreateWorkflow;
use App\Filament\Developer\Resources\Workflows\Pages\EditWorkflow;
use App\Filament\Developer\Resources\Workflows\Pages\ListWorkflows;
use App\Filament\Developer\Resources\Workflows\Pages\ViewWorkflow;
use App\Filament\Developer\Resources\Workflows\Schemas\WorkflowForm;
use App\Filament\Developer\Resources\Workflows\Schemas\WorkflowInfolist;
use App\Filament\Developer\Resources\Workflows\Tables\WorkflowsTable;
use App\Models\Developer\Workflow;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

class WorkflowResource extends Resource
{
    protected static ?string $model = Workflow::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleStack;

    protected static ?string $recordTitleAttribute = 'workflow_name';

    public static function form(Schema $schema): Schema
    {
        return WorkflowForm::configure($schema);
    }

    public static function infolist(Schema $schema): Schema
    {
        return WorkflowInfolist::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return WorkflowsTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [
            //
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListWorkflows::route('/'),
            'create' => CreateWorkflow::route('/create'),
            'view' => ViewWorkflow::route('/{record}'),
            'edit' => EditWorkflow::route('/{record}/edit'),
        ];
    }
}
