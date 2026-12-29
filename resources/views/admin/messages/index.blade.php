@extends('layouts.admin')

@section('title', __('Messages'))
@section('heading', __('Messages sent'))

@section('breadcrumb')
    <li class="breadcrumb-item">{{ __('Events') }}</li>
    <li class="breadcrumb-item active" aria-current="page">{{ __('Messages') }}</li>
@endsection

@section('content')
    <div class="row mb-4">
        <div class="col-sm-6 col-md-4">
            <x-dashboard-stat icon="fi-sr-paper-plane" tone="dark" :value="number_format($totals['messages'])" :label="__('Messages')" />
        </div>
        <div class="col-sm-6 col-md-4">
            <x-dashboard-stat icon="fi-sr-box" tone="soft" :value="number_format($totals['covered'])" :label="__('Covered by a package')" />
        </div>
        <div class="col-sm-6 col-md-4">
            <x-dashboard-stat icon="fi-sr-coins" tone="grey" prefix="TZS" :value="number_format($totals['charged'])" :label="__('Charged to wallets')" />
        </div>
    </div>

    <div class="card">
        <div class="card-header d-flex flex-wrap gap-3 align-items-center justify-content-between">
            <div class="emca-filter-pills">
                <a href="{{ route('admin.messages.index', request()->except(['purpose', 'page'])) }}" @class(['active' => ! $purpose])>{{ __('All') }}</a>
                @foreach (\App\MessagePurpose::cases() as $purposeCase)
                    <a href="{{ route('admin.messages.index', [...request()->except('page'), 'purpose' => $purposeCase->value]) }}" @class(['active' => $purpose === $purposeCase])>{{ $purposeCase->label() }}</a>
                @endforeach
            </div>
            <div class="emca-filter-pills">
                <a href="{{ route('admin.messages.index', request()->except(['channel', 'page'])) }}" @class(['active' => ! $channel])>{{ __('Any channel') }}</a>
                @foreach (\App\MessageChannel::cases() as $channelCase)
                    <a href="{{ route('admin.messages.index', [...request()->except('page'), 'channel' => $channelCase->value]) }}" @class(['active' => $channel === $channelCase])>{{ $channelCase->label() }}</a>
                @endforeach
            </div>
        </div>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead>
                    <tr>
                        <th>{{ __('Prepared') }}</th>
                        <th>{{ __('Guest') }}</th>
                        <th>{{ __('Event') }}</th>
                        <th>{{ __('Purpose') }}</th>
                        <th>{{ __('Channel') }}</th>
                        <th>{{ __('Status') }}</th>
                        <th class="text-end">{{ __('Cost') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($messages as $message)
                        <tr>
                            <td class="text-nowrap">{{ $message->created_at->translatedFormat('d M, H:i') }}</td>
                            <td>
                                {{ $message->guest?->name ?? $message->recipient_name }}
                                <small class="d-block text-body">{{ $message->guest?->phone ?? $message->recipient_address }}</small>
                            </td>
                            <td>
                                @if ($message->event)
                                    <a href="{{ route('admin.events.show', $message->event) }}" class="text-dark">{{ $message->event->title }}</a>
                                    <small class="d-block text-body">{{ $message->event->user?->name }}</small>
                                @else
                                    <span class="text-body">—</span>
                                @endif
                            </td>
                            <td>{{ $message->purpose->label() }}</td>
                            <td>{{ $message->channel->label() }}</td>
                            <td>
                                <span class="badge {{ $message->status->badgeClass() }}">{{ $message->status->label() }}</span>
                                @if ($message->failure_reason)
                                    <small class="d-block text-body mt-1">{{ __($message->failure_reason) }}</small>
                                @endif
                            </td>
                            <td class="text-end text-nowrap">
                                @if ($message->covered_by_package)
                                    <span class="badge bg-primary-subtle text-primary">{{ __('Package') }}</span>
                                @else
                                    TZS {{ number_format($message->cost) }}
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7"><div class="emca-empty">{{ __('No messages match this view.') }}</div></td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
    <div class="mt-3">{{ $messages->links('pagination::bootstrap-5') }}</div>
@endsection
