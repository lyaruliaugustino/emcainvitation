@extends('layouts.dashboard')

@section('title', __('Tasks').' · '.$event->title)
@section('heading', __('Tasks'))
@section('subheading')
    <span class="text-body-secondary">{{ $event->type->label() }} · {{ $event->status->label() }}</span>
@endsection

@section('content')
    @include('events.partials.workspace-tasks')
@endsection
