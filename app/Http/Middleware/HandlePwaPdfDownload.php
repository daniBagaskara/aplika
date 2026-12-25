<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class HandlePwaPdfDownload
{
    /**
     * When `?download=1` is requested on any PDF response across the app,
     * convert Content-Disposition from `inline` to `attachment` so Android/iOS
     * PWA standalone apps save the file directly via the native download manager.
     */
    public function handle(Request $request, Closure $next): Response
    {
        /** @var Response $response */
        $response = $next($request);

        if (! $request->boolean('download')) {
            return $response;
        }

        $contentType = strtolower((string) $response->headers->get('Content-Type', ''));
        if (! str_contains($contentType, 'application/pdf')) {
            return $response;
        }

        $disposition = (string) $response->headers->get('Content-Disposition', '');
        if ($disposition === '') {
            $response->headers->set('Content-Disposition', 'attachment; filename="dokumen-aplika.pdf"');
        } elseif (stripos($disposition, 'inline') === 0) {
            $response->headers->set('Content-Disposition', preg_replace('/^inline/i', 'attachment', $disposition, 1));
        }

        $response->headers->set('X-Content-Type-Options', 'nosniff');

        return $response;
    }
}
