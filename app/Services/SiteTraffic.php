<?php

namespace App\Services;

use App\Enums\StatisticsEventType;
use App\Models\SiteStatistic;
use Illuminate\Http\Request;
use Throwable;

class SiteTraffic
{
    public static function record(Request $request, ?string $form = null): void
    {
        if ($request->user() || $request->header('DNT') === '1' || ! app(SettingsService::class)->get('traffic_enabled', true)) {
            return;
        }

        try {
            $agent = $request->userAgent() ?? '';
            if (preg_match('/bot\b|spider|crawler|slurp|preview/i', $agent)) {
                return;
            }
            $host = parse_url($request->headers->get('referer', ''), PHP_URL_HOST);
            $device = match (true) {
                (bool) preg_match('/tablet|ipad/i', $agent) => 'tablet',
                (bool) preg_match('/mobile|android|iphone/i', $agent) => 'mobile',
                default => 'desktop',
            };
            $path = '/'.ltrim($request->path(), '/');
            if ($form === null) {
                $request->session()->put('site_page', $path);
            }
            SiteStatistic::create([
                'event_type' => $form ? StatisticsEventType::FORM_SUBMIT : StatisticsEventType::PAGE_VIEW,
                'page_url' => mb_substr($form ? $request->session()->get('site_page', $path) : $path, 0, 490),
                'session_id' => hash_hmac('sha256', $request->session()->getId(), config('app.key')),
                'device_type' => $device,
                'referrer' => $host && $host !== $request->getHost() ? mb_substr($host, 0, 250) : null,
                'metadata' => $form ? ['form_type' => $form] : null,
            ]);
        } catch (Throwable $exception) {
            report($exception);
        }
    }
}
