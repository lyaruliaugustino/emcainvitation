<div
    class="mb-3"
    data-template-picker
    data-template-source="{{ $templateSource }}"
    data-template-my-card="{{ __('My card') }}"
    data-template-for-hosts="{{ __('For hosts') }}"
    data-template-loading="{{ __('Loading templates') }}"
    data-template-more="{{ __('View more') }}"
    data-template-error="{{ __('Something went wrong. Please try again.') }}"
    data-template-change-confirm="{{ __('Switch card? Text positions you moved on the preview will reset to the new card.') }}"
>
    <label class="visually-hidden" for="{{ $inputId('template_search') }}">{{ __('Search templates') }}</label>
    <input
        type="search"
        id="{{ $inputId('template_search') }}"
        class="form-control mb-3"
        placeholder="{{ __('Search templates') }}"
        autocomplete="off"
        data-template-select-search
        aria-controls="{{ $inputId('template_results') }}"
    >
    <div class="emca-template-grid" id="{{ $inputId('template_results') }}" role="group" aria-label="{{ __('Template') }}" data-template-results>
        <label class="emca-template-tile" data-template-none>
            <input type="radio" class="visually-hidden" name="invitation_template_id" value="" @checked($selectedTemplateId === '') data-draft-field>
            <span class="emca-template-tile__art emca-template-tile__art--plain">
                <i class="fi fi-rr-picture fs-4" aria-hidden="true"></i>
                <i class="fi fi-rr-check emca-template-tile__check" aria-hidden="true"></i>
            </span>
            <span class="emca-template-tile__name">{{ __('No template yet') }}</span>
        </label>
        @foreach ($templates as $template)
            @php($templateLocked = auth()->user()->isLead() && $template->host_only)
            @include('events.partials.fields.template-tile', [
                'template' => $template,
                'checked' => ! $templateLocked && $selectedTemplateId === (string) $template->id,
                'disabled' => $templateLocked,
            ])
        @endforeach
    </div>
    <template data-template-tile>
        @include('events.partials.fields.template-tile', ['template' => null, 'checked' => false, 'disabled' => false])
    </template>
    <p class="small text-body mt-2 mb-0" data-template-select-empty hidden>{{ __('No templates match that search.') }}</p>
    <div data-template-foot aria-live="polite"></div>
    @error('invitation_template_id', $errorBag)
        <div class="invalid-feedback d-block">{{ $message }}</div>
    @enderror
</div>
