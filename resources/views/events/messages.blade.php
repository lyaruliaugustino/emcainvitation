@extends('layouts.dashboard')

@section('title', __('Messages').' · '.$event->title)
@section('heading', __('Messages'))
@section('subheading')
    <span class="text-body-secondary">{{ $event->type->label() }} · {{ $event->status->label() }}</span>
@endsection

@section('actions')
    <x-button :href="route('events.guests.index', $event)" variant="secondary">{{ __('Guests') }}</x-button>
@endsection

@section('content')
    @include('events.partials.workspace-messages')
@endsection
