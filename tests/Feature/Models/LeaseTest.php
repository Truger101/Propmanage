<?php

use App\Models\Lease;
use App\Models\Property;
use App\Models\RentalUnit;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Support\Facades\DB;

it('syncs the rental unit status when a lease is activated or ended', function () {
    $user = User::factory()->create();
    $property = Property::create([
        'user_id' => $user->id,
        'name' => 'Central Apartments',
    ]);
    $rentalUnit = RentalUnit::create([
        'property_id' => $property->id,
        'unit_number' => 'A1',
        'monthly_rent' => 15000,
    ]);
    $tenant = Tenant::create([
        'user_id' => $user->id,
        'full_name' => 'Jane Tenant',
    ]);

    $lease = Lease::create([
        'rental_unit_id' => $rentalUnit->id,
        'tenant_id' => $tenant->id,
        'start_date' => '2026-12-01',
        'monthly_rent' => 15000,
    ]);

    $this->assertDatabaseHas('rental_units', [
        'id' => $rentalUnit->id,
        'status' => 'occupied',
    ]);

    $lease->update(['status' => 'ended']);

    $this->assertDatabaseHas('rental_units', [
        'id' => $rentalUnit->id,
        'status' => 'vacant',
    ]);
});

it('calculates the selected billing period balance and rent status', function (
    array $payments,
    float $expectedPaid,
    float $expectedBalance,
    string $expectedStatus,
) {
    $user = User::factory()->create();
    $property = Property::create([
        'user_id' => $user->id,
        'name' => 'Central Apartments',
    ]);
    $rentalUnit = RentalUnit::create([
        'property_id' => $property->id,
        'unit_number' => 'A1',
        'monthly_rent' => 1000,
    ]);
    $tenant = Tenant::create([
        'user_id' => $user->id,
        'full_name' => 'Jane Tenant',
    ]);
    $lease = Lease::create([
        'rental_unit_id' => $rentalUnit->id,
        'tenant_id' => $tenant->id,
        'start_date' => '2026-12-01',
        'monthly_rent' => 1000,
    ]);

    DB::table('rent_payments')->insert([
        ...array_map(fn (float $amount): array => [
            'lease_id' => $lease->id,
            'amount_paid' => $amount,
            'paid_at' => '2026-12-05',
            'billing_period' => '2026-12',
            'payment_method' => 'mobile_money',
            'created_at' => now(),
            'updated_at' => now(),
        ], $payments),
        [
            'lease_id' => $lease->id,
            'amount_paid' => 900,
            'paid_at' => '2026-11-05',
            'billing_period' => '2026-11',
            'payment_method' => 'mobile_money',
            'created_at' => now(),
            'updated_at' => now(),
        ],
    ]);

    expect($lease->paidForPeriod('2026-12'))->toBe($expectedPaid);
    expect($lease->balanceForPeriod('2026-12'))->toBe($expectedBalance);
    expect($lease->periodStatus('2026-12'))->toBe($expectedStatus);
})->with([
    'unpaid' => [[], 0.0, 1000.0, 'unpaid'],
    'partially paid' => [[400.0], 400.0, 600.0, 'partial'],
    'fully paid' => [[1000.0], 1000.0, 0.0, 'paid'],
    'overpaid' => [[1200.0], 1200.0, 0.0, 'paid'],
]);

it('counts current rent as arrears only after the due day', function () {
    $this->travelTo('2026-12-04');

    $user = User::factory()->create([
        'rent_due_day' => 5,
    ]);
    $property = Property::create([
        'user_id' => $user->id,
        'name' => 'Central Apartments',
    ]);
    $rentalUnit = RentalUnit::create([
        'property_id' => $property->id,
        'unit_number' => 'A1',
        'monthly_rent' => 1000,
    ]);
    $tenant = Tenant::create([
        'user_id' => $user->id,
        'full_name' => 'Jane Tenant',
    ]);
    $lease = Lease::create([
        'rental_unit_id' => $rentalUnit->id,
        'tenant_id' => $tenant->id,
        'start_date' => '2026-10-01',
        'monthly_rent' => 1000,
        'opening_balance' => 100,
    ]);

    DB::table('rent_payments')->insert([
        [
            'lease_id' => $lease->id,
            'amount_paid' => 1000,
            'paid_at' => '2026-10-05',
            'billing_period' => '2026-10',
            'payment_method' => 'mobile_money',
            'created_at' => now(),
            'updated_at' => now(),
        ],
        [
            'lease_id' => $lease->id,
            'amount_paid' => 500,
            'paid_at' => '2026-11-05',
            'billing_period' => '2026-11',
            'payment_method' => 'mobile_money',
            'created_at' => now(),
            'updated_at' => now(),
        ],
    ]);

    expect($lease->totalArrearsAsOf())->toBe(600.0);

    $this->travelTo('2026-12-10');

    expect($lease->totalArrearsAsOf())->toBe(1600.0);
});
