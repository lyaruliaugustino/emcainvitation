<?php

use App\Models\User;
use App\UserRole;
use Illuminate\Support\Facades\Hash;

test('a guest is sent to sign in before opening profile details', function () {
    $this->get(route('profile.edit'))
        ->assertRedirect(route('login'));

    $this->put(route('profile.update'), [
        'first_name' => 'Asha',
        'last_name' => 'Juma',
        'phone' => '+255712000111',
        'email' => 'asha@example.com',
    ])->assertRedirect(route('login'));
});

test('an incomplete host can open the dashboard and is reminded to finish the profile', function () {
    $host = User::factory()->create(['profile_completed_at' => null]);

    $this->actingAs($host)
        ->get(route('profile.edit'))
        ->assertOk()
        ->assertSee($host->name, false)
        ->assertSee($host->email, false)
        ->assertDontSee(__('Finish your profile. You can update your location whenever you are ready.'), false)
        ->assertDontSee(__('Choose your location'), false)
        ->assertDontSee(__('Country'), false)
        ->assertDontSee(__('House, building or landmark (optional)'), false)
        ->assertDontSee('name="country"', false)
        ->assertSee('profile-edit-page-content', false)
        ->assertSee('profile-edit-page', false)
        ->assertSee(__('Host'), false)
        ->assertSee(__('Wallet balance'), false)
        ->assertSee(__('Wallet statement'), false)
        ->assertSee(__('Events'), false)
        ->assertSee(__('Top-up requests'), false)
        ->assertDontSee(__('Recent activity'), false)
        ->assertDontSee(__('Adjust wallet'), false)
        ->assertDontSee(__('Edit host'), false)
        ->assertSee(__('Edit profile'), false)
        ->assertSee('id="editProfileModal"', false)
        ->assertSee(__('Current password'), false)
        ->assertSee(__('Another phone number'), false)
        ->assertSee(__('Another email'), false)
        ->assertDontSee(__('Open subscription'), false)
        ->assertDontSee(__('Open wallet'), false);

    $this->actingAs($host)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertDontSee(__('Finish your profile. You can update your location whenever you are ready.'), false)
        ->assertDontSee(__('Update profile'), false);
});

test('a lead opens the dashboard before adding a location', function () {
    $lead = User::factory()->create([
        'role' => UserRole::Lead,
        'profile_completed_at' => null,
        'password' => 'Secret@12',
        'phone' => '+255712000333',
    ]);

    $this->actingAs($lead)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertDontSee(__('Finish your profile. You can update your location whenever you are ready.'), false);

    $this->actingAs($lead)
        ->get(route('profile.edit'))
        ->assertOk()
        ->assertDontSee(__('Finish your profile. You can update your location whenever you are ready.'), false)
        ->assertDontSee(__('Edit profile'), false)
        ->assertDontSee(__('Another phone number'), false);

    $this->actingAs($lead)
        ->get(route('become-host.create'))
        ->assertOk()
        ->assertSee(__('Register as a host'), false);

    $this->post(route('logout'));

    $this->post(route('login'), [
        'phone' => '0712000333',
        'password' => 'Secret@12',
    ])->assertRedirect(route('dashboard'));
});

test('a host saves a listed location before accessing the dashboard', function () {
    $host = User::factory()->create(['profile_completed_at' => null]);

    $this->actingAs($host)
        ->put(route('profile.update'), [
            'country' => 'Tanzania',
            'region' => 'Arusha',
            'district' => 'Meru District',
            'ward' => 'Akheri',
            'street' => 'Nkoaranga Road',
            'address_line' => 'Near the market',
            'role' => 'super_admin',
        ])
        ->assertRedirect(route('dashboard'));

    $host->refresh();

    expect($host->country)->toBe('Tanzania')
        ->and($host->region)->toBe('Arusha')
        ->and($host->district)->toBe('Meru District')
        ->and($host->ward)->toBe('Akheri')
        ->and($host->street)->toBe('Nkoaranga Road')
        ->and($host->address_line)->toBe('Near the market')
        ->and($host->role->value)->toBe('host')
        ->and($host->hasCompletedProfile())->toBeTrue();

    $this->actingAs($host)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertDontSee(__('Finish your profile. You can update your location whenever you are ready.'), false);
});

test('a host cannot submit a district that belongs to a different region', function () {
    $host = User::factory()->create(['profile_completed_at' => null]);

    $this->actingAs($host)
        ->from(route('profile.edit'))
        ->put(route('profile.update'), [
            'country' => 'Tanzania',
            'region' => 'Arusha',
            'district' => 'Ilala Municipal',
            'ward' => 'Buguruni',
            'street' => 'Nkoaranga Road',
        ])
        ->assertRedirect(route('profile.edit'))
        ->assertSessionHasErrors(['district', 'ward']);

    expect($host->fresh()->profile_completed_at)->toBeNull();
});

