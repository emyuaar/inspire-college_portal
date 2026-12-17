<?php

namespace Tests\Feature;

use App\Providers\DemoModeServiceProvider;
use App\Support\DemoMode;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/** Demo partner portal (17 Dec 2026): nothing can leave a demo install, and demo commands never touch other databases. */
class DemoModeTest extends TestCase
{
    public function test_demo_commands_refuse_when_demo_mode_is_off(): void
    {
        config(['demo.enabled' => false]);

        $this->artisan('demo:build', ['--force' => true])->expectsOutputToContain('Demo mode is off')->assertExitCode(1);
        $this->artisan('demo:seed')->expectsOutputToContain('Demo mode is off')->assertExitCode(1);
    }

    public function test_demo_commands_refuse_databases_without_demo_in_their_name(): void
    {
        config(['demo.enabled' => true]);

        $this->expectExceptionMessage('is not a demo database');
        DemoMode::assertSafe();
    }

    public function test_demo_mode_turns_every_mailer_into_the_log_and_blocks_outside_calls(): void
    {
        config(['demo.enabled' => true, 'services.ms.client_secret' => 'secret', 'services.stripe.secret' => 'sk_live_x']);
        (new DemoModeServiceProvider($this->app))->boot();

        foreach (config('mail.mailers') as $name => $mailer) {
            $this->assertSame('log', $mailer['transport'], "mailer {$name}");
        }
        $this->assertSame('log', config('mail.default'));
        $this->assertNull(config('services.ms.client_secret'));
        $this->assertNull(config('services.stripe.secret'));

        $response = Http::post('https://graph.microsoft.com/v1.0/users/admissions@inspirecollegeoflearning.com/sendMail', ['x' => 1]);
        $this->assertSame(503, $response->status());
        Http::assertSent(fn ($request) => str_contains($request->url(), 'graph.microsoft.com'));
    }
}
