<?php

use App\Models\Family;
use App\Models\House;
use App\Support\Tenancy\Tenant;

test('running as a family restores the previous family afterwards, even when the callback throws', function () {
    $tenant = app(Tenant::class);
    [$outer, $inner] = Family::factory()->count(2)->create();
    $tenant->set($outer);

    expect(fn () => $tenant->for($inner, fn () => throw new RuntimeException))
        ->toThrow(RuntimeException::class);

    expect($tenant->family()->is($outer))->toBeTrue();
});

test('the current house skips archived houses', function () {
    $family = Family::factory()->create();
    House::factory()->for($family)->archived()->create();
    $activeHouse = House::factory()->for($family)->create();

    $currentHouse = app(Tenant::class)->for($family, fn () => app(Tenant::class)->house());

    expect($currentHouse->is($activeHouse))->toBeTrue();
});

test('work outside a request, like a scheduled job, gets today where the family lives', function () {
    $this->travelTo('2026-12-01 02:00:00');
    $toronto = Family::create(['name' => 'Our family']);
    $auckland = Family::factory()->create(['timezone' => 'Pacific/Auckland']);
    $tenant = app(Tenant::class);

    expect($tenant->for($toronto, fn () => $tenant->today()->toDateString()))->toBe('2026-11-30')
        ->and($tenant->for($auckland, fn () => $tenant->today()->toDateString()))->toBe('2026-12-01');
});
