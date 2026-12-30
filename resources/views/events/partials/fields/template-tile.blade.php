{{-- One tappable card in the template gallery. Without a template it is the blank the script copies. --}}
@php($art = $template ? \App\Models\InvitationTemplate::thumbnailUrl($template->backgroundUrl()) : null)
<label class="emca-template-tile" data-template-choice @if ($template) data-template-id="{{ $template->id }}" @endif>
    <input type="radio" class="visually-hidden" name="invitation_template_id" value="{{ $template?->id }}" @checked($checked) @disabled($disabled) data-draft-field>
    <span class="emca-template-tile__art" data-tile-art @if ($template) style="background-color: {{ $template->paper }};" @endif>
        <img @if ($art) src="{{ $art }}" @else hidden @endif alt="" loading="lazy" data-tile-image>
        <i class="fi fi-rr-check emca-template-tile__check" aria-hidden="true"></i>
    </span>
    <span class="emca-template-tile__name" data-tile-name>{{ $template?->name }}</span>
    <small class="text-body-secondary" data-tile-mark @if (! $template?->isHostCard() && ! $template?->host_only) hidden @endif>{{ $template?->isHostCard() ? __('My card') : ($template?->host_only ? __('For hosts') : '') }}</small>
</label>
