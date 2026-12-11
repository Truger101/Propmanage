<?php

use App\Filament\Resources\Expenses\Pages\CreateExpense;
use App\Filament\Resources\Leases\Pages\CreateLease;
use App\Filament\Resources\RentalUnits\Pages\CreateRentalUnit;
use App\Filament\Resources\RentPayments\Pages\CreateRentPayment;
use App\Models\Expense;
use App\Models\Lease;
use App\Models\Property;
use App\Models\RentalUnit;
use App\Models\Tenant;
use App\Models\User;
use Livewire\Livewire;

it('renders the create forms for the rental workflows', function () {
    $this->actingAs(User::factory()->create());

    foreach ([CreateRentalUnit::class, CreateLease::class, CreateRentPayment::class, CreateExpense::class] as $createPage) {
        Livewire::test($createPage)->assertSuccessful();
    }
});

it('creates an expense for the authenticated user property', function () {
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

    $this->actingAs($user);

    Livewire::test(CreateExpense::class)
        ->fillForm([
            'property_id' => $property->id,
            'rental_unit_id' => $rentalUnit->id,
            'category' => 'repairs',
            'title' => 'Boiler repair',
            'amount' => 2500,
            'spent_at' => '2026-12-11',
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    $this->assertDatabaseHas(Expense::class, [
        'property_id' => $property->id,
        'rental_unit_id' => $rentalUnit->id,
        'title' => 'Boiler repair',
    ]);

    expect(Expense::query()->where('title', 'Boiler repair')->firstOrFail()->spent_at->toDateString())
        ->toBe('2026-12-11');
});

it('creates a rent payment for an active lease', function () {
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
        'start_date' => now()->toDateString(),
        'monthly_rent' => 15000,
    ]);

    $this->actingAs($user);

    Livewire::test(CreateRentPayment::class)
        ->fillForm([
            'lease_id' => $lease->id,
            'amount_paid' => 1000,
            'paid_at' => now()->toDateString(),
            'billing_period' => now()->format('Y-m'),
            'payment_method' => 'mobile_money',
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    $this->assertDatabaseHas('rent_payments', [
        'lease_id' => $lease->id,
        'amount_paid' => 1000,
        'billing_period' => now()->format('Y-m'),
    ]);
});
