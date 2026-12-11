<?php

namespace App\Filament\Resources\Leases\Pages;

use App\Filament\Resources\Leases\LeaseResource;
use App\Models\Lease;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use RuntimeException;

class ListLeases extends ListRecords
{
    protected static string $resource = LeaseResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()
                ->authorize('create', Lease::class)
                ->visible(fn (): bool => auth()->user()?->canManageProperties() ?? false),
            Action::make('exportArrears')
                ->label('Export Monthly Report (CSV)')
                ->icon('heroicon-o-arrow-down-tray')
                ->authorize('viewAny', Lease::class)
                ->action(function () {
                    $period = now()->format('Y-m');
                    $leases = Lease::query()
                        ->with(['tenant', 'rentalUnit.property'])
                        ->where('status', 'active')
                        ->get();

                    return response()->streamDownload(function () use ($leases, $period): void {
                        $output = fopen('php://output', 'w');

                        if ($output === false) {
                            throw new RuntimeException('Unable to open the CSV output stream.');
                        }

                        $escapeSpreadsheetFormula = static function (string $value): string {
                            return preg_match('/^[\t\r\n ]*[=+\-@]/', $value) === 1
                                ? "'".$value
                                : $value;
                        };

                        try {
                            fputcsv($output, [
                                'Property',
                                'Unit',
                                'Tenant',
                                'Rent',
                                'Paid',
                                'Month Balance',
                                'Total Arrears',
                                'Status',
                            ], escape: '');

                            foreach ($leases as $lease) {
                                fputcsv($output, [
                                    $escapeSpreadsheetFormula($lease->rentalUnit->property->name),
                                    $escapeSpreadsheetFormula($lease->rentalUnit->unit_number),
                                    $escapeSpreadsheetFormula($lease->tenant->full_name),
                                    $lease->monthly_rent,
                                    $lease->paidForPeriod($period),
                                    $lease->balanceForPeriod($period),
                                    $lease->totalArrearsAsOf(),
                                    strtoupper($lease->periodStatus($period)),
                                ], escape: '');
                            }
                        } finally {
                            fclose($output);
                        }
                    }, "rental-report-{$period}.csv");
                }),
        ];
    }
}
