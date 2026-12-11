<?php

namespace App\Filament\Resources\RentPayments\Pages;

use App\Filament\Resources\RentPayments\RentPaymentResource;
use App\Models\RentPayment;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListRentPayments extends ListRecords
{
    protected static string $resource = RentPaymentResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()
                ->authorize('create', RentPayment::class)
                ->visible(fn (): bool => auth()->user()?->canManageProperties() ?? false),
        ];
    }
}
