<?php

use App\Filament\Resources\Leases\Pages\CreateLease;
use App\Filament\Resources\Leases\Pages\ListLeases;
use App\Models\Lease;
use App\Models\Property;
use App\Models\RentalUnit;
use App\Models\Tenant;
use App\Models\User;
use Filament\Actions\Testing\TestAction;
use Livewire\Livewire;

it('ends an active lease and makes its unit vacant', function () {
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

    $this->actingAs($user);

    Livewire::test(ListLeases::class)
        ->callAction(
            TestAction::make('endLease')->table($lease),
            data: ['end_date' => '2026-12-11'],
        )
        ->assertHasNoFormErrors();

    expect($lease->refresh()->status)->toBe('ended');
    expect($lease->end_date->toDateString())->toBe('2026-12-11');
    $this->assertDatabaseHas(RentalUnit::class, [
        'id' => $rentalUnit->id,
        'status' => 'vacant',
    ]);
});

it('fills lease rent and deposit from the selected vacant unit', function () {
    $user = User::factory()->create();
    $property = Property::create([
        'user_id' => $user->id,
        'name' => 'Central Apartments',
    ]);
    $rentalUnit = RentalUnit::create([
        'property_id' => $property->id,
        'unit_number' => 'A1',
        'monthly_rent' => 15000,
        'deposit_amount' => 2500,
    ]);

    $this->actingAs($user);

    Livewire::test(CreateLease::class)
        ->fillForm(['rental_unit_id' => $rentalUnit->id])
        ->assertSchemaStateSet([
            'monthly_rent' => '15000.00',
            'deposit_required' => '2500.00',
        ]);
});

it('downloads the monthly arrears report as a CSV', function () {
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
    Lease::create([
        'rental_unit_id' => $rentalUnit->id,
        'tenant_id' => $tenant->id,
        'start_date' => now()->toDateString(),
        'monthly_rent' => 15000,
    ]);

    $this->actingAs($user);

    Livewire::test(ListLeases::class)
        ->callAction(TestAction::make('exportArrears'))
        ->assertFileDownloaded('rental-report-'.now()->format('Y-m').'.csv');
});
