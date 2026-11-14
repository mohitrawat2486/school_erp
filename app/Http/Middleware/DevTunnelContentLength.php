<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class DevTunnelContentLength
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);
        $content = $response->getContent();

        // Give the relay an explicit end for buffered PHP development responses.
        if (str_ends_with($request->getHost(), '.devtunnels.ms')
            && is_string($content)
            && ! $response->isEmpty()
            && ! $response->headers->has('Content-Encoding')
            && ! $response->headers->has('Transfer-Encoding')) {
            $response->headers->set('Content-Length', (string) strlen($content));
        }

        return $response;
    }
}
