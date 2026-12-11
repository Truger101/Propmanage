<?php

use App\Enums\UserRole;
use App\Filament\Pages\Auth\EditProfile;
use App\Filament\Widgets\RecentRentPayments;
use App\Filament\Widgets\RentalStatsOverview;
use App\Filament\Widgets\RentVsExpensesChart;
use App\Models\Expense;
use App\Models\Lease;
use App\Models\Property;
use App\Models\RentalUnit;
use App\Models\RentPayment;
use App\Models\Tenant;
use App\Models\User;
use Livewire\Livewire;

it('lets owners update their business settings from the profile page', function () {
    $user = User::factory()->create();

    $this->actingAs($user);

    Livewire::test(EditProfile::class)
        ->assertFormFieldDoesNotExist('email')
        ->assertFormFieldDoesNotExist('password')
        ->fillForm([
            'name' => $user->name,
            'business_name' => 'Central Rentals',
            'currency' => 'usd',
            'rent_due_day' => 12,
        ])
        ->call('save')
        ->assertHasNoFormErrors();

    expect($user->refresh()->business_name)->toBe('Central Rentals')
        ->and($user->currency)->toBe('USD')
        ->and($user->rent_due_day)->toBe(12);
});

it('shows shared-workspace occupancy, rent, and cashflow stats to property administrators', function () {
    $this->travelTo('2026-12-11 10:00:00');

    $owner = User::factory()->create([
        'currency' => 'KES',
    ]);
    $property = Property::create([
        'user_id' => $owner->id,
        'name' => 'Owner Property',
    ]);
    $occupiedUnit = RentalUnit::create([
        'property_id' => $property->id,
        'unit_number' => 'A1',
        'monthly_rent' => 1000,
    ]);
    RentalUnit::create([
        'property_id' => $property->id,
        'unit_number' => 'A2',
        'monthly_rent' => 1200,
    ]);
    $tenant = Tenant::create([
        'user_id' => $owner->id,
        'full_name' => 'Owner Tenant',
    ]);
    $lease = Lease::create([
        'rental_unit_id' => $occupiedUnit->id,
        'tenant_id' => $tenant->id,
        'start_date' => '2026-12-01',
        'monthly_rent' => 1000,
    ]);
    RentPayment::create([
        'lease_id' => $lease->id,
        'amount_paid' => 300,
        'paid_at' => '2026-12-10',
        'billing_period' => '2026-12',
    ]);
    Expense::create([
        'property_id' => $property->id,
        'category' => 'repairs',
        'title' => 'Plumbing',
        'amount' => 100,
        'spent_at' => '2026-12-10',
    ]);

    $otherOwner = User::factory()->create();
    $otherProperty = Property::create([
        'user_id' => $otherOwner->id,
        'name' => 'Other Property',
    ]);
    $otherUnit = RentalUnit::create([
        'property_id' => $otherProperty->id,
        'unit_number' => 'B1',
        'monthly_rent' => 5000,
    ]);
    $otherTenant = Tenant::create([
        'user_id' => $otherOwner->id,
        'full_name' => 'Other Tenant',
    ]);
    $otherLease = Lease::create([
        'rental_unit_id' => $otherUnit->id,
        'tenant_id' => $otherTenant->id,
        'start_date' => '2026-12-01',
        'monthly_rent' => 5000,
    ]);
    RentPayment::create([
        'lease_id' => $otherLease->id,
        'amount_paid' => 5000,
        'paid_at' => '2026-12-10',
        'billing_period' => '2026-12',
    ]);
    Expense::create([
        'property_id' => $otherProperty->id,
        'category' => 'repairs',
        'title' => 'Other plumbing',
        'amount' => 50,
        'spent_at' => '2026-12-10',
    ]);

    $this->actingAs($owner);

    Livewire::test(RentalStatsOverview::class)
        ->assertSee('66.7%')
        ->assertSee('2 of 3 units occupied')
        ->assertSee('KES 5,300.00')
        ->assertSee('Expected: KES 6,000.00')
        ->assertSee('KES 5,150.00')
        ->assertSee('Expenses: KES 150.00');
});

it('renders the rent chart and shows recent payments from the shared workspace', function () {
    $owner = User::factory()->create();
    $otherOwner = User::factory()->create();

    $payments = [];

    foreach ([$owner, $otherOwner] as $user) {
        $property = Property::create([
            'user_id' => $user->id,
            'name' => $user->id === $owner->id ? 'Owner Property' : 'Other Property',
        ]);
        $rentalUnit = RentalUnit::create([
            'property_id' => $property->id,
            'unit_number' => 'A1',
            'monthly_rent' => 1000,
        ]);
        $tenant = Tenant::create([
            'user_id' => $user->id,
            'full_name' => $user->id === $owner->id ? 'Owner Tenant' : 'Other Tenant',
        ]);
        $lease = Lease::create([
            'rental_unit_id' => $rentalUnit->id,
            'tenant_id' => $tenant->id,
            'start_date' => now()->toDateString(),
            'monthly_rent' => 1000,
        ]);
        $payments[] = RentPayment::create([
            'lease_id' => $lease->id,
            'amount_paid' => 1000,
            'paid_at' => now()->toDateString(),
            'billing_period' => now()->format('Y-m'),
        ]);
    }

    $this->actingAs($owner);

    Livewire::test(RentVsExpensesChart::class)
        ->assertSuccessful();

    Livewire::test(RecentRentPayments::class)
        ->assertCanSeeTableRecords($payments);
});

it('hides expense reporting from operations supervisors and stakeholders', function (UserRole $role) {
    $user = User::factory()->create(['role' => $role]);
    $property = Property::create([
        'user_id' => User::factory()->create()->id,
        'name' => 'Central Apartments',
    ]);
    Expense::create([
        'property_id' => $property->id,
        'category' => 'repairs',
        'title' => 'Private expense report',
        'amount' => 100,
        'spent_at' => now()->toDateString(),
    ]);

    $this->actingAs($user);

    Livewire::test(RentalStatsOverview::class)
        ->assertDontSee('Net Cashflow')
        ->assertDontSee('Expenses:');

    Livewire::test(RentVsExpensesChart::class)
        ->assertDontSee('\u0022label\u0022:\u0022Expenses\u0022', escape: false);
})->with([
    'operations supervisor' => [UserRole::OperationsSupervisor],
    'stakeholder' => [UserRole::Stakeholder],
]);
