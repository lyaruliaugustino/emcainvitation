<?php

use App\Models\Event;
use App\Models\Guest;
use App\Models\User;
use App\Support\EventModules;
use Illuminate\Support\Facades\Route;

test('guest gala is not offered on the invitation or the guests page', function () {
    $host = User::factory()->create();
    $event = Event::factory()->for($host)->create([
        'enabled_modules' => EventModules::normalize(['guestbook' => true, 'gift_registry' => true, 'seating' => true]),
    ]);
    $guest = Guest::factory()->for($event)->create();

    expect(EventModules::labels())->not->toHaveKey('guest_gala')
        ->and(Route::has('invitations.gala.store'))->toBeFalse()
        ->and(Route::has('events.guest-gala.index'))->toBeFalse()
        ->and(Route::has('events.guest-gala.destroy'))->toBeFalse();

    expect(EventModules::labels())->not->toHaveKey('guestbook')
        ->and(EventModules::labels())->not->toHaveKey('gift_registry')
        ->and(EventModules::labels())->not->toHaveKey('seating');

    $this->get(route('invitations.show', $guest->token))
        ->assertOk()
        ->assertDontSee('data-jp-gala', false)
        ->assertDontSee('data-jp-guestbook', false)
        ->assertDontSee('data-jp-gift-registry', false)
        ->assertDontSee(__('Guest Gala'));

    $this->actingAs($host)
        ->get(route('events.guests.index', $event))
        ->assertOk()
        ->assertDontSee(__('Guest Gala'))
        ->assertDontSee(__('Guest groups'))
        ->assertDontSee(__('Seating'))
        ->assertDontSee(__('Guestbook'))
        ->assertDontSee(__('Gift registry'));
});
