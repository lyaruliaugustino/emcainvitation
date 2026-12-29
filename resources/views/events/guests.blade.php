@extends('layouts.dashboard')

@section('title', __('Guests').' · '.$event->title)
@section('heading', __('Guests'))
@section('subheading')
    <span class="text-body-secondary">{{ $event->type->label() }} · {{ $event->status->label() }}</span>
@endsection

@section('actions')
    <x-button :href="route('events.rsvp.export', $event)" variant="secondary">{{ __('Export RSVP CSV') }}</x-button>
@endsection

@section('content')
    @include('events.partials.workspace-guests')
@endsection
