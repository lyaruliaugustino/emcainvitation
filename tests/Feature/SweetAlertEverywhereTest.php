<?php

use App\CommitteeRole;
use App\Models\Event;
use App\Models\Guest;
use App\Models\User;

test('no page or script uses the browser confirm or alert boxes', function () {
    $files = collect([
        ...glob(resource_path('views/**/*.blade.php')),
        ...glob(resource_path('views/*/*/*.blade.php')),
        ...glob(resource_path('views/*/*/*/*.blade.php')),
        ...glob(resource_path('views/*/*.blade.php')),
        ...glob(resource_path('js/*.js')),
        ...glob(public_path('admin/assets/js/emca-*.js')),
    ])->unique();

    $offenders = $files
        ->filter(fn (string $path) => preg_match('/(?<![\w.])(window\.)?(confirm|alert)\(/', file_get_contents($path)) === 1)
        ->map(fn (string $path) => str_replace(base_path().DIRECTORY_SEPARATOR, '', $path))
        ->values()
        ->all();

    expect($offenders)->toBe([]);
});

test('host pages load the themed alerts and ask before deleting', function () {
    $host = User::factory()->create();
    $event = Event::factory()->for($host)->create(['title' => 'My wedding']);
    $guest = Guest::factory()->for($event)->create();

    $this->actingAs($host)
        ->get(route('events.index'))
        ->assertOk()
        ->assertSee('window.emcaSwalText', false)
        ->assertSee('data-emca-confirm-title="'.e(__('Delete this event?')).'"', false)
        ->assertSee('data-emca-confirm-ok="'.e(__('Yes, delete')).'"', false)
        ->assertDontSee('onsubmit="return confirm', false)
        ->assertDontSee('logoutConfirmationModal', false);

    $this->actingAs($host)
        ->get(route('events.guests.index', $event))
        ->assertOk()
        ->assertSee('data-emca-confirm="'.e(__('Remove :name?', ['name' => $guest->name])).'"', false);

    $this->actingAs($host)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertSee('emca-swal-runtime.js', false)
        ->assertSee('data-emca-confirm="'.e(__('Are you sure you want to sign out of your account?')).'"', false);
});

test('sign out from the choose-password window asks first', function () {
    $host = User::factory()->create();
    $host->forceFill(['must_change_password' => true])->save();

    $html = $this->actingAs($host)
        ->get(route('profile.edit'))
        ->assertOk()
        ->assertSee('id="choose-password-sign-out"', false)
        ->getContent();

    expect($html)->toMatch('/<form[^>]*id="choose-password-sign-out"[^>]*data-emca-confirm="'.preg_quote(e(__('Are you sure you want to sign out of your account?')), '/').'"/');
});

test('revoking a door link asks first', function () {
    $host = User::factory()->create();
    $event = Event::factory()->for($host)->published()->create([
        'enabled_modules' => [
            'check_in' => true,
            'committees' => true,
        ],
    ]);
    $staff = Guest::factory()->for($event)->create(['phone' => '0712555666']);
    $main = $event->committees()->create([
        'name' => 'Kamati kuu',
        'leader_guest_id' => $staff->id,
    ]);
    $main->guests()->sync([$staff->id => ['role' => CommitteeRole::Chair->value]]);
    $committee = $event->committees()->create([
        'name' => 'Door',
        'parent_id' => $main->id,
        'leader_guest_id' => $staff->id,
        'is_door' => true,
    ]);
    $committee->guests()->sync([$staff->id => ['role' => CommitteeRole::Chair->value]]);

    $this->actingAs($host)
        ->post(route('events.committees.door', [$event, $committee]), ['guest_id' => $staff->id])
        ->assertRedirect();

    $this->actingAs($host)
        ->get(route('events.committees.index', $event))
        ->assertOk()
        ->assertSee('data-emca-confirm="'.e(__('Revoke this door link?')).'"', false)
        ->assertSee('data-emca-confirm="'.e(__('Renew this door link? The old link will stop working.')).'"', false);
});

test('public pages also load the themed alerts', function () {
    $event = Event::factory()->create();
    $guest = Guest::factory()->for($event)->create();

    $this->get(route('invitations.show', $guest->token))
        ->assertOk()
        ->assertSee('window.emcaSwalText', false);
});
