<?php

use App\Enums\UserRole;
use App\Filament\Pages\Auth\Login;
use App\Filament\Resources\Leases\Pages\ListLeases;
use App\Filament\Resources\RentPayments\Pages\ListRentPayments;
use App\Filament\Resources\Tenants\Pages\CreateTenant;
use App\Filament\Resources\Tenants\Pages\ListTenants;
use App\Filament\Resources\Users\Pages\CreateUser;
use App\Filament\Resources\Users\Pages\EditUser;
use App\Models\AuditLog;
use App\Models\Expense;
use App\Models\Lease;
use App\Models\Property;
use App\Models\RentalUnit;
use App\Models\RentPayment;
use App\Models\Tenant;
use App\Models\User;
use App\Services\UserAccountService;
use Illuminate\Auth\Events\Login as LoginEvent;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Route;
use Livewire\Livewire;

it('enforces the resource permission matrix', function (UserRole $role, string $modelClass, string $ability, bool $allowed) {
    $user = User::factory()->create(['role' => $role]);

    expect($user->can($ability, $modelClass))->toBe($allowed);
})->with([
    'property administrators can manage users' => [UserRole::PropertyAdministrator, User::class, 'create', true],
    'system owners can view audit logs' => [UserRole::SystemOwner, AuditLog::class, 'viewAny', true],
    'property administrators can view audit logs' => [UserRole::PropertyAdministrator, AuditLog::class, 'viewAny', true],
    'operations supervisors cannot view audit logs' => [UserRole::OperationsSupervisor, AuditLog::class, 'viewAny', false],
    'property administrators can delete tenants' => [UserRole::PropertyAdministrator, Tenant::class, 'delete', true],
    'operations supervisors can add tenants' => [UserRole::OperationsSupervisor, Tenant::class, 'create', true],
    'operations supervisors can edit tenants' => [UserRole::OperationsSupervisor, Tenant::class, 'update', true],
    'operations supervisors can view payment history' => [UserRole::OperationsSupervisor, RentPayment::class, 'viewAny', true],
    'operations supervisors cannot delete tenants' => [UserRole::OperationsSupervisor, Tenant::class, 'delete', false],
    'operations supervisors cannot manage users' => [UserRole::OperationsSupervisor, User::class, 'viewAny', false],
    'operations supervisors cannot modify payments' => [UserRole::OperationsSupervisor, RentPayment::class, 'create', false],
    'stakeholders can view tenants' => [UserRole::Stakeholder, Tenant::class, 'viewAny', true],
    'stakeholders can view lease history' => [UserRole::Stakeholder, Lease::class, 'viewAny', true],
    'stakeholders can view payments' => [UserRole::Stakeholder, RentPayment::class, 'viewAny', true],
    'stakeholders cannot add tenants' => [UserRole::Stakeholder, Tenant::class, 'create', false],
    'stakeholders cannot edit tenants' => [UserRole::Stakeholder, Tenant::class, 'update', false],
    'stakeholders cannot delete tenants' => [UserRole::Stakeholder, Tenant::class, 'delete', false],
    'stakeholders cannot view expenses' => [UserRole::Stakeholder, Expense::class, 'viewAny', false],
    'stakeholders cannot manage users' => [UserRole::Stakeholder, User::class, 'viewAny', false],
]);

it('shows tenant actions to operations supervisors but hides delete actions', function () {
    $supervisor = User::factory()->create(['role' => UserRole::OperationsSupervisor]);
    $tenant = Tenant::create([
        'user_id' => User::factory()->create()->id,
        'full_name' => 'Jane Tenant',
    ]);

    $this->actingAs($supervisor);

    Livewire::test(ListTenants::class)
        ->assertActionVisible('create')
        ->assertTableActionVisible('edit', $tenant)
        ->assertTableBulkActionHidden('delete')
        ->assertTableBulkActionHidden('forceDelete')
        ->assertTableBulkActionHidden('restore');
});

