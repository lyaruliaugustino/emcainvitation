<?php

use App\Models\Event;
use App\Models\User;
use App\Support\EventModules;

test('contribution tables are not offered on the guests page', function () {
    $host = User::factory()->create();
    $event = Event::factory()->for($host)->create([
        'enabled_modules' => EventModules::normalize(['seating' => true, 'pledges' => true]),
    ]);

    $this->actingAs($host)
        ->post(route('events.tables.store', $event), [
            'name' => 'Diamond',
            'seat_limit' => 2,
            'amount' => '500000',
        ])
        ->assertNotFound();

    $this->actingAs($host)
        ->get(route('events.guests.index', $event))
        ->assertOk()
        ->assertDontSee(__('Contribution tables'))
        ->assertDontSee(__('Seating'));

    expect($event->tables()->count())->toBe(0);
});

test('another host cannot add or remove a contribution table', function () {
    $host = User::factory()->create();
    $other = User::factory()->create();
    $event = Event::factory()->for($host)->create([
        'enabled_modules' => EventModules::normalize(['seating' => true]),
    ]);

    $this->actingAs($other)
        ->post(route('events.tables.store', $event), ['name' => 'Gold'])
        ->assertNotFound();

    $table = $event->tables()->create(['name' => 'Gold', 'sort_order' => 1]);

    $this->actingAs($other)
        ->delete(route('events.tables.destroy', [$event, $table]))
        ->assertNotFound();

    expect($event->tables()->count())->toBe(1);
});
