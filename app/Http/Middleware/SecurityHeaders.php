<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class SecurityHeaders
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        $response->headers->set('X-Frame-Options', 'SAMEORIGIN');
        $response->headers->set('X-Content-Type-Options', 'nosniff');
        $response->headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');
        $response->headers->set('Permissions-Policy', 'camera=(), microphone=(), geolocation=(), browsing-topics=()');
        $response->headers->set('Cross-Origin-Opener-Policy', 'same-origin-allow-popups');

        // Content-Security-Policy: restricts where scripts/styles/frames can load
        // (Razorpay, GTM, Meta pixel, OpenAI pixel, Google Fonts, remixicon CDN). Inline
        // snippets carry a per-request nonce. 'unsafe-eval' stays omitted.
        // Styles still allow inline rules because the templates use them.
        $response->headers->set('Content-Security-Policy', implode('; ', [
            "default-src 'self'",
            "base-uri 'self'",
            "object-src 'none'",
            "frame-ancestors 'self'",
            "form-action 'self' https://checkout-api.shiprocket.com https://fastrr-api-dev.pickrr.com https://checkout-ui.shiprocket.com https://*.shiprocket.com https://*.shiprocket.in https://*.fastrr.com https://*.pickrr.com https://cred.club https://*.cred.club https://otpless.com https://*.otpless.com https://*.pickrr.com",
            "img-src 'self' data: blob: https:",
            "media-src 'self' data: blob: https:",
            "font-src 'self' data: https://fonts.gstatic.com https://cdn.jsdelivr.net",
            "style-src 'self' 'unsafe-inline' https://fonts.googleapis.com https://cdn.jsdelivr.net https://checkout-ui.shiprocket.com https://customcheckoutfastrr.netlify.app https://*.shiprocket.com https://*.shiprocket.in https://*.fastrr.com https://*.pickrr.com https://cred.club https://*.cred.club https://otpless.com https://*.otpless.com https://*.pickrr.com",
            "script-src 'self' 'nonce-".csp_nonce()."' https://checkout.razorpay.com https://*.razorpay.com https://checkout-ui.shiprocket.com https://customcheckoutfastrr.netlify.app https://*.shiprocket.com https://*.shiprocket.in https://*.fastrr.com https://*.pickrr.com https://cred.club https://*.cred.club https://otpless.com https://*.otpless.com https://*.pickrr.com https://www.googletagmanager.com https://connect.facebook.net https://*.facebook.net https://*.facebook.com https://staticxx.facebook.com https://cdn.jsdelivr.net https://www.youtube.com https://www.youtube-nocookie.com https://player.vimeo.com https://www.clarity.ms https://*.clarity.ms https://bzrcdn.openai.com https://apis.google.com https://www.gstatic.com https://www.instagram.com https://*.instagram.com https://*.cdninstagram.com",
            "worker-src 'self' blob: https://cdn.jsdelivr.net",
            "frame-src 'self' blob: https://checkout.razorpay.com https://*.razorpay.com https://checkout-ui.shiprocket.com https://customcheckoutfastrr.netlify.app https://*.shiprocket.com https://*.shiprocket.in https://*.fastrr.com https://*.pickrr.com https://cred.club https://*.cred.club https://otpless.com https://*.otpless.com https://*.pickrr.com https://www.googletagmanager.com https://staticxx.facebook.com https://www.youtube.com https://www.youtube-nocookie.com https://player.vimeo.com https://www.google.com https://*.google.com https://www.instagram.com https://*.instagram.com",
            "connect-src 'self' https://api.razorpay.com https://checkout.razorpay.com https://checkout-api.shiprocket.com https://fastrr-api-dev.pickrr.com https://checkout-ui.shiprocket.com https://customcheckoutfastrr.netlify.app https://*.shiprocket.com https://*.shiprocket.in https://*.fastrr.com https://*.pickrr.com https://cred.club https://*.cred.club https://otpless.com https://*.otpless.com https://www.googletagmanager.com https://connect.facebook.net https://graph.facebook.com https://*.facebook.com https://*.facebook.net https://*.conversionsapigateway.com https://*.on.aws https://*.google-analytics.com https://api.postalpincode.in https://www.clarity.ms https://*.clarity.ms https://apis.google.com https://www.google.com https://*.google.com https://www.gstatic.com https://api.openai.com https://*.openai.com https://fcm.googleapis.com https://*.push.apple.com https://*.notify.windows.com https://updates.push.services.mozilla.com https://www.instagram.com https://*.instagram.com",
        ]));

        // HSTS when on production or when connection is secure HTTPS
        if (app()->environment('production') || $request->isSecure() || $request->header('X-Forwarded-Proto') === 'https') {
            $response->headers->set('Strict-Transport-Security', 'max-age=31536000; includeSubDomains; preload');
        }

        return $response;
    }
}