it('hides all tenant modification actions from stakeholders', function () {
    $stakeholder = User::factory()->create([
        'role' => UserRole::Stakeholder,
        'pin' => '1234',
    ]);
    $tenant = Tenant::create([
        'user_id' => User::factory()->create()->id,
        'full_name' => 'Jane Tenant',
    ]);

    $this->actingAs($stakeholder);

    Livewire::test(ListTenants::class)
        ->assertActionHidden('create')
        ->assertTableActionHidden('edit', $tenant)
        ->assertCanSeeTableRecords([$tenant])
        ->assertTableBulkActionHidden('delete')
        ->assertTableBulkActionHidden('forceDelete')
        ->assertTableBulkActionHidden('restore');
});

it('keeps stakeholders read-only across leases and rent payments', function () {
    $stakeholder = User::factory()->create(['role' => UserRole::Stakeholder]);
    $property = Property::create([
        'user_id' => User::factory()->create()->id,
        'name' => 'Central Apartments',
    ]);
    $unit = RentalUnit::create([
        'property_id' => $property->id,
        'unit_number' => 'A1',
        'monthly_rent' => 1000,
    ]);
    $tenant = Tenant::create([
        'user_id' => $property->user_id,
        'full_name' => 'Jane Tenant',
    ]);
    $lease = Lease::create([
        'rental_unit_id' => $unit->id,
        'tenant_id' => $tenant->id,
        'start_date' => now()->toDateString(),
        'monthly_rent' => 1000,
    ]);
    $payment = RentPayment::create([
        'lease_id' => $lease->id,
        'amount_paid' => 1000,
        'paid_at' => now()->toDateString(),
        'billing_period' => now()->format('Y-m'),
    ]);

    $this->actingAs($stakeholder);

    Livewire::test(ListLeases::class)
        ->assertActionHidden('create')
        ->assertTableActionHidden('edit', $lease)
        ->assertTableActionHidden('endLease', $lease)
        ->assertCanSeeTableRecords([$lease]);

    Livewire::test(ListRentPayments::class)
        ->assertActionHidden('create')
        ->assertTableActionHidden('edit', $payment)
        ->assertTableBulkActionHidden('delete')
        ->assertCanSeeTableRecords([$payment]);
});

it('returns forbidden for unauthorized tenant creation requests', function () {
    $stakeholder = User::factory()->create(['role' => UserRole::Stakeholder]);

    $this->actingAs($stakeholder)
        ->get(route('filament.app.resources.tenants.create'))
        ->assertForbidden();
});

it('denies stakeholders direct access to the tenant creation component', function () {
    $stakeholder = User::factory()->create(['role' => UserRole::Stakeholder]);

    $this->actingAs($stakeholder);

    Livewire::test(CreateTenant::class)->assertForbidden();
});

