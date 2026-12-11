<?php

namespace App\Filament\Widgets;

use App\Models\AuditLog;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;

class LoginHistoryWidget extends TableWidget
{
    protected int|string|array $columnSpan = 'full';

    public static function canView(): bool
    {
        return auth()->user()?->isSystemOwner() ?? false;
    }

    public function table(Table $table): Table
    {
        return $table
            ->query(AuditLog::query()->where('action', 'logged_in')->latest('created_at')->limit(20))
            ->heading('Login History')
            ->columns([
                TextColumn::make('created_at')->label('Time')->dateTime()->sortable(),
                TextColumn::make('subject_label')->label('User'),
                TextColumn::make('actor_phone')->label('Phone'),
                TextColumn::make('ip_address')->label('IP Address'),
            ]);
    }
}
