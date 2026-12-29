@extends('layouts.dashboard')

@section('title', __('Vendors').' · '.$event->title)
@section('heading', __('Vendors'))
@section('subheading')
    <span class="text-body-secondary">{{ $event->type->label() }} · {{ $event->status->label() }}</span>
@endsection

@section('content')
    @include('events.partials.workspace-vendors')
@endsection
