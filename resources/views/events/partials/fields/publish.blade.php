@php($isPublicChecked = $errors->getBag($errorBag)->any() ? (bool) old('is_public') : ($current?->is_public ?? false))
@php($checklist = \App\Support\EventPublishChecklist::items($current ?? null, old() ?: []))
@if ($reviewStep ?? false)
    <h3 class="h6 mb-3">{{ __('Review and publish') }}</h3>
    <p class="small text-body">{{ __('Confirm the checklist, then save a draft or publish. Guests and card polish live on the event workspace after you save. Paid send features need a package and wallet balance.') }}</p>

    <div class="mb-3" data-publish-checklist data-label-ready="{{ __('Ready') }}" data-label-missing="{{ __('Missing') }}" data-label-optional="{{ __('Optional') }}">
        <h4 class="h6">{{ __('Before you publish') }}</h4>
        <ul class="list-group list-group-flush border rounded">
            @foreach ($checklist as $item)
                @php($checklistField = ['title' => 'title', 'type' => 'type', 'date' => 'event_date', 'venue' => 'venue', 'template' => 'invitation_template_id'][$item['key']] ?? null)
                <li @if ($checklistField) data-checklist-field="{{ $checklistField }}" data-checklist-required="{{ $item['required'] ? 1 : 0 }}" @endif class="list-group-item d-flex justify-content-between align-items-center gap-2 px-3 py-2">
                    <span>
                        {{ $item['label'] }}
                        @if ($item['required'])
                            <span class="text-body-secondary small">({{ __('required') }})</span>
                        @endif
                    </span>
                    @if ($item['ready'])
                        <span class="badge text-bg-success" data-checklist-badge>{{ __('Ready') }}</span>
                    @elseif ($item['required'])
                        <span class="badge text-bg-danger" data-checklist-badge>{{ __('Missing') }}</span>
                    @else
                        <span class="badge bg-light text-dark border" data-checklist-badge>{{ $checklistField ? __('Optional') : __('After saving') }}</span>
                    @endif
                </li>
            @endforeach
        </ul>
        @unless (\App\Support\EventPublishChecklist::requiredReady($checklist))
            <p class="small text-body-secondary mb-0 mt-2" data-checklist-hint>{{ __('Finish the required items above before publishing. You can still save a draft.') }}</p>
        @endunless
    </div>
@endif

@if (auth()->user()->isLead())
    <div class="alert alert-warning" role="status">
        {{ __('Publishing and the public list open after you become a host.') }}
        <a href="{{ route('become-host.create') }}">{{ __('Become a host') }}</a>
    </div>
@else
    <x-toggle
        name="is_public"
        :id="$inputId('is_public')"
        :bag="$errorBag"
        :label="__('List this event on the public upcoming page once it is published')"
        :checked="$isPublicChecked"
        data-draft-field
    />
    @if ($showIntent ?? false)
        <input type="hidden" name="intent" value="{{ old('intent', 'draft') }}">
    @endif
@endif
