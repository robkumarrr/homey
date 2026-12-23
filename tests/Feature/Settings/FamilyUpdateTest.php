<?php

use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

test('family page shows the family\'s name, timezone and the timezones to pick from', function () {
    $user = User::factory()->create(['name' => 'Rob Kumar']);

    $this->actingAs($user)
        ->get(route('family.edit'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('settings/Family')
            ->where('family.id', $user->currentFamily()->id)
            ->where('family.name', "Rob's family")
            ->where('family.timezone', 'America/Toronto')
            ->where('timezones', fn ($timezones) => collect($timezones)->contains('Pacific/Auckland')));
});

test('family name and timezone can be updated', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->patch(route('family.update'), ['name' => 'The Kumars', 'timezone' => 'America/Vancouver'])
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('family.edit'));

    expect($user->currentFamily())
        ->name->toBe('The Kumars')
        ->timezone->toBe('America/Vancouver');
});

test('family name is required', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->patch(route('family.update'), ['name' => '', 'timezone' => 'America/Toronto'])
        ->assertSessionHasErrors(['name' => 'The name field is required.']);
});

test('family timezone must be a real one', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->patch(route('family.update'), ['name' => 'Ours', 'timezone' => 'Mars/Olympus_Mons'])
        ->assertSessionHasErrors(['timezone' => 'The selected timezone is invalid.']);

    expect($user->currentFamily()->timezone)->toBe('America/Toronto');
});

test('updating a family leaves other families untouched', function () {
    $user = User::factory()->create();
    $otherUser = User::factory()->create(['name' => 'Sam Lee']);

    $this->actingAs($user)->patch(route('family.update'), ['name' => 'Ours', 'timezone' => 'Europe/London']);

    expect($otherUser->currentFamily())
        ->name->toBe("Sam's family")
        ->timezone->toBe('America/Toronto');
});

test('guests are redirected to the login page from family settings', function () {
    $this->get(route('family.edit'))->assertRedirect(route('login'));
    $this->patch(route('family.update'), ['name' => 'Ours', 'timezone' => 'Europe/London'])->assertRedirect(route('login'));
});
