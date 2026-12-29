@php
    $railEvent = request()->route('event');
    $railEvent = $railEvent instanceof \App\Models\Event ? $railEvent : null;
    $railLinks = $railEvent ? array_values(array_filter([
        ['label' => __('Overview'), 'icon' => 'fi-rr-apps', 'href' => route('events.show', $railEvent), 'link' => 'overview', 'active' => request()->routeIs('events.show')],
        ['label' => __('Edit invitation'), 'icon' => 'fi-rr-palette', 'href' => route('events.design.edit', $railEvent), 'link' => 'design', 'active' => request()->routeIs('events.design.*', 'events.edit')],
        $railEvent->moduleEnabled('check_in') ? ['label' => __('Door'), 'icon' => 'fi-rr-qrcode', 'href' => route('events.door', $railEvent), 'link' => 'check-in', 'active' => request()->routeIs('events.door')] : null,
        ['label' => __('Guests'), 'icon' => 'fi-rr-users', 'href' => route('events.guests.index', $railEvent), 'link' => 'guests', 'active' => request()->routeIs('events.guests.*')],
        $railEvent->moduleEnabled('committees') ? ['label' => __('Committees'), 'icon' => 'fi-rr-users-alt', 'href' => route('events.committees.index', $railEvent), 'link' => 'committees', 'active' => request()->routeIs('events.committees.*')] : null,
        ['label' => __('Package and wallet'), 'icon' => 'fi-rr-wallet', 'href' => route('events.billing', $railEvent), 'link' => 'billing', 'active' => request()->routeIs('events.billing', 'events.package.*')],
        $railEvent->moduleEnabled('messages') ? ['label' => __('Messages'), 'icon' => 'fi-rr-paper-plane', 'href' => route('events.messages.index', $railEvent), 'link' => 'messages', 'active' => request()->routeIs('events.messages.*', 'events.invitations.*', 'events.reminders.*', 'events.thanks.*', 'events.reminder.*')] : null,
        ['label' => __('Settings'), 'icon' => 'fi-rr-settings', 'href' => route('events.settings', $railEvent), 'link' => 'settings', 'active' => request()->routeIs('events.settings', 'events.status.*')],
        $railEvent->moduleEnabled('pledges') ? ['label' => __('Pledges'), 'icon' => 'fi-rr-hand-holding-heart', 'href' => route('events.pledges.index', $railEvent), 'link' => 'pledges', 'active' => request()->routeIs('events.pledges.*')] : null,
        $railEvent->moduleEnabled('budget') ? ['label' => __('Budget'), 'icon' => 'fi-rr-calculator', 'href' => route('events.budget.index', $railEvent), 'link' => 'budget', 'active' => request()->routeIs('events.budget.*', 'events.budget-items.*')] : null,
        $railEvent->moduleEnabled('tasks') ? ['label' => __('Tasks'), 'icon' => 'fi-rr-checkbox', 'href' => route('events.tasks.index', $railEvent), 'link' => 'tasks', 'active' => request()->routeIs('events.tasks.*')] : null,
        $railEvent->moduleEnabled('vendors') ? ['label' => __('Vendors'), 'icon' => 'fi-rr-shop', 'href' => route('events.vendors.index', $railEvent), 'link' => 'vendors', 'active' => request()->routeIs('events.vendors.*')] : null,
    ])) : [];
@endphp

<aside class="emca-event-rail" data-emca-region="event-rail" @unless ($railEvent) hidden @endunless>
    @if ($railEvent)
        <nav class="app-navbar" aria-label="{{ __('Menu') }}">
            <ul class="menubar">
                <li class="menu-heading">
                    <span class="menu-label">{{ __('Menu') }}</span>
                </li>
                @foreach ($railLinks as $link)
                    <li class="menu-item">
                        <a @class(['menu-link', 'active' => $link['active']]) href="{{ $link['href'] }}" data-emca-event-link="{{ $link['link'] }}" @if ($link['active']) aria-current="page" @endif>
                            <i class="fi {{ $link['icon'] }}"></i>
                            <span class="menu-label">{{ $link['label'] }}</span>
                        </a>
                    </li>
                @endforeach
            </ul>
        </nav>
    @endif
</aside>
