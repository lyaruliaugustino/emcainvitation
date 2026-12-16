@php
    $leaders = $event->committees->flatMap(function ($committee) {
        return $committee->guests->map(function ($guest) {
            $role = \App\CommitteeRole::tryFrom((string) ($guest->pivot->role ?? ''));

            if ($role === null || ! $role->isOfficer()) {
                return null;
            }

            return ['guest' => $guest, 'role' => $role];
        })->filter();
    });
@endphp
<div>
    <h4 class="h6">{{ __('Guests') }}</h4>
    @if ($event->guests->isEmpty())
        <p class="text-body">{{ __('No guests on this event yet.') }}</p>
    @else
        <ul class="list-unstyled mb-3 overflow-auto" style="max-height: 16rem;">
            @foreach ($event->guests as $guest)
                <li>{{ $guest->name }}@if ($guest->phone)<span class="text-body"> · {{ $guest->phone }}</span>@endif</li>
            @endforeach
        </ul>
    @endif

    <h4 class="h6 mb-2">{{ __('Main committee leaders') }}</h4>
    @if ($leaders->isEmpty())
        <p class="text-body mb-0">{{ __('No main committee leaders yet.') }}</p>
    @else
        <ul class="list-unstyled mb-0 overflow-auto" style="max-height: 16rem;">
            @foreach ($leaders as $leader)
                <li>{{ $leader['guest']->name }} <span class="text-body">· {{ $leader['role']->label() }}</span></li>
            @endforeach
        </ul>
    @endif
</div>
