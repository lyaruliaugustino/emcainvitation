<?php

use App\Models\Event;
use App\Models\Guest;
use App\Models\GuestWish;
use App\Models\User;
use App\Support\EventModules;

test('a guestbook message is not offered on the invitation', function () {
    $event = Event::factory()->create([
        'enabled_modules' => EventModules::normalize(['guestbook' => true]),
    ]);
    $guest = Guest::factory()->for($event)->create(['name' => 'Neema']);

    $this->get(route('invitations.show', $guest->token))
        ->assertOk()
        ->assertDontSee('data-jp-guestbook', false);

    $this->post(route('invitations.guestbook.store', $guest->token), [
        'body' => 'Congratulations and many blessings.',
    ])->assertNotFound();

    expect($event->wishes()->count())->toBe(0);
});

test('guestbook post is blocked when the module is off', function () {
    $event = Event::factory()->create([
        'enabled_modules' => EventModules::normalize(['guestbook' => false]),
    ]);
    $guest = Guest::factory()->for($event)->create();

    $this->get(route('invitations.show', $guest->token))
        ->assertOk()
        ->assertDontSee('data-jp-guestbook', false);

    $this->post(route('invitations.guestbook.store', $guest->token), [
        'body' => 'Hello hosts',
    ])->assertNotFound();
});

test('host can open and delete guestbook messages and other hosts cannot', function () {
    $host = User::factory()->create();
    $other = User::factory()->create();
    $event = Event::factory()->for($host)->create([
        'enabled_modules' => EventModules::normalize(['guestbook' => true]),
    ]);
    $guest = Guest::factory()->for($event)->create(['name' => 'Asha']);
    $wish = GuestWish::factory()->forGuest($guest)->create([
        'body' => 'Wishing you joy',
    ]);

    $this->actingAs($host)
        ->get(route('events.guestbook.index', $event))
        ->assertNotFound();

    $this->actingAs($host)
        ->get(route('events.guests.index', $event))
        ->assertOk()
        ->assertDontSee('id="guest-guestbook-modal"', false)
        ->assertDontSee('Wishing you joy');

    $this->actingAs($other)
        ->get(route('events.guestbook.index', $event))
        ->assertNotFound();

    $this->actingAs($host)
        ->delete(route('events.guestbook.destroy', [$event, $wish]))
        ->assertNotFound();

    expect(GuestWish::query()->whereKey($wish->id)->exists())->toBeTrue();
});

test('guestbook host routes return not found when the module is off', function () {
    $host = User::factory()->create();
    $event = Event::factory()->for($host)->create([
        'enabled_modules' => EventModules::normalize(['guestbook' => false]),
    ]);

    $this->actingAs($host)
        ->get(route('events.guestbook.index', $event))
        ->assertNotFound();
});
