<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class VerifyWebhookSignature
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $signature = $request->header('X-Signature');
        $secret = config('services.face.secret');

        if (! $signature) {
            abort(403, 'Missing signature');
        }

        if (!is_string($secret) || $secret === '') {
            abort(503, 'Webhook signature verification is not configured.');
        }

        $expected = hash_hmac(
            'sha256',
            $request->getContent(), 
            $secret
        );

        if (! hash_equals($expected, $signature)) {
            abort(403, 'Invalid signature');
        }

        return $next($request);  
    }
}
