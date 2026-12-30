<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="theme-color" content="#940000">
        <title>{{ __('Returning to Jumuika Pass') }} | {{ config('app.product_name') }}</title>
        <link rel="stylesheet" href="{{ asset('admin/assets/css/emca-ajax.css') }}?v={{ filemtime(public_path('admin/assets/css/emca-ajax.css')) }}">
    </head>
    <body>
        <div class="emca-progress is-active" aria-hidden="true">
            <div class="emca-progress-dots">
                @for ($dot = 0; $dot < 11; $dot++)
                    <span class="emca-progress-dot"></span>
                @endfor
            </div>
        </div>
        <main style="font-family: system-ui, sans-serif; max-width: 28rem; margin: 3rem auto; padding: 1rem; text-align: center;">
            <p>{{ $status ?: __('Your Canva card is ready.') }}</p>
            <p>
                <a href="{{ $nextUrl }}" data-canva-continue>{{ __('Continue in Jumuika Pass') }}</a>
            </p>
        </main>
        <script>
            (() => {
                const next = @json($nextUrl);
                const bar = document.querySelector('.emca-progress');

                document.querySelector('[data-canva-continue]')?.addEventListener('click', () => {
                    bar?.classList.add('is-active');
                });

                try {
                    if (window.opener && ! window.opener.closed) {
                        window.opener.location = next;
                        window.opener.focus();
                        window.close();

                        return;
                    }
                } catch (error) {
                    // Cross-origin or closed opener — fall through.
                }

                window.location.replace(next);
            })();
        </script>
    </body>
</html>
