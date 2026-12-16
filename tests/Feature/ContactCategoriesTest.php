<?php

use App\CommitteeRole;
use App\Models\Committee;
use App\Models\Event;
use App\Models\Guest;
use App\Models\PledgeTier;
use App\Models\User;

test('the contact book groups guests and main committee leaders on each event', function () {
    $host = User::factory()->create();
    $event = Event::factory()->for($host)->create([
        'title' => 'Kitchen party',
        'host_name' => 'Asha Mushi',
        'partner_name' => 'Juma Mushi',
    ]);
    Guest::factory()->for($event)->create(['name' => 'Neema Joseph', 'phone' => '0712000111']);
    $chair = Guest::factory()->for($event)->create(['name' => 'Main Chair']);
    $member = Guest::factory()->for($event)->create(['name' => 'Plain Member']);
    $subGuest = Guest::factory()->for($event)->create(['name' => 'Sub Officer']);

    $main = Committee::factory()->for($event)->create(['name' => 'Kamati kuu']);
    $main->guests()->attach($chair->id, ['role' => CommitteeRole::Chair->value]);
    $main->guests()->attach($member->id, ['role' => CommitteeRole::Member->value]);
    $main->forceFill(['leader_guest_id' => $chair->id])->save();

    $sub = Committee::factory()->for($event)->create([
        'name' => 'Kamati ndogo',
        'parent_id' => $main->id,
    ]);
    $sub->guests()->attach($subGuest->id, ['role' => CommitteeRole::Chair->value]);

    $this->actingAs($host)
        ->get(route('contacts.index'))
        ->assertOk()
        ->assertSeeInOrder([
            'Kitchen party',
            __('Guests'),
            'Neema Joseph',
            '0712000111',
            __('Main committee leaders'),
            'Main Chair',
            CommitteeRole::Chair->label(),
        ])
        ->assertSee('Plain Member')
        ->assertSee('Sub Officer')
        ->assertDontSee(CommitteeRole::Member->label())
        ->assertDontSee(__('People the celebration is for'), false)
        ->assertSee('id="contact-add-modal"', false)
        ->assertSee('id="contact-import-modal"', false)
        ->assertSee('id="contact-event-'.$event->getRouteKey().'"', false)
        ->assertSee('data-bs-toggle="modal"', false);
});

test('a new event offers guests from the host earlier events', function () {
    $host = User::factory()->create();
    $host->contacts()->create([
        'name' => 'Book Only',
        'phone' => '0733000111',
    ]);
    $earlier = Event::factory()->for($host)->create([
        'title' => 'Send off',
        'host_name' => 'Asha Mushi',
        'partner_name' => 'Juma Mushi',
    ]);
    $guest = Guest::factory()->for($earlier)->create([
        'name' => 'Earlier Guest',
        'phone' => '0712000111',
    ]);
    $other = Event::factory()->for($host)->create([
        'title' => 'Office lunch',
        'host_name' => 'Office Team',
        'partner_name' => null,
    ]);
    Guest::factory()->for($other)->create(['name' => 'Office Guest']);
    $current = Event::factory()->for($host)->create([
        'title' => 'Kitchen party',
        'host_name' => 'Asha Mushi',
    ]);

    $this->actingAs($host)
        ->get(route('events.guests.index', $current))
        ->assertOk()
        ->assertSee(__('From an earlier event'))
        ->assertSee('Send off')
        ->assertSee('Office lunch')
        ->assertDontSee('Earlier Guest')
        ->assertDontSee('Office Guest')
        ->assertDontSee('Book Only')
        ->assertDontSee(__('From the contact book'));

    $this->actingAs($host)
        ->get(route('events.guests.index', [
            'event' => $current,
            'modal' => 'add',
            'from_event' => $earlier->public_id,
        ]))
        ->assertOk()
        ->assertSee('Earlier Guest')
        ->assertSee('0712000111')
        ->assertSee(__('Change event'))
        ->assertDontSee('id="copy-source-event"', false)
        ->assertDontSee('Office Guest');

    $this->actingAs($host)
        ->post(route('events.guests.copy', $current), [
            'source_event' => $earlier->public_id,
            'guest_ids' => [$guest->public_id],
        ])
        ->assertRedirect(route('events.guests.index', $current));

    expect($current->guests()->sole())
        ->name->toBe('Earlier Guest')
        ->phone->toBe('0712000111');
});

