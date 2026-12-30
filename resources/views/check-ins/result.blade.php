@extends('layouts.dashboard')

@section('title', __('Check-in'))
@section('heading', $guest->checked_in_at ? __('Already used') : __('Check in'))
@section('subheading')
    <a href="{{ route('events.door', $event) }}">{{ __('Back to :title', ['title' => $event->title]) }}</a>
@endsection

@section('content')
    <div class="row">
        <div class="col-xl-6">
            <div class="card">
                <div class="card-body">
                    @if ($guest->checked_in_at)
                        <div class="alert alert-danger" role="alert">{{ __(':name already used this card at :time.', [
                            'name' => $guest->name,
                            'time' => $guest->checked_in_at->timezone($event->scheduleTimezone())->translatedFormat('g:i A'),
                        ]) }}</div>
                    @elseif (! $guest->cardIsIssued())
                        <div class="alert alert-danger" role="alert">{{ __('This guest’s invitation card is not ready yet.') }}</div>
                    @endif
                    <h2 class="mb-2">{{ $guest->name }}</h2>
                    <p class="font-monospace mb-3">{{ $guest->serial }}</p>
                    <p class="text-body mb-0">{{ __('Party size :count', ['count' => $guest->party_size]) }}, {{ $guest->rsvp_status->label() }}</p>
                    @if (! $guest->checked_in_at && $guest->cardIsIssued())
                        <form method="POST" action="{{ route('events.check-ins.store', $event) }}" class="mt-3">
                            @csrf
                            <input type="hidden" name="code" value="{{ $guest->serial }}">
                            <x-button>{{ __('Check in') }}</x-button>
                        </form>
                    @endif
                </div>
            </div>
        </div>
    </div>
@endsection
