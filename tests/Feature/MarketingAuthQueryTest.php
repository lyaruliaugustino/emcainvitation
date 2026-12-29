<?php

use App\Models\Event;
use App\Models\InvitationTemplate;
use Illuminate\Support\Facades\DB;

test('marketing and sign-in pages keep a small fixed set of queries', function () {
    InvitationTemplate::factory()->count(8)->create();
    Event::factory()->published()->count(3)->create([
        'is_public' => true,
        'event_date' => now()->addWeek(),
        'invitation_template_id' => InvitationTemplate::factory(),
    ]);

    $countQueries = function (string $url): array {
        DB::flushQueryLog();
        DB::enableQueryLog();
        $this->get($url)->assertOk();
        $queries = collect(DB::getQueryLog())->pluck('query');
        DB::disableQueryLog();

        return $queries->all();
    };

    $home = $countQueries(route('home'));
    $features = $countQueries(route('features'));
    $pricing = $countQueries(route('pricing'));
    $templates = $countQueries(route('templates.index'));
    $upcoming = $countQueries(route('events.upcoming'));
    $login = $countQueries(route('login'));
    $register = $countQueries(route('register'));

    expect($home)->toHaveCount(3)
        ->and(collect($home)->filter(fn (string $query): bool => str_contains($query, 'invitation_templates'))->count())->toBe(1)
        ->and($features)->toHaveCount(0)
        ->and($pricing)->toHaveCount(3)
        ->and($templates)->toHaveCount(2)
        ->and($upcoming)->toHaveCount(4)
        ->and($login)->toHaveCount(0)
        ->and($register)->toHaveCount(0);
});
