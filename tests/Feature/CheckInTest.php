<?php

use App\Models\Event;
use App\Models\Guest;
use App\Models\User;

test('the door card can scan an invitation code', function () {
    $host = User::factory()->create();
    $event = Event::factory()->for($host)->create();

    $this->actingAs($host)
        ->get(route('events.door', $event))
        ->assertOk()
        ->assertSee('data-scanner-start', false)
        ->assertSee('data-check-in-code', false)
        ->assertSee('data-door-refresh', false)
        ->assertSee('data-door-checking', false)
        ->assertSee(__('Checking the card…'), false)
        ->assertSee('playsinline muted hidden', false)
        ->assertSee('data-scanner-stage', false)
        ->assertSee('data-scanner-line', false)
        ->assertSee('data-scanner-verdict', false)
        ->assertSee('emca-scanner-line', false)
        ->assertSee(__('Open camera'))
        ->assertSee(__('Refresh'))
        ->assertSee(__('Recent arrivals'))
        ->assertSee(__('Card number or code'));
});

test('the door arrival list keeps guests after the fifth behind next', function () {
    $host = User::factory()->create();
    $event = Event::factory()->for($host)->create();

    foreach (range(1, 6) as $minutesAgo) {
        Guest::factory()->for($event)->create([
            'name' => 'Arrival '.$minutesAgo,
            'checked_in_at' => now()->subMinutes($minutesAgo),
        ]);
    }

    $page = $this->actingAs($host)->get(route('events.door', $event));

    $page->assertOk()
        ->assertSee(__('Next'), false)
        ->assertSee('data-door-arrival-next', false)
        ->assertSee('data-door-arrival-prev', false)
        ->assertSee('Arrival 1')
        ->assertSee('Arrival 6');

    expect($page->getContent())->toMatch('/data-door-arrival\s+hidden[\s\S]*?Arrival 6/');
});

test('scanning an invitation address checks that guest in once', function () {
    $host = User::factory()->create();
    $event = Event::factory()->for($host)->create();
    $guest = Guest::factory()->for($event)->create(['name' => 'Asha Mushi']);

    $this->actingAs($host)
        ->post(route('events.check-ins.store', $event), [
            'code' => route('invitations.show', $guest->token),
        ])
        ->assertRedirect(route('events.door', $event))
        ->assertSessionHas('door_message')
        ->assertSessionHas('check_in', 'verified')
        ->assertSessionMissing('status');

    $checkedInAt = $guest->refresh()->checked_in_at;

    expect($checkedInAt)->not->toBeNull();

    $this->travel(5)->minutes();

    $this->post(route('events.check-ins.store', $event), [
        'code' => $guest->serial,
    ])
        ->assertRedirect(route('events.door', $event))
        ->assertSessionHas('door_message')
        ->assertSessionHas('check_in', 'denied')
        ->assertSessionMissing('error');

    expect($guest->refresh()->checked_in_at->equalTo($checkedInAt))->toBeTrue();
});

test('the typed card number admits only that guest', function () {
    $host = User::factory()->create();
    $event = Event::factory()->for($host)->create();
    $asha = Guest::factory()->for($event)->create([
        'name' => 'Asha Mushi',
        'serial' => 'EM-100111',
    ]);
    $juma = Guest::factory()->for($event)->create([
        'name' => 'Juma Said',
        'serial' => 'EM-100222',
    ]);

    $this->actingAs($host)
        ->post(route('events.check-ins.store', $event), [
            'code' => ' em-100111 ',
        ])
        ->assertRedirect(route('events.door', $event))
        ->assertSessionHas('door_message')
        ->assertSessionMissing('status');

    expect($asha->refresh()->checked_in_at)->not->toBeNull()
        ->and($juma->refresh()->checked_in_at)->toBeNull();
});

test('a scanned invitation code admits only that guest', function () {
    $host = User::factory()->create();
    $event = Event::factory()->for($host)->create();
    $asha = Guest::factory()->for($event)->create(['name' => 'Asha Mushi']);
    $juma = Guest::factory()->for($event)->create(['name' => 'Juma Said']);

    $this->actingAs($host)
        ->post(route('events.check-ins.store', $event), [
            'code' => route('invitations.show', $asha->token),
        ])
        ->assertRedirect(route('events.door', $event))
        ->assertSessionHas('door_message')
        ->assertSessionMissing('status');

    expect($asha->refresh()->checked_in_at)->not->toBeNull()
        ->and($juma->refresh()->checked_in_at)->toBeNull();
});

