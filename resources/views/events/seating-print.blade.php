<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ __('Table cards') }} · {{ $event->title }}</title>
    <style>
        body { font-family: Georgia, "Times New Roman", serif; color: #121315; margin: 1.5rem; }
        h1 { font-size: 1.35rem; margin: 0 0 0.25rem; }
        .meta { color: #55585e; margin-bottom: 1.5rem; font-size: 0.95rem; }
        .grid { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 1rem; }
        .card { border: 1px solid #d7d0d0; border-radius: 0.5rem; padding: 1rem 1.1rem; break-inside: avoid; page-break-inside: avoid; }
        .card h2 { font-size: 1.15rem; margin: 0 0 0.35rem; }
        .card .seats { color: #55585e; font-size: 0.85rem; margin-bottom: 0.75rem; }
        .card ul { margin: 0; padding-left: 1.1rem; }
        .card li { margin-bottom: 0.2rem; }
        @media print {
            body { margin: 0.6rem; }
            .no-print { display: none !important; }
        }
    </style>
    <link rel="stylesheet" href="{{ asset('admin/assets/css/emca-ajax.css') }}?v={{ filemtime(public_path('admin/assets/css/emca-ajax.css')) }}">
</head>
<body>
    <p class="no-print"><button type="button" data-print-cards>{{ __('Print') }}</button></p>
    <h1>{{ $event->title }}</h1>
    <p class="meta">{{ $event->type->label() }} · {{ __('Table cards') }}</p>

    @if ($tables->isEmpty())
        <p>{{ __('No seated guests yet.') }}</p>
    @else
        <div class="grid">
            @foreach ($tables as $table)
                <article class="card">
                    <h2>{{ $table['name'] }}</h2>
                    <p class="seats">
                        @if ($table['seatLimit'])
                            {{ __('Seated :used of :limit.', ['used' => number_format($table['seats']), 'limit' => number_format($table['seatLimit'])]) }}
                        @else
                            {{ __('People sitting here: :count', ['count' => number_format($table['seats'])]) }}
                        @endif
                        @if ($table['amount'])
                            · TZS {{ number_format($table['amount']) }}
                        @endif
                        @if ($table['full'])
                            · {{ __('Full') }}
                        @endif
                    </p>
                    <ul>
                        @foreach ($table['guests'] as $guest)
                            <li>
                                {{ $guest->name }}
                                @if ((int) $guest->party_size > 1)
                                    ({{ $guest->party_size }})
                                @endif
                                @if ($guest->is_vip)
                                    — {{ __('VIP') }}
                                @endif
                            </li>
                        @endforeach
                    </ul>
                </article>
            @endforeach
        </div>
    @endif
    <script>
        (() => {
            const bar = document.createElement('div');
            bar.className = 'emca-progress is-active';
            bar.setAttribute('aria-hidden', 'true');
            bar.innerHTML = `<div class="emca-progress-dots">${Array.from({ length: 11 }, () => '<span class="emca-progress-dot"></span>').join('')}</div>`;
            document.body.appendChild(bar);

            const hide = () => {
                bar.classList.remove('is-active');
                bar.classList.add('is-done');
            };

            window.addEventListener('load', hide);
            document.querySelector('[data-print-cards]')?.addEventListener('click', () => {
                bar.classList.remove('is-done');
                bar.classList.add('is-active');
                window.print();
                hide();
            });
        })();
    </script>
</body>
</html>
