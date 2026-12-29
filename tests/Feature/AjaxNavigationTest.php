<?php

use App\CommitteeRole;
use App\Http\Middleware\KeepFlashAcrossLayouts;
use App\Models\Event;
use App\Models\Guest;
use App\Models\User;

test('every layout tells the browser which pages it can swap in place', function () {
    $host = User::factory()->create();
    $admin = User::factory()->superAdmin()->create();

    $this->get(route('home'))
        ->assertOk()
        ->assertSee('data-emca-layout="marketing"', false)
        ->assertSee('data-emca-swap="all"', false)
        ->assertSee('data-emca-region="page"', false)
        ->assertSee('data-emca-region="demo-form"', false)
        ->assertSee('emca-ajax.js', false)
        ->assertSee('restartMarketingPage', false)
        ->assertSee('restartMarketingChrome', false)
        ->assertSee('data-emca-sync="public-menu"', false);

    $this->get(route('login'))
        ->assertOk()
        ->assertSee('data-emca-layout="auth-login"', false)
        ->assertSee('data-emca-swap="all"', false)
        ->assertSee('data-emca-region="page"', false)
        ->assertSee('emca-ajax.js', false);

    $this->get(route('register'))
        ->assertOk()
        ->assertSee('data-emca-layout="auth-register"', false)
        ->assertSee('data-emca-swap="all"', false)
        ->assertSee('emca-ajax.js', false);

    $this->actingAs($host)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertSee('data-emca-layout="dashboard"', false)
        ->assertSee('data-emca-swap="all"', false)
        ->assertSee('data-emca-region="modals"', false)
        ->assertSee('data-emca-region="event-rail"', false)
        ->assertSee('data-emca-sync="wallet-chip"', false)
        ->assertSee('data-emca-create-modal="pending"', false)
        ->assertSee('admin/assets/js/appSettings.js?v=', false)
        ->assertDontSee('id="createEventModal"', false);

    $this->actingAs($host)
        ->get(route('events.create-modal'))
        ->assertOk()
        ->assertSee('id="createEventModal"', false)
        ->assertSee('data-event-preview-form', false);

    $this->actingAs($admin)
        ->get(route('admin.templates.index'))
        ->assertOk()
        ->assertSee('data-emca-layout="admin"', false)
        ->assertSee('data-emca-sync="menu"', false)
        ->assertSee('data-emca-money', false);
});

test('sign out can swap the next page and language switches keep a normal page load', function () {
    $host = User::factory()->create();

    $html = $this->actingAs($host)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertSee('action="'.route('logout').'"', false)
        ->assertSee('data-emca-sign-out-form', false)
        ->assertSee('action="'.route('locale.update', 'en').'"', false)
        ->assertSee('data-emca-native', false)
        ->getContent();

    expect($html)->toMatch('/<form[^>]*data-emca-sign-out-form[^>]*>/')
        ->and($html)->not->toMatch('/<form[^>]*data-emca-native[^>]*data-emca-sign-out-form[^>]*>/')
        ->and($html)->not->toMatch('/<form[^>]*data-emca-sign-out-form[^>]*data-emca-native[^>]*>/');
});

dataset('demo request', [[[
    'name' => 'Neema Ally',
    'email' => 'neema@example.com',
    'phone' => '0712345678',
]]]);

test('a flash message survives when a background submit lands on another layout', function (array $demo) {
    $this->withHeader(KeepFlashAcrossLayouts::Header, 'auth-login')
        ->followingRedirects()
        ->post(route('demos.store'), $demo)
        ->assertOk()
        ->assertSee('data-emca-layout="marketing"', false);

    expect(session('status'))->toBe(__('Demo request received. We will contact you on the phone number you gave us.'));
})->with('demo request');

test('a flash message is used up when the background swap shows the next layout', function (array $demo) {
    $this->withHeaders([
        KeepFlashAcrossLayouts::Header => 'auth-login',
        'X-Emca-Swap' => '1',
    ])
        ->followingRedirects()
        ->post(route('demos.store'), $demo)
        ->assertOk()
        ->assertSee(__('Demo request received. We will contact you on the phone number you gave us.'));

    expect(session('status'))->toBeNull();
})->with('demo request');

test('a flash message is used up when the background submit stays on the same layout', function (array $demo) {
    $this->withHeader(KeepFlashAcrossLayouts::Header, 'marketing')
        ->followingRedirects()
        ->post(route('demos.store'), $demo)
        ->assertOk()
        ->assertSee(__('Demo request received. We will contact you on the phone number you gave us.'));

    expect(session('status'))->toBeNull();
})->with('demo request');

