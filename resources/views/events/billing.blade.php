@extends('layouts.dashboard')

@section('title', __('Package and wallet').' · '.$event->title)
@section('heading', __('Package and wallet'))
@section('subheading')
    <span class="text-body-secondary">{{ $event->type->label() }} · {{ $event->status->label() }}</span>
@endsection

@unless (auth()->user()->isLead())
    @section('actions')
        <x-button :href="route('wallet.index')" variant="secondary">{{ __('Wallet') }}</x-button>
    @endsection
@endunless

@section('content')
    @include('events.partials.workspace-billing')
@endsection
