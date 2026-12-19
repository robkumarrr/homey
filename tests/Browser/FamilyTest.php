<?php

use App\Models\User;

test('a member can rename the family and move it to another timezone', function () {
    $this->travelTo('2026-12-01 02:00:00');
    $user = User::factory()->create();
    $this->actingAs($user);

    visit(route('family.edit'))
        ->assertSee("It's Mon, Nov 30 there.")
        ->fill('name', 'The Kumars')
        ->select('timezone', 'Europe/London')
        ->click('@update-family-button')
        ->assertSee('Family updated.')
        ->assertSee("It's Tue, Dec 1 there.")
        ->assertNoJavaScriptErrors();

    expect($user->currentFamily())
        ->name->toBe('The Kumars')
        ->timezone->toBe('Europe/London');
});
