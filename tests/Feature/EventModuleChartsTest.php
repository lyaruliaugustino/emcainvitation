<?php

use App\BudgetKind;
use App\CommitteeRole;
use App\MessagePurpose;
use App\Models\Committee;
use App\Models\Event;
use App\Models\Guest;
use App\Models\OutboundMessage;
use App\Models\User;
use App\PledgeStatus;
use App\Support\EventModuleCharts;
use App\TaskStatus;
use App\VendorStatus;

test('overview shows module charts from records those modules already store', function () {
    $host = User::factory()->create();
    $event = Event::factory()->for($host)->paid()->create();
    $guest = Guest::factory()->for($event)->create(['name' => 'Asha Mushi']);

    $event->pledges()->create([
        'guest_id' => $guest->id,
        'donor_name' => 'Asha Mushi',
        'amount' => 40000,
        'status' => PledgeStatus::Pending,
    ]);
    $event->pledges()->create([
        'guest_id' => $guest->id,
        'donor_name' => 'Asha Mushi',
        'amount' => 15000,
        'status' => PledgeStatus::Received,
    ]);
    $event->budgetItems()->create([
        'kind' => BudgetKind::Income,
        'label' => 'Gifts',
        'amount' => 80000,
    ]);
    $event->budgetItems()->create([
        'kind' => BudgetKind::Expense,
        'label' => 'Hall',
        'amount' => 30000,
    ]);
    $event->tasks()->create([
        'title' => 'Call the hall',
        'due_on' => now()->toDateString(),
        'status' => TaskStatus::Open,
    ]);
    $event->tasks()->create([
        'title' => 'Print cards',
        'due_on' => now()->toDateString(),
        'status' => TaskStatus::Done,
    ]);
    $event->vendors()->create([
        'name' => 'Asha Kitchen',
        'category' => 'Catering',
        'phone' => '0712000000',
        'price' => 250000,
        'status' => VendorStatus::Booked,
    ]);
    OutboundMessage::factory()->for($event)->create([
        'guest_id' => $guest->id,
        'purpose' => MessagePurpose::Invitation,
    ]);
    $committee = Committee::factory()->for($event)->create(['name' => 'Kamati kuu']);
    $committee->guests()->attach($guest->id, ['role' => CommitteeRole::Chair->value]);

    $this->actingAs($host)
        ->get(route('events.show', $event))
        ->assertOk()
        ->assertSee(__('Guest replies'))
        ->assertSee(__('Door check-in'))
        ->assertSee(__('Pledges'))
        ->assertSee(__('Budget'))
        ->assertSee(__('Tasks'))
        ->assertSee(__('Vendors'))
        ->assertSee(__('Messages'))
        ->assertSee(__('Committees'))
        ->assertSee(__('Package and wallet'))
        ->assertSee('data-emca-chart="pledges"', false)
        ->assertSee('data-emca-chart="budget"', false)
        ->assertSee('data-emca-chart="tasks"', false)
        ->assertSee('data-emca-chart="vendors"', false)
        ->assertSee('data-emca-chart="messages"', false)
        ->assertSee('data-emca-chart="committees"', false)
        ->assertSee('data-emca-chart="package"', false)
        ->assertSee('TZS 40,000')
        ->assertSee('TZS 15,000')
        ->assertSee('TZS 80,000')
        ->assertSee('TZS 30,000')
        ->assertSee(__('labels.pledges.pending'))
        ->assertSee(__('labels.pledges.received'))
        ->assertSee(__('labels.tasks.open'))
        ->assertSee(__('labels.tasks.done'))
        ->assertSee(__('labels.vendor_categories.Catering'))
        ->assertSee(__('labels.purposes.invitation'))
        ->assertSee('Kamati kuu')
        ->assertDontSee(__('labels.vendors.booked'))
        ->assertDontSee(__('labels.purposes.thanks'));

    $charts = EventModuleCharts::for($event->fresh(), 80000, 30000);

    expect($charts->chart()['pledges']['data'])->toBe([40000, 15000])
        ->and($charts->chart()['budget']['data'])->toBe([80000, 30000])
        ->and($charts->chart()['tasks']['data'])->toBe([1, 1])
        ->and($charts->chart()['vendors']['labels'])->toBe([__('labels.vendor_categories.Catering')])
        ->and($charts->chart()['vendors']['data'])->toBe([1])
        ->and($charts->chart()['messages']['data'])->toBe([1])
        ->and($charts->chart()['committees']['series'][0]['data'])->toBe([1])
        ->and($charts->chart()['package']['categories'])->toBe([
            MessagePurpose::Invitation->label(),
            MessagePurpose::Reminder->label(),
        ]);
});

