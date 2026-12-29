@extends('layouts.dashboard')

@section('title', __('Settings').' · '.$event->title)
@section('heading', __('Settings'))
@section('subheading')
    <span class="text-body-secondary">{{ $event->type->label() }} · {{ $event->status->label() }}</span>
@endsection

@section('actions')
    <x-button :href="route('events.design.edit', $event)" variant="secondary">{{ __('Edit invitation') }}</x-button>
@endsection

@section('content')
    @include('events.partials.workspace-settings')
@endsection
