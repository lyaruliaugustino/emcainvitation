@extends('layouts.admin')

@section('title', $user->name)
@section('heading', $user->name)

@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route($user->isLead() ? 'admin.leads.index' : 'admin.users.index') }}">{{ $user->isLead() ? __('Leads') : __('User accounts') }}</a></li>
    <li class="breadcrumb-item active" aria-current="page">{{ $user->name }}</li>
@endsection

@section('actions')
    @unless ($user->isSuperAdmin())
        <button type="button" class="btn btn-outline-light btn-shadow waves-effect" data-bs-toggle="modal" data-bs-target="#walletAdjustmentModal">
            <i class="fi fi-rr-coins me-1"></i> {{ __('Adjust wallet') }}
        </button>
    @endunless
    @can('update', $user)
        <button type="button" class="btn btn-primary waves-effect waves-light" data-bs-toggle="modal" data-bs-target="#editHostModal">
            <i class="fi fi-rr-edit me-1"></i> {{ $user->isSuperAdmin() ? __('Edit account') : ($user->isLead() ? __('Edit lead') : __('Edit host')) }}
        </button>
    @endcan
@endsection

@section('content')
    @php($adjustmentErrors = $errors->getBag('adjustment'))

    @include('admin.users.partials.account')
@endsection

@push('modals')
    @include('admin.users.edit-modal')
@endpush

@unless ($user->isSuperAdmin())
    @push('modals')
        <div class="modal fade" id="walletAdjustmentModal" tabindex="-1" aria-labelledby="walletAdjustmentModalLabel" aria-hidden="true" data-emca-open="{{ $adjustmentErrors->any() ? '1' : '0' }}">
            <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable">
                <div class="modal-content">
                    <form method="POST" action="{{ route('admin.users.wallet.store', $user) }}">
                        @csrf
                        <div class="modal-header">
                            <h2 class="modal-title h5" id="walletAdjustmentModalLabel">{{ __('Adjust wallet') }}</h2>
                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="{{ __('Close') }}"></button>
                        </div>
                        <div class="modal-body">
                            <p class="text-body">{{ $user->isLead() ? __('Use this for refunds, goodwill credit or correcting a mistake. The lead sees the reason on their statement.') : __('Use this for refunds, goodwill credit or correcting a mistake. The host sees the reason on their statement.') }}</p>
                            <div class="mb-3">
                                <span class="form-label d-block">{{ __('Direction') }}</span>
                                <div class="btn-group w-100" role="group">
                                    <input type="radio" class="btn-check" name="direction" id="adjust-credit" value="credit" @checked(old('direction', 'credit') === 'credit')>
                                    <label class="btn btn-outline-success" for="adjust-credit"><i class="fi fi-rr-arrow-down-left me-1"></i> {{ __('Add money') }}</label>
                                    <input type="radio" class="btn-check" name="direction" id="adjust-debit" value="debit" @checked(old('direction') === 'debit')>
                                    <label class="btn btn-outline-danger" for="adjust-debit"><i class="fi fi-rr-arrow-up-right me-1"></i> {{ __('Remove money') }}</label>
                                </div>
                                @if ($adjustmentErrors->has('direction'))
                                    <div class="invalid-feedback d-block">{{ $adjustmentErrors->first('direction') }}</div>
                                @endif
                            </div>
                            <div class="mb-3">
                                <label class="form-label" for="adjust-amount">{{ __('Amount (TZS)') }}</label>
                                <input type="text" inputmode="numeric" autocomplete="off" data-emca-money class="form-control @if ($adjustmentErrors->has('amount')) is-invalid @endif" id="adjust-amount" name="amount" value="{{ old('amount') }}" required>
                                @if ($adjustmentErrors->has('amount'))
                                    <div class="invalid-feedback">{{ $adjustmentErrors->first('amount') }}</div>
                                @endif
                            </div>
                            <div>
                                <label class="form-label" for="adjust-reason">{{ __('Reason') }}</label>
                                <input type="text" maxlength="200" class="form-control @if ($adjustmentErrors->has('reason') || $errors->has('wallet')) is-invalid @endif" id="adjust-reason" name="reason" value="{{ old('reason') }}" placeholder="{{ __('For example: refund for duplicate SMS') }}" required>
                                @if ($adjustmentErrors->has('reason'))
                                    <div class="invalid-feedback">{{ $adjustmentErrors->first('reason') }}</div>
                                @endif
                            </div>
                            <p class="text-body text-sm mt-3 mb-0">{{ __('Current balance: TZS :amount', ['amount' => number_format($user->wallet_balance)]) }}</p>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-light" data-bs-dismiss="modal">{{ __('Cancel') }}</button>
                            <x-button>{{ __('Save adjustment') }}</x-button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    @endpush
@endunless