test('overview charts follow each event settings and the records that host entered', function () {
    $host = User::factory()->create();
    $event = Event::factory()->for($host)->create([
        'meal_preferences_enabled' => true,
        'enabled_modules' => [
            'check_in' => false,
            'messages' => false,
            'committees' => false,
            'pledges' => true,
            'budget' => true,
            'tasks' => true,
            'vendors' => true,
        ],
    ]);
    Guest::factory()->for($event)->create([
        'meal_preference' => 'Pilau',
    ]);
    Guest::factory()->for($event)->create([
        'meal_preference' => 'Samaki',
    ]);
    $event->pledges()->create([
        'donor_name' => 'Neema',
        'amount' => 25000,
        'status' => PledgeStatus::Received,
    ]);
    $event->budgetItems()->create([
        'kind' => BudgetKind::Expense,
        'label' => 'Hall hire',
        'amount' => 120000,
        'sector' => 'Ukumbi',
    ]);
    $event->budgetItems()->create([
        'kind' => BudgetKind::Expense,
        'label' => 'Rice',
        'amount' => 40000,
        'sector' => 'Chakula',
    ]);
    $event->tasks()->create([
        'title' => 'Confirm menu',
        'status' => TaskStatus::Done,
    ]);
    $event->vendors()->create([
        'name' => 'Bahari Decor',
        'category' => 'Decor',
        'status' => VendorStatus::Shortlisted,
    ]);
    $event->vendors()->create([
        'name' => 'Safari Cars',
        'category' => 'Transport',
        'status' => VendorStatus::Booked,
    ]);

    $this->actingAs($host)
        ->get(route('events.show', $event))
        ->assertOk()
        ->assertDontSee(__('Door check-in'))
        ->assertDontSee('data-emca-chart="checkIn"', false)
        ->assertSee('data-emca-chart="meals"', false)
        ->assertSee('Pilau')
        ->assertSee('Samaki')
        ->assertSee(__('labels.pledges.received'))
        ->assertDontSee(__('labels.pledges.pending'))
        ->assertSee('Ukumbi')
        ->assertSee('Chakula')
        ->assertDontSee(__('labels.budget.income'))
        ->assertSee(__('labels.tasks.done'))
        ->assertDontSee(__('labels.tasks.open'))
        ->assertSee(__('labels.vendor_categories.Decor'))
        ->assertSee(__('labels.vendor_categories.Transport'))
        ->assertDontSee(__('labels.vendor_categories.Catering'));
});

test('overview hides a module chart when that module is off or has no records', function () {
    $host = User::factory()->create();
    $event = Event::factory()->for($host)->create([
        'enabled_modules' => [
            'check_in' => true,
            'messages' => true,
            'committees' => false,
            'pledges' => false,
            'budget' => true,
            'tasks' => true,
            'vendors' => false,
        ],
    ]);
    Guest::factory()->for($event)->create();
    $event->pledges()->create([
        'donor_name' => 'Hidden donor',
        'amount' => 20000,
        'status' => PledgeStatus::Received,
    ]);
    $event->tasks()->create([
        'title' => 'Book chairs',
        'status' => TaskStatus::Open,
    ]);

    $this->actingAs($host)
        ->get(route('events.show', $event))
        ->assertOk()
        ->assertSee('data-emca-chart="tasks"', false)
        ->assertDontSee('data-emca-chart="pledges"', false)
        ->assertDontSee('data-emca-chart="budget"', false)
        ->assertDontSee('data-emca-chart="vendors"', false)
        ->assertDontSee('data-emca-chart="messages"', false)
        ->assertDontSee('data-emca-chart="committees"', false)
        ->assertDontSee('data-emca-chart="package"', false)
        ->assertDontSee('Hidden donor');
});

test('another host cannot open overview module charts', function () {
    $host = User::factory()->create();
    $other = User::factory()->create();
    $event = Event::factory()->for($host)->create();
    $event->tasks()->create([
        'title' => 'Secret task',
        'status' => TaskStatus::Open,
    ]);

    $this->actingAs($other)
        ->get(route('events.show', $event))
        ->assertNotFound();
});
