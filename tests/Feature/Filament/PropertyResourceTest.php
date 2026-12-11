<?php

use App\Filament\Resources\Properties\Pages\CreateProperty;
use App\Filament\Resources\Properties\Pages\ListProperties;
use App\Models\Property;
use App\Models\User;
use Livewire\Livewire;

it('lists properties across the shared workspace', function () {
    $owner = User::factory()->create();
    $otherUser = User::factory()->create();

    $ownedProperty = Property::create([
        'user_id' => $owner->id,
        'name' => 'My Property',
    ]);
    $otherProperty = Property::create([
        'user_id' => $otherUser->id,
        'name' => 'Other Property',
    ]);

    $this->actingAs($owner);

    Livewire::test(ListProperties::class)
        ->assertCanSeeTableRecords([$ownedProperty, $otherProperty]);
});

it('assigns a new property to the authenticated user', function () {
    $owner = User::factory()->create();
    $otherUser = User::factory()->create();

    $this->actingAs($owner);

    Livewire::test(CreateProperty::class)
        ->fillForm([
            'user_id' => $otherUser->id,
            'name' => 'Owned Property',
            'location' => 'Nairobi',
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    $this->assertDatabaseHas(Property::class, [
        'name' => 'Owned Property',
        'user_id' => $owner->id,
    ]);
});