test('a host can copy guests from any of her events but not from another host', function () {
    $host = User::factory()->create();
    $otherHost = User::factory()->create();
    $earlier = Event::factory()->for($host)->create([
        'host_name' => 'Asha Mushi',
    ]);
    $guest = Guest::factory()->for($earlier)->create(['name' => 'Earlier Guest']);
    $unrelated = Event::factory()->for($host)->create([
        'host_name' => 'Office Team',
        'partner_name' => null,
    ]);
    $stranger = Guest::factory()->for($unrelated)->create(['name' => 'Office Guest']);
    $current = Event::factory()->for($host)->create([
        'host_name' => 'Asha Mushi',
    ]);
    $foreign = Event::factory()->for($otherHost)->create([
        'host_name' => 'Asha Mushi',
    ]);
    $foreignGuest = Guest::factory()->for($foreign)->create(['name' => 'Foreign Guest']);

    $this->actingAs($host)
        ->post(route('events.guests.copy', $current), [
            'source_event' => $earlier->public_id,
            'guest_ids' => [$stranger->public_id],
        ])
        ->assertSessionHasErrors('guest_ids');

    $this->actingAs($host)
        ->post(route('events.guests.copy', $current), [
            'source_event' => $foreign->public_id,
            'guest_ids' => [$foreignGuest->public_id],
        ])
        ->assertSessionHasErrors('source_event');

    $this->actingAs($otherHost)
        ->post(route('events.guests.copy', $current), [
            'source_event' => $earlier->public_id,
            'guest_ids' => [$guest->public_id],
        ])
        ->assertNotFound();

    expect($current->guests()->count())->toBe(0);

    $this->actingAs($host)
        ->post(route('events.guests.copy', $current), [
            'source_event' => $unrelated->public_id,
            'guest_ids' => [$stranger->public_id],
        ])
        ->assertRedirect(route('events.guests.index', $current));

    expect($current->guests()->sole()->name)->toBe('Office Guest');
});

test('a long earlier guest list shows the first matches until the host searches', function () {
    $host = User::factory()->create();
    $earlier = Event::factory()->for($host)->create(['title' => 'Big list']);

    foreach (range(1, 16) as $number) {
        Guest::factory()->for($earlier)->create([
            'name' => sprintf('Crowd %02d', $number),
            'phone' => '071300'.str_pad((string) $number, 4, '0', STR_PAD_LEFT),
        ]);
    }

    $current = Event::factory()->for($host)->create();

    $this->actingAs($host)
        ->get(route('events.guests.index', [
            'event' => $current,
            'modal' => 'add',
            'from_event' => $earlier->public_id,
        ]))
        ->assertOk()
        ->assertSee('Crowd 01')
        ->assertDontSee('Crowd 16')
        ->assertSee(__('Showing the first :count guests. Search by name or phone to see others.', [
            'count' => 15,
        ]));

    $this->actingAs($host)
        ->get(route('events.guests.index', [
            'event' => $current,
            'modal' => 'add',
            'from_event' => $earlier->public_id,
            'from_q' => 'Crowd 16',
        ]))
        ->assertOk()
        ->assertSee('Crowd 16')
        ->assertDontSee('Crowd 01');
});

test('editing a guest saves the new details in the contact book', function () {
    $host = User::factory()->create();
    $event = Event::factory()->for($host)->create();
    $guest = Guest::factory()->for($event)->create([
        'name' => 'Neema Joseph',
        'phone' => '0712000111',
    ]);

    $this->actingAs($host)
        ->put(route('events.guests.update', [$event, $guest]), [
            'name' => 'Neema Joseph',
            'phone' => '0712000222',
            'party_size' => 1,
        ])
        ->assertRedirect(route('events.guests.index', $event));

    expect($host->contacts()->where('phone', '0712000222')->value('name'))->toBe('Neema Joseph');
});

test('copying guests does not ask for a contribution level', function () {
    $host = User::factory()->create();
    $earlier = Event::factory()->for($host)->create(['host_name' => 'Asha Mushi']);
    $guest = Guest::factory()->for($earlier)->create(['name' => 'Earlier Guest']);
    $current = Event::factory()->for($host)->create(['host_name' => 'Asha Mushi']);
    PledgeTier::factory()->for($current)->create();

    $this->actingAs($host)
        ->post(route('events.guests.copy', $current), [
            'source_event' => $earlier->public_id,
            'guest_ids' => [$guest->public_id],
        ])
        ->assertRedirect();

    expect($current->guests()->where('name', 'Earlier Guest')->count())->toBe(1);
});
