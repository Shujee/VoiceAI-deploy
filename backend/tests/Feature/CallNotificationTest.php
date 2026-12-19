<?php

namespace Tests\Feature;

use App\Http\Middleware\VerifyRuntimeApiKey;
use App\Jobs\SendCallNotification;
use App\Mail\CallReceived;
use App\Models\Business;
use App\Models\CallLog;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class CallNotificationTest extends TestCase
{
    use RefreshDatabase;

    private function postCall(?string $email, array $details = []): void
    {
        Business::create(['name' => 'Acme & Sons', 'slug' => 'acme', 'status' => 'active', 'notification_email' => $email]);

        $this->withoutMiddleware(VerifyRuntimeApiKey::class)
            ->postJson('/api/call-logs', ['business_slug' => 'acme', 'livekit_room' => 'r1'] + $details)
            ->assertCreated();
    }

    public function test_emails_every_address_when_details_were_collected(): void
    {
        Mail::fake();
        $this->postCall('a@example.com, b@example.com', ['caller_name' => 'Jo', 'message' => 'Wants a quote']);

        Mail::assertSent(CallReceived::class, 1);
        Mail::assertSent(CallReceived::class, fn ($m) => $m->hasTo('a@example.com') && $m->hasTo('b@example.com'));
    }

    public function test_sends_nothing_for_a_hang_up(): void
    {
        Mail::fake();
        $this->postCall('a@example.com', ['caller_number' => '+441582000000']);
        Mail::assertNothingSent();
    }

    public function test_sends_nothing_without_an_address(): void
    {
        Mail::fake();
        $this->postCall(null, ['caller_name' => 'Jo']);
        Mail::assertNothingSent();
    }

    public function test_email_escapes_caller_text_and_shows_uk_time(): void
    {
        $this->postCall(null, ['caller_name' => '<b>Jo</b>', 'message' => '<script>x</script>', 'started_at' => '2026-07-01T12:00:00Z']);
        $mail = new CallReceived(CallLog::first());

        $mail->assertDontSeeInHtml('<script>', false);
        $mail->assertSeeInHtml('Acme &amp; Sons', false);
        $mail->assertSeeInHtml('13:00');
        $mail->assertSeeInText('Acme & Sons');
    }

    public function test_dashboard_rejects_a_bad_address_and_public_lookup_hides_it(): void
    {
        $business = Business::create(['name' => 'Acme', 'slug' => 'acme', 'status' => 'active']);
        $this->actingAs(User::factory()->create());

        $this->putJson("/api/businesses/{$business->id}", ['notification_email' => 'a@example.com, nope'])->assertUnprocessable();
        $this->putJson("/api/businesses/{$business->id}", ['notification_email' => 'a@example.com'])->assertOk();
        $this->getJson('/api/businesses/acme')->assertOk()->assertJsonMissingPath('notification_email');
    }

    public function test_missing_call_log_is_ignored(): void
    {
        Mail::fake();
        SendCallNotification::dispatchSync(999);
        Mail::assertNothingSent();
    }
}
