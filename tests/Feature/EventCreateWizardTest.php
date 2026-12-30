<?php

use App\Models\User;

test('the create event modal is a multi-step wizard', function () {
    $host = User::factory()->create();

    $this->actingAs($host)
        ->get(route('events.index', ['new' => 1]))
        ->assertOk()
        ->assertSee('data-multistep', false)
        ->assertSee('data-step-panel="1"', false)
        ->assertSee('data-step-panel="4"', false)
        ->assertDontSee('data-step-panel="5"', false)
        ->assertDontSee('data-draft-guests', false)
        ->assertDontSee('data-event-draft', false)
        ->assertSee('name="intent"', false)
        ->assertSee('value="submit"', false)
        ->assertSee('enabled_modules', false)
        ->assertDontSee('name="status"', false)
        ->assertSee(__('1. Event info'), false)
        ->assertSee(__('2. Template'), false)
        ->assertSee(__('3. RSVP'), false)
        ->assertSee(__('4. Submit'), false)
        ->assertDontSee(__('3. Guests'), false)
        ->assertDontSee(__('5. Preview'), false);
});

test('the create event modal asks for the dress code once', function () {
    $host = User::factory()->create();

    $content = $this->actingAs($host)
        ->get(route('events.index', ['new' => 1]))
        ->assertOk()
        ->getContent();

    expect(substr_count($content, 'name="dress_code"'))->toBe(1);
});

test('the publish checklist names the fields it follows while the host types', function () {
    $host = User::factory()->create();

    $response = $this->actingAs($host)->get(route('events.index', ['new' => 1]))->assertOk();

    foreach (['title', 'type', 'event_date', 'venue'] as $field) {
        $response->assertSee('data-checklist-field="'.$field.'" data-checklist-required="1"', false);
    }

    $response->assertSee('data-checklist-field="invitation_template_id" data-checklist-required="0"', false);
});
