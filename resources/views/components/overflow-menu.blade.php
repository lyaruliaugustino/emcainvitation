@props([
    'buttonClass' => 'btn btn-sm btn-light btn-icon',
])
<div {{ $attributes->class(['dropdown', 'emca-overflow-menu']) }}>
    <button
        class="{{ $buttonClass }}"
        type="button"
        data-bs-toggle="dropdown"
        data-bs-popper-config='{"strategy":"fixed"}'
        aria-expanded="false"
        aria-label="{{ __('More options') }}"
    >
        <i class="fi fi-rr-menu-dots" aria-hidden="true"></i>
    </button>
    <ul class="dropdown-menu dropdown-menu-end">
        {{ $slot }}
    </ul>
</div>