test('a different card, a partial number, or a name does not admit a guest', function (string $code) {
    $host = User::factory()->create();
    $event = Event::factory()->for($host)->create();
    $asha = Guest::factory()->for($event)->create([
        'name' => 'Asha Mushi',
        'serial' => 'EM-100111',
        'phone' => '0712345678',
    ]);
    $otherEvent = Event::factory()->for($host)->create();
    $visitor = Guest::factory()->for($otherEvent)->create([
        'serial' => 'EM-100333',
    ]);

    $this->actingAs($host)
        ->post(route('events.check-ins.store', $event), [
            'code' => $code,
        ])
        ->assertRedirect(route('events.door', $event))
        ->assertSessionHas('door_message')
        ->assertSessionHas('check_in', 'denied')
        ->assertSessionMissing('error');

    expect($asha->refresh()->checked_in_at)->toBeNull()
        ->and($visitor->refresh()->checked_in_at)->toBeNull();
})->with([
    'another card number' => 'EM-100222',
    'a card from another event' => 'EM-100333',
    'part of the card number' => 'EM-10011',
    'the guest name' => 'Asha Mushi',
    'the guest phone' => '0712345678',
    'the invitation link buried in other text' => 'Card EM-100111 https://example.test/i/not-a-real-token',
]);

test('opening a card link shows the guest without checking them in', function () {
    $host = User::factory()->create();
    $event = Event::factory()->for($host)->create();
    $guest = Guest::factory()->for($event)->create(['name' => 'Asha Mushi']);

    $this->actingAs($host)
        ->get(route('check-ins.scan', $guest->token))
        ->assertOk()
        ->assertSee('Asha Mushi')
        ->assertSee('action="'.route('events.check-ins.store', $event).'"', false)
        ->assertSee('name="code" value="'.$guest->serial.'"', false);

    expect($guest->refresh()->checked_in_at)->toBeNull();
});

test('a card link for a guest who is already in offers no check-in button', function () {
    $host = User::factory()->create();
    $event = Event::factory()->for($host)->create();
    $guest = Guest::factory()->for($event)->create(['checked_in_at' => now()]);

    $this->actingAs($host)
        ->get(route('check-ins.scan', $guest->token))
        ->assertOk()
        ->assertSee(__('Already used'))
        ->assertDontSee('action="'.route('events.check-ins.store', $event).'"', false);
});

test('a card link is not found when check-in is off or the event belongs to another host', function (bool $ownEvent, bool $checkInOn) {
    $host = User::factory()->create();
    $event = Event::factory()->for($ownEvent ? $host : User::factory()->create())->create([
        'enabled_modules' => ['check_in' => $checkInOn],
    ]);
    $guest = Guest::factory()->for($event)->create();

    $this->actingAs($host)
        ->get(route('check-ins.scan', $guest->token))
        ->assertNotFound();
})->with([
    'check-in off' => [true, false],
    'another host' => [false, true],
]);

test('the host door refuses a card that is not issued yet', function () {
    $host = User::factory()->create();
    $event = Event::factory()->for($host)->create();
    $guest = Guest::factory()->for($event)->create(['card_issued_at' => null]);

    $this->actingAs($host)
        ->post(route('events.check-ins.store', $event), ['code' => $guest->serial])
        ->assertRedirect(route('events.door', $event))
        ->assertSessionHas('check_in', 'denied');

    expect($guest->refresh()->checked_in_at)->toBeNull();
});

test('the door shows a verification or denial alert', function () {
    $host = User::factory()->create();
    $event = Event::factory()->for($host)->create();
    $guest = Guest::factory()->for($event)->create([
        'name' => 'Asha Mushi',
        'serial' => 'EM-100111',
    ]);
    $verified = __(':name is checked in. Card :serial cannot be used again.', [
        'name' => 'Asha Mushi',
        'serial' => 'EM-100111',
    ]);

    $this->actingAs($host)
        ->followingRedirects()
        ->post(route('events.check-ins.store', $event), [
            'code' => 'EM-100111',
        ])
        ->assertOk()
        ->assertSee('data-door-result="verified"', false)
        ->assertSee('emca-door-result--verified', false)
        ->assertDontSee('data-emca-dismiss', false)
        ->assertSee($verified, false);

    $this->followingRedirects()
        ->post(route('events.check-ins.store', $event), [
            'code' => 'EM-100111',
        ])
        ->assertOk()
        ->assertSee('data-door-result="denied"', false)
        ->assertSee('emca-door-result--denied', false)
        ->assertDontSee('data-emca-dismiss', false)
        ->assertSee(__(':name already used this card at :time.', [
            'name' => 'Asha Mushi',
            'time' => $guest->refresh()->checked_in_at->timezone(config('app.timezone'))->translatedFormat('g:i A'),
        ]), false);

    $this->followingRedirects()
        ->post(route('events.check-ins.store', $event), [
            'code' => 'NO-SUCH-CARD',
        ])
        ->assertOk()
        ->assertSee('data-door-result="denied"', false)
        ->assertSee(__('No invitation matches that code.'), false);
});