it('allows property administrators to create role-managed user accounts', function () {
    $administrator = User::factory()->create(['role' => UserRole::PropertyAdministrator]);

    $this->actingAs($administrator);

    Livewire::test(CreateUser::class)
        ->assertSee('Operations Supervisor')
        ->assertDontSee('[object Object]')
        ->assertFormFieldDoesNotExist('email')
        ->assertFormFieldDoesNotExist('password')
        ->fillForm([
            'name' => 'New Stakeholder',
            'phone_number' => '+254728442001',
            'pin' => '0123',
            'role' => UserRole::Stakeholder->value,
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    $this->assertDatabaseHas(User::class, [
        'name' => 'New Stakeholder',
        'phone_number' => '+254728442001',
        'role' => UserRole::Stakeholder->value,
    ]);

    expect(Hash::check('0123', User::query()
        ->where('phone_number', '+254728442001')
        ->value('pin')))->toBeTrue();

    $this->assertDatabaseHas(AuditLog::class, [
        'action' => 'user_created',
        'actor_phone' => $administrator->phone_number,
        'subject_label' => 'New Stakeholder',
    ]);
});

it('keeps the existing PIN when a property administrator leaves the edit field blank', function () {
    $administrator = User::factory()->create(['role' => UserRole::PropertyAdministrator]);
    $stakeholder = User::factory()->create([
        'role' => UserRole::Stakeholder,
        'pin' => '1234',
    ]);
    $pinHash = $stakeholder->pin;

    $this->actingAs($administrator);

    Livewire::test(EditUser::class, ['record' => $stakeholder->getKey()])
        ->assertSchemaStateSet(['pin' => null])
        ->fillForm([
            'name' => $stakeholder->name,
            'phone_number' => $stakeholder->phone_number,
            'role' => UserRole::OperationsSupervisor->value,
        ])
        ->call('save')
        ->assertHasNoFormErrors();

    expect($stakeholder->refresh()->role)->toBe(UserRole::OperationsSupervisor)
        ->and($stakeholder->pin)->toBe($pinHash)
        ->and(Hash::check('1234', $stakeholder->pin))->toBeTrue();
});

it('denies non-administrators access to user management', function (UserRole $role) {
    $user = User::factory()->create(['role' => $role]);

    $this->actingAs($user)
        ->get(route('filament.app.resources.users.index'))
        ->assertForbidden();
})->with([
    'operations supervisor' => [UserRole::OperationsSupervisor],
    'stakeholder' => [UserRole::Stakeholder],
]);

it('shows the signed-in user and role badge in the top bar', function () {
    $stakeholder = User::factory()->create([
        'name' => 'Stakeholder Account',
        'role' => UserRole::Stakeholder,
    ]);

    $this->actingAs($stakeholder)
        ->get('/stakeholder/dashboard')
        ->assertOk()
        ->assertSee('Stakeholder Account')
        ->assertSee('Stakeholder')
        ->assertDontSee('Users');
});

it('shows Trevor with the property administrator badge', function () {
    $administrator = User::factory()->create([
        'name' => 'Trevor',
        'role' => UserRole::PropertyAdministrator,
    ]);

    $this->actingAs($administrator)
        ->get('/admin/dashboard')
        ->assertOk()
        ->assertSee('Trevor')
        ->assertSee('Property Administrator');
});

it('renders the system owner badge with the custom crown icon', function () {
    $owner = User::factory()->create([
        'role' => UserRole::SystemOwner,
    ]);

    $this->actingAs($owner)
        ->get(route('filament.app.resources.users.index'))
        ->assertOk()
        ->assertSee('System Owner');
});

it('shows only phone and PIN fields on login', function () {
    $this->get('/login')
        ->assertOk()
        ->assertSee('Phone Number')
        ->assertSee('PIN');

    Livewire::test(Login::class)
        ->assertFormFieldExists('phone_number')
        ->assertFormFieldExists('pin')
        ->assertFormFieldDoesNotExist('email')
        ->assertFormFieldDoesNotExist('password');
});

it('rejects duplicate phone numbers for user accounts', function () {
    $administrator = User::factory()->create(['role' => UserRole::PropertyAdministrator]);
    User::factory()->create(['phone_number' => '+254728442008']);

    $this->actingAs($administrator);

    Livewire::test(CreateUser::class)
        ->assertFormFieldDoesNotExist('email')
        ->assertFormFieldDoesNotExist('password')
        ->fillForm([
            'name' => 'Duplicate Phone',
            'phone_number' => '+254728442008',
            'pin' => '1234',
            'role' => UserRole::Stakeholder->value,
        ])
        ->call('create')
        ->assertHasFormErrors(['phone_number' => 'unique']);
});

it('shows only name, phone, and national ID fields for tenants', function () {
    $supervisor = User::factory()->create(['role' => UserRole::OperationsSupervisor]);

    $this->actingAs($supervisor)
        ->get(route('filament.app.resources.tenants.create'))
        ->assertOk()
        ->assertSee('Name')
        ->assertSee('Phone Number')
        ->assertSee('National ID Number')
        ->assertDontSee('Email address')
        ->assertDontSee('Emergency Contact');
});

it('does not seed user accounts', function () {
    Artisan::call('db:seed', [
        '--no-interaction' => true,
    ]);

    expect(User::query()->count())->toBe(0);
});

it('allows operations supervisors to create tenants in the shared workspace', function () {
    $supervisor = User::factory()->create(['role' => UserRole::OperationsSupervisor]);

    $this->actingAs($supervisor);

    Livewire::test(CreateTenant::class)
        ->fillForm([
            'full_name' => 'New Tenant',
            'phone' => '0712345678',
            'national_id_or_ref' => '12345678',
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    $this->assertDatabaseHas(Tenant::class, [
        'user_id' => $supervisor->id,
        'full_name' => 'New Tenant',
        'phone' => '0712345678',
        'national_id_or_ref' => '12345678',
    ]);
});

it('authenticates with a phone number and PIN', function () {
    $user = User::factory()->create([
        'phone_number' => '+254728442002',
        'pin' => '0042',
        'role' => UserRole::PropertyAdministrator,
    ]);

    Livewire::test(Login::class)
        ->fillForm([
            'phone_number' => '+254728442002',
            'pin' => '0042',
        ])
        ->call('authenticate')
        ->assertHasNoFormErrors();

    expect(auth()->user()?->is($user))->toBeTrue();
});

it('does not authenticate with an incorrect PIN', function () {
    User::factory()->create([
        'phone_number' => '+254728442009',
        'pin' => '0042',
        'role' => UserRole::PropertyAdministrator,
    ]);

    Livewire::test(Login::class)
        ->fillForm([
            'phone_number' => '+254728442009',
            'pin' => '1234',
        ])
        ->call('authenticate')
        ->assertHasFormErrors(['phone_number']);

    expect(auth()->check())->toBeFalse();
});

it('rejects invalid phone and PIN formats when creating a user', function (string $pin) {
    $administrator = User::factory()->create(['role' => UserRole::PropertyAdministrator]);

    $this->actingAs($administrator);

    Livewire::test(CreateUser::class)
        ->fillForm([
            'name' => 'Invalid Account',
            'phone_number' => '0728442003',
            'pin' => $pin,
            'role' => UserRole::Stakeholder->value,
        ])
        ->call('create')
        ->assertHasFormErrors([
            'phone_number' => 'regex',
            'pin' => 'regex',
        ]);
})->with([
    'non-numeric PIN' => ['12a4'],
    'short PIN' => ['123'],
    'long PIN' => ['12345'],
]);

it('allows the system owner full access but protects their account from self-management', function () {
    $owner = User::factory()->create(['role' => UserRole::SystemOwner]);
    $administrator = User::factory()->create(['role' => UserRole::PropertyAdministrator]);

    expect($owner->can('delete', Tenant::class))->toBeTrue()
        ->and($owner->can('create', User::class))->toBeTrue()
        ->and($owner->can('update', $owner))->toBeFalse()
        ->and($administrator->can('view', $owner))->toBeTrue()
        ->and($administrator->can('update', $owner))->toBeFalse()
        ->and($administrator->can('delete', $owner))->toBeFalse();
});

it('redirects authenticated users from another role dashboard to their own', function () {
    $stakeholder = User::factory()->create(['role' => UserRole::Stakeholder]);

    $this->actingAs($stakeholder)
        ->get('/owner/dashboard')
        ->assertRedirect('/stakeholder/dashboard');
});

it('locks an account for fifteen minutes after three incorrect PIN attempts', function () {
    $user = User::factory()->create([
        'phone_number' => '+254728442009',
        'pin' => '0042',
        'role' => UserRole::PropertyAdministrator,
    ]);

    foreach (range(1, 3) as $attempt) {
        Livewire::test(Login::class)
            ->fillForm([
                'phone_number' => '+254728442009',
                'pin' => '1234',
            ])
            ->call('authenticate')
            ->assertHasFormErrors();

        expect($user->refresh()->failed_pin_attempts)->toBe($attempt);
    }

    expect($user->refresh()->pin_locked_until?->isFuture())->toBeTrue();

    Livewire::test(Login::class)
        ->fillForm([
            'phone_number' => '+254728442009',
            'pin' => '0042',
        ])
        ->call('authenticate')
        ->assertHasFormErrors(['pin']);
});

it('refuses to create a ninth user and displays the account ceiling', function () {
    $owner = User::factory()->create(['role' => UserRole::SystemOwner]);
    User::factory()->count(2)->create(['role' => UserRole::PropertyAdministrator]);
    User::factory()->create(['role' => UserRole::OperationsSupervisor]);
    User::factory()->count(4)->create(['role' => UserRole::Stakeholder]);

    $this->actingAs($owner);

    Livewire::test(CreateUser::class)
        ->fillForm([
            'name' => 'Overflow Account',
            'phone_number' => '+254728442099',
            'pin' => '1234',
            'role' => UserRole::Stakeholder->value,
        ])
        ->call('create')
        ->assertHasFormErrors(['phone_number'])
        ->assertSee('System Locked - Maximum 8 users reached.');

    expect(User::query()->count())->toBe(8);
});

it('hides tenant phone and national ID from stakeholders', function () {
    $stakeholder = User::factory()->create(['role' => UserRole::Stakeholder]);
    $tenant = Tenant::create([
        'user_id' => User::factory()->create()->id,
        'full_name' => 'Private Contact Tenant',
        'phone' => '0712345678',
        'national_id_or_ref' => '12345678',
    ]);

    $this->actingAs($stakeholder);

    Livewire::test(ListTenants::class)
        ->assertCanSeeTableRecords([$tenant])
        ->assertDontSee('0712345678')
        ->assertDontSee('12345678');
});

it('records successful logins for audit', function () {
    $user = User::factory()->create([
        'phone_number' => '+254728442002',
        'pin' => '0042',
        'role' => UserRole::OperationsSupervisor,
    ]);

    Livewire::test(Login::class)
        ->fillForm([
            'phone_number' => '+254728442002',
            'pin' => '0042',
        ])
        ->call('authenticate')
        ->assertHasNoFormErrors();

    expect(auth()->user()?->is($user))->toBeTrue();

    $this->assertDatabaseHas('audit_logs', [
        'action' => 'logged_in',
        'actor_phone' => '+254728442002',
        'subject_label' => User::query()->where('phone_number', '+254728442002')->value('name'),
    ]);
});

it('redirects successful logins to the user role dashboard', function () {
    $user = User::factory()->create(['role' => UserRole::OperationsSupervisor]);

    Route::middleware('web')->get('/test-role-login-redirect', function () use ($user) {
        event(new LoginEvent('web', $user, false));

        return redirect()->intended('/');
    });

    $this->get('/test-role-login-redirect')
        ->assertRedirect(url('/supervisor/dashboard'));
});

it('audits tenant creation, edits, and removal', function () {
    $supervisor = User::factory()->create([
        'role' => UserRole::OperationsSupervisor,
        'phone_number' => '+254728442010',
    ]);

    $this->actingAs($supervisor);

    $tenant = Tenant::create([
        'user_id' => $supervisor->id,
        'full_name' => 'Audited Tenant',
    ]);
    $tenant->update(['full_name' => 'Updated Tenant']);
    $tenant->delete();

    expect(AuditLog::query()
        ->where('actor_phone', '+254728442010')
        ->whereIn('action', ['tenant_created', 'tenant_updated', 'tenant_removed'])
        ->orderBy('id')
        ->pluck('action')
        ->all())->toBe(['tenant_created', 'tenant_updated', 'tenant_removed']);
});

it('revokes existing sessions when an administrator resets a PIN', function () {
    $administrator = User::factory()->create(['role' => UserRole::PropertyAdministrator]);
    $stakeholder = User::factory()->create(['role' => UserRole::Stakeholder]);
    $previousAuthVersion = $stakeholder->auth_version;

    app(UserAccountService::class)->update($administrator, $stakeholder, [
        'name' => $stakeholder->name,
        'phone_number' => $stakeholder->phone_number,
        'pin' => '2468',
        'role' => UserRole::Stakeholder,
    ]);

    expect($stakeholder->refresh()->auth_version)->toBe($previousAuthVersion + 1)
        ->and(Hash::check('2468', $stakeholder->pin))->toBeTrue();

    $this->actingAs($stakeholder)
        ->withSession(['auth_version' => $previousAuthVersion])
        ->get('/stakeholder/dashboard')
        ->assertRedirect('/login');
});