test('the door layout can swap the check-in page in place', function () {
    fakeSmsGateway();

    $host = User::factory()->create();
    $event = Event::factory()->for($host)->create();
    $staff = Guest::factory()->for($event)->create(['phone' => '0711111111']);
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

    $this->get(route('doors.show', $staff->refresh()->door_token))
        ->assertOk()
        ->assertSee('data-emca-layout="door"', false)
        ->assertSee('data-emca-swap="all"', false)
        ->assertSee('data-emca-region="page"', false)
        ->assertSee('emca-ajax.js', false);
});

test('a layout swap keeps the SweetAlert styles that the script injected', function () {
    $script = file_get_contents(public_path('admin/assets/js/emca-ajax.js'));

    expect($script)->toContain('data-emca-page-style')
        ->and($script)->toContain('style[data-emca-page-style]')
        ->and($script)->not->toContain("document.head.querySelectorAll('style').forEach((style) => style.remove())");
});

test('a sidebar visit marks only the current menu link after the address changes', function () {
    $ajax = file_get_contents(public_path('admin/assets/js/emca-ajax.js'));
    $menu = file_get_contents(public_path('admin/assets/js/main.js'));

    expect($ajax)->toContain("renderedUrl = stripHash(finalUrl);\n        syncPieces(doc, pathChanged);")
        ->and($menu)->toContain("removeClass('active')")
        ->and($menu)->toContain('this.href.split(\'#\')[0] === here');
});

test('a mobile sidebar visit hides the overlay after the next page is shown', function () {
    $admin = file_get_contents(public_path('admin/assets/js/emca-admin.js'));

    expect($admin)->toContain('closeMobileSidebar')
        ->and($admin)->toContain("document.getElementById('appMenubar')?.classList.remove('open')")
        ->and($admin)->toContain("document.addEventListener('emca:page-load', initPage)")
        ->and($admin)->toContain('window.innerWidth >= 1200')
        ->and($admin)->toContain("href.startsWith('javascript:')");
});

test('a public page swap keeps the landing menu and a demo hash', function () {
    $ajax = file_get_contents(public_path('admin/assets/js/emca-ajax.js'));
    $marketing = file_get_contents(resource_path('views/layouts/marketing.blade.php'));

    $this->get(route('features'))
        ->assertOk()
        ->assertSee('data-emca-sync="public-menu"', false)
        ->assertSee(route('home').'#demo', false);

    expect($ajax)->toContain('scrollToHash(finalUrl)')
        ->and($ajax)->toContain('hashFrom(requestUrl)')
        ->and($marketing)->toContain('mobileNav.innerHTML = source.innerHTML')
        ->and($marketing)->toContain('stickyNav.innerHTML = source.innerHTML');
});

test('a move between the public site and the host panel keeps one Bootstrap copy', function () {
    $ajax = file_get_contents(public_path('admin/assets/js/emca-ajax.js'));
    $settings = file_get_contents(public_path('admin/assets/js/appSettings.js'));
    $admin = User::factory()->superAdmin()->create();

    $html = $this->actingAs($admin)
        ->get(route('admin.dashboard'))
        ->assertOk()
        ->assertSee(route('home'), false)
        ->assertSee(route('pricing'), false)
        ->assertSee(route('templates.index'), false)
        ->assertSee(route('events.upcoming'), false)
        ->getContent();

    expect($html)->not->toContain('target="_blank" rel="noopener"')
        ->and($ajax)->toContain('libraryAlreadyOnPage')
        ->and($ajax)->toContain('withSingleBootstrap')
        ->and($ajax)->toContain('keepMenuLinksInSameTab')
        ->and($ajax)->toContain("control.closest('.menubar')")
        ->and($ajax)->not->toContain('crossesMarketingChrome')
        ->and($ajax)->toContain("attribute.name === 'data-app-sidebar'")
        ->and($settings)->toContain('emca:page-load')
        ->and($settings)->toContain('hasAttribute("data-app-sidebar")');
});

test('money fields are sent without commas and saved as whole numbers', function () {
    $admin = User::factory()->superAdmin()->create();

    $this->actingAs($admin)
        ->get(route('admin.packages.index'))
        ->assertOk()
        ->assertSee('id="package-price" name="price"', false)
        ->assertSee('inputmode="numeric" autocomplete="off" data-emca-money', false);
});
