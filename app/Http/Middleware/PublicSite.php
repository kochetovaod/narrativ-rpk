<?php

namespace App\Http\Middleware;

use App\Services\SettingsService;
use App\Services\SiteTraffic;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class PublicSite
{
    public function handle(Request $request, Closure $next): Response
    {
        $settings = app(SettingsService::class);
        $closed = $settings->get('maintenance_mode');
        $user = $request->user(config('platform.guard'));
        $admin = $user?->hasAccess('platform.index');
        $viewer = (int) $settings->get('maintenance_user_id');

        if ($closed && (! $admin || ($viewer && $viewer !== (int) $user->getKey()))) {
            $message = $settings->get('maintenance_message') ?: ui_text('Ведутся ремонтные работы');
            $headers = ['Cache-Control' => 'private, no-store', 'Retry-After' => '3600'];

            return $request->expectsJson()
                ? response()->json(['message' => $message], 503, $headers)
                : response()->view('pages.maintenance', compact('message'), 503, $headers);
        }

        $response = $next($request);
        if ($closed) {
            $response->headers->set('Cache-Control', 'private, no-store');
        }
        if (! $admin && $request->isMethod('GET') && $response->isSuccessful() && ! $request->prefetch()) {
            SiteTraffic::record($request);
        }

        return $response;
    }
}
