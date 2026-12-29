<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * A form submitted in the background follows its redirect inside the same request chain. When that
 * page uses another layout and the browser then loads it again, the flash message must survive one more request.
 * A background swap that shows the new layout itself reads the flash from that response.
 */
class KeepFlashAcrossLayouts
{
    public const string Header = 'X-Emca-Layout';

    /**
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);
        $currentLayout = $request->header(self::Header);

        if (! is_string($currentLayout) || ! $request->isMethod('GET') || ! $request->hasSession()) {
            return $response;
        }

        // The browser is about to show this HTML itself, so the flash in the page is enough.
        if ($request->header('X-Emca-Swap') === '1') {
            return $response;
        }

        if (! str_contains((string) $response->headers->get('Content-Type'), 'text/html')) {
            return $response;
        }

        $content = $response->getContent();

        if (! is_string($content)) {
            return $response;
        }

        preg_match('/<body[^>]*\sdata-emca-layout="([^"]*)"/i', $content, $match);

        if (($match[1] ?? null) !== $currentLayout) {
            $request->session()->reflash();
        }

        return $response;
    }
}
