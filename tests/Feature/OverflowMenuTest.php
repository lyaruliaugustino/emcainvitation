<?php

use App\BudgetKind;
use App\Models\Event;
use App\Models\Package;
use App\Models\User;

test('host content boxes put multiple actions in the more options menu', function () {
    $host = User::factory()->create();
    $event = Event::factory()->for($host)->create();
    $event->budgetItems()->create([
        'kind' => BudgetKind::Expense,
        'label' => 'Hall hire',
        'amount' => 150000,
    ]);

    $this->actingAs($host)
        ->get(route('events.budget.index', $event))
        ->assertOk()
        ->assertSee('emca-overflow-menu', false)
        ->assertSee(__('More options'))
        ->assertSee(__('Edit'))
        ->assertSee(__('Remove'));

    $this->actingAs($host)
        ->get(route('events.guests.index', $event))
        ->assertOk()
        ->assertSee(__('Add guest'))
        ->assertSee(__('Import CSV'))
        ->assertSee('emca-overflow-menu', false);

    $this->actingAs($host)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertSee(__('Top up'))
        ->assertSee(__('Packages'))
        ->assertSee('emca-overflow-menu', false);
});

test('admin content boxes put multiple actions in the more options menu', function () {
    $admin = User::factory()->superAdmin()->create();
    $host = User::factory()->create(['name' => 'Menu Host']);
    Package::factory()->create(['name' => 'Menu Package']);

    $this->actingAs($admin)
        ->get(route('admin.users.index'))
        ->assertOk()
        ->assertSee('Menu Host')
        ->assertSee('emca-overflow-menu', false)
        ->assertSee(__('More options'))
        ->assertSee(__('Open'))
        ->assertSee(__('Edit'));

    $this->actingAs($admin)
        ->get(route('admin.packages.index'))
        ->assertOk()
        ->assertSee('Menu Package')
        ->assertSee('emca-overflow-menu', false)
        ->assertSee(__('Edit'))
        ->assertSee(__('Delete'));
});

test('another host cannot open a foreign event budget overflow menu', function () {
    $host = User::factory()->create();
    $other = User::factory()->create();
    $event = Event::factory()->for($host)->create();

    $this->actingAs($other)
        ->get(route('events.budget.index', $event))
        ->assertNotFound();
});
