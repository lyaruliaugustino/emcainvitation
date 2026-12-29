@extends('layouts.dashboard')

@section('title', __('Budget').' · '.$event->title)
@section('heading', __('Budget'))
@section('subheading')
    <span class="text-body-secondary">{{ $event->type->label() }} · {{ $event->status->label() }}</span>
@endsection

@if ($event->moduleEnabled('committees'))
    @section('actions')
        <x-button :href="route('events.committees.index', $event)" variant="secondary">{{ __('Committees') }}</x-button>
    @endsection
@endif

@section('content')
    @include('events.partials.workspace-budget')
@endsection
