<?php

namespace App\Providers;

use App\Support\DemoMode;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

/**
 * Demo partner portal (17 Dec 2026): when DEMO_MODE is on nothing can leave this install.
 *  - every mailer (smtp, microsoft-graph, ...) is turned into the log mailer, so no email is ever sent;
 *  - every HTTP call through Laravel's client (Microsoft Graph mail and accounts, SharePoint) gets a fake
 *    "switched off" reply and is written to the log instead of going out;
 *  - Stripe and Microsoft keys are blanked and jobs run straight away (no queue worker needed).
 */
class DemoModeServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        if (! DemoMode::on()) {
            return;
        }

        $mailers = [];
        foreach (array_keys((array) config('mail.mailers', [])) as $name) {
            $mailers[$name] = ['transport' => 'log', 'channel' => null];
        }
        $mailers['log'] = ['transport' => 'log', 'channel' => null];

        config([
            'mail.default' => 'log',
            'mail.mailers' => $mailers,
            'queue.default' => 'sync',
            'services.stripe.key' => null,
            'services.stripe.secret' => null,
            'services.stripe.webhook_secret' => null,
            'services.ms.tenant_id' => null,
            'services.ms.client_id' => null,
            'services.ms.client_secret' => null,
            'services.sharepoint.site_hostname' => null,
            'logging.channels.single.path' => storage_path('logs/demo.log'),
            'logging.channels.daily.path' => storage_path('logs/demo.log'),
        ]);

        Http::fake(function ($request) {
            Log::info('DEMO: outside call blocked', ['method' => $request->method(), 'url' => $request->url()]);

            return Http::response(['error' => 'Outside calls are switched off in the demo portal.'], 503);
        });

        View::share('demoMode', true);
    }
}