test('a host can enter a location manually when it is missing from the list', function () {
    $host = User::factory()->create(['profile_completed_at' => null]);

    $this->actingAs($host)
        ->put(route('profile.update'), [
            'country' => 'Tanzania',
            'region' => '__manual__',
            'region_manual' => 'New Region',
            'district' => '__manual__',
            'district_manual' => 'New District',
            'ward' => '__manual__',
            'ward_manual' => 'New Ward',
            'street' => 'New Street',
        ])
        ->assertRedirect(route('dashboard'));

    expect($host->fresh()->only(['region', 'district', 'ward', 'street']))->toBe([
        'region' => 'New Region',
        'district' => 'New District',
        'ward' => 'New Ward',
        'street' => 'New Street',
    ]);
});

test('a super admin cannot change a host profile through the self-service form', function () {
    $admin = User::factory()->superAdmin()->create(['wallet_balance' => 0]);

    $this->actingAs($admin)
        ->get(route('profile.edit'))
        ->assertOk()
        ->assertSee($admin->name, false)
        ->assertSee(__('Super Admin'), false)
        ->assertSee(__('This account manages the platform.'), false)
        ->assertSee(__('Sign-in number'), false)
        ->assertDontSee(__('This host has not created an event yet.'), false)
        ->assertDontSee(__('Wallet balance'), false)
        ->assertDontSee(__('Adjust wallet'), false)
        ->assertDontSee(__('Edit account'), false)
        ->assertSee(__('Edit profile'), false)
        ->assertSee('id="editProfileModal"', false)
        ->assertSee(__('Another phone number'), false)
        ->assertDontSee(__('Open wallet'), false)
        ->assertDontSee(__('Open subscription'), false)
        ->assertDontSee(__('Choose your location'), false);

    $this->actingAs($admin)
        ->put(route('profile.update'), [
            'country' => 'Tanzania',
            'region' => 'Arusha',
            'district' => 'Meru District',
            'ward' => 'Akheri',
            'street' => 'Nkoaranga Road',
        ])
        ->assertForbidden();

    $this->actingAs($admin)
        ->from(route('profile.edit'))
        ->put(route('profile.update'), [
            'first_name' => 'Changed',
            'last_name' => 'Admin',
            'phone' => '0700000099',
            'email' => 'changed-admin@example.com',
            'role' => 'host',
            'wallet_balance' => 999999,
        ])
        ->assertRedirect(route('profile.edit'))
        ->assertSessionHas('status', __('Your profile details have been saved.'));

    $admin->refresh();

    expect($admin->name)->toBe('Changed Admin')
        ->and($admin->phone)->toBe('+255700000099')
        ->and($admin->email)->toBe('changed-admin@example.com')
        ->and($admin->role)->toBe(UserRole::SuperAdmin)
        ->and($admin->wallet_balance)->toBe(0);
});

test('a host can edit her name, phone, and email', function () {
    $host = User::factory()->create([
        'first_name' => 'Asha',
        'last_name' => 'Juma',
        'name' => 'Asha Juma',
        'phone' => '+255712000111',
        'email' => 'asha@example.com',
        'country' => 'Tanzania',
        'region' => 'Arusha',
        'wallet_balance' => 5000,
        'phone_verified_at' => now(),
    ]);
    $other = User::factory()->create([
        'phone' => '+255713000222',
        'email' => 'taken@example.com',
    ]);

    $this->actingAs($host)
        ->from(route('profile.edit'))
        ->put(route('profile.update'), [
            'first_name' => 'Neema',
            'last_name' => 'Ally',
            'phone' => '0712000111',
            'email' => 'Neema@Example.com',
            'role' => 'super_admin',
            'wallet_balance' => 999999,
        ])
        ->assertRedirect(route('profile.edit'))
        ->assertSessionHas('status', __('Your profile details have been saved.'));

    $host->refresh();

    expect($host->name)->toBe('Neema Ally')
        ->and($host->first_name)->toBe('Neema')
        ->and($host->last_name)->toBe('Ally')
        ->and($host->phone)->toBe('+255712000111')
        ->and($host->email)->toBe('neema@example.com')
        ->and($host->role)->toBe(UserRole::Host)
        ->and($host->wallet_balance)->toBe(5000)
        ->and($host->country)->toBe('Tanzania')
        ->and($host->hasVerifiedPhone())->toBeTrue()
        ->and(Hash::check('password', $host->password))->toBeTrue();

    $this->actingAs($host)
        ->put(route('profile.update'), [
            'first_name' => 'Neema',
            'last_name' => 'Ally',
            'phone' => '0754000333',
            'email' => 'neema@example.com',
        ])
        ->assertRedirect(route('profile.edit'));

    expect($host->fresh()->phone)->toBe('+255754000333')
        ->and($host->fresh()->hasVerifiedPhone())->toBeFalse();

    $this->actingAs($host)
        ->from(route('profile.edit'))
        ->put(route('profile.update'), [
            'first_name' => 'Neema',
            'last_name' => 'Ally',
            'phone' => $other->phone,
            'email' => $other->email,
        ])
        ->assertRedirect(route('profile.edit'))
        ->assertSessionHasErrors([
            'phone' => __('Another account already uses this phone number.'),
            'email' => __('Another account already uses this email.'),
        ], errorBag: 'account');

    expect($host->fresh()->phone)->toBe('+255754000333')
        ->and($host->fresh()->email)->toBe('neema@example.com');

    $this->actingAs($host)
        ->from(route('profile.edit'))
        ->put(route('profile.update'), [])
        ->assertRedirect(route('profile.edit'))
        ->assertSessionHasErrors(['first_name', 'last_name', 'phone', 'email'], errorBag: 'account');
});

test('a host can change her password from her profile', function () {
    $host = User::factory()->create([
        'first_name' => 'Asha',
        'last_name' => 'Juma',
        'phone' => '+255712000444',
        'email' => 'asha-password@example.com',
        'password' => Hash::make('Secret@12'),
    ]);

    $this->actingAs($host)
        ->from(route('profile.edit'))
        ->put(route('profile.update'), [
            'first_name' => 'Asha',
            'last_name' => 'Juma',
            'phone' => '+255712000444',
            'email' => 'asha-password@example.com',
            'current_password' => 'Wrong@12',
            'password' => 'Host@1234',
            'password_confirmation' => 'Host@1234',
        ])
        ->assertRedirect(route('profile.edit'))
        ->assertSessionHasErrors([
            'current_password' => __('validation.current_password'),
        ], errorBag: 'account');

    expect(Hash::check('Secret@12', $host->fresh()->password))->toBeTrue();

    $this->actingAs($host)
        ->put(route('profile.update'), [
            'first_name' => 'Asha',
            'last_name' => 'Juma',
            'phone' => '+255712000444',
            'email' => 'asha-password@example.com',
            'current_password' => 'Secret@12',
            'password' => 'Host@1234',
            'password_confirmation' => 'Host@1234',
        ])
        ->assertRedirect(route('profile.edit'))
        ->assertSessionHas('status', __('Your profile details have been saved.'));

    expect(Hash::check('Host@1234', $host->fresh()->password))->toBeTrue()
        ->and(Hash::check('Secret@12', $host->fresh()->password))->toBeFalse();
});

test('a host can add and remove her own extra phone and email', function () {
    $host = User::factory()->create([
        'first_name' => 'Asha',
        'last_name' => 'Juma',
        'phone' => '+255712000555',
        'email' => 'asha-extra@example.com',
    ]);
    $other = User::factory()->create();
    $otherPhone = $other->contactDetails()->create([
        'kind' => 'phone',
        'value' => '+255713000666',
    ]);

    $this->actingAs($host)
        ->from(route('profile.edit'))
        ->put(route('profile.update'), [
            'first_name' => 'Asha',
            'last_name' => 'Juma',
            'phone' => '+255712000555',
            'email' => 'asha-extra@example.com',
            'extra_phones' => ['0712000555'],
            'extra_emails' => ['asha-extra@example.com'],
        ])
        ->assertRedirect(route('profile.edit'))
        ->assertSessionHasErrors([
            'extra_phones' => __('This number is already your sign-in phone.'),
            'extra_emails' => __('This email is already on your profile.'),
        ], errorBag: 'account');

    expect($host->contactDetails()->count())->toBe(0);

    $this->actingAs($host)
        ->put(route('profile.update'), [
            'first_name' => 'Asha',
            'last_name' => 'Juma',
            'phone' => '+255712000555',
            'email' => 'asha-extra@example.com',
            'extra_phones' => ['0754111222'],
            'extra_emails' => ['Asha.Extra2@Example.com'],
            'remove_contact_details' => [$otherPhone->id],
        ])
        ->assertRedirect(route('profile.edit'))
        ->assertSessionHas('status', __('Your profile details have been saved.'));

    $phone = $host->contactDetails()->where('kind', 'phone')->first();
    $email = $host->contactDetails()->where('kind', 'email')->first();

    expect($phone)->not->toBeNull()
        ->and($phone->value)->toBe('+255754111222')
        ->and($email)->not->toBeNull()
        ->and($email->value)->toBe('asha.extra2@example.com')
        ->and($otherPhone->fresh())->not->toBeNull()
        ->and($host->fresh()->phone)->toBe('+255712000555');

    $this->actingAs($host)
        ->get(route('profile.edit'))
        ->assertOk()
        ->assertSee('0754111222', false)
        ->assertSee('asha.extra2@example.com', false)
        ->assertSee(__('Other phone numbers'), false);

    $this->actingAs($host)
        ->put(route('profile.update'), [
            'first_name' => 'Asha',
            'last_name' => 'Juma',
            'phone' => '+255712000555',
            'email' => 'asha-extra@example.com',
            'remove_contact_details' => [$phone->id, $email->id],
        ])
        ->assertRedirect(route('profile.edit'));

    expect($host->contactDetails()->count())->toBe(0);
});
