<?php

namespace App\Jobs;

use App\Mail\CallReceived;
use App\Models\CallLog;
use App\Support\EmailList;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

// Emails the business after a call. Queued so a slow or down mail server can
// never hold up the call-log save. Processed by the `queue` service in
// docker-compose.yml.
class SendCallNotification implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable;

    public int $tries = 5;

    /** @var int[] seconds between attempts - rides out a ~1 hour outage */
    public array $backoff = [60, 300, 900, 2700];

    public function __construct(public int $callLogId)
    {
    }

    public function handle(): void
    {
        $callLog = CallLog::with('business')->find($this->callLogId);

        if (! $callLog || ! self::hasDetails($callLog))
            return;

        $recipients = EmailList::parse($callLog->business?->notification_email);

        if (! $recipients)
            return;

        Mail::to($recipients)->send(new CallReceived($callLog));

        Log::info('[CallNotification] Sent', ['call_log_id' => $callLog->id, 'recipients' => count($recipients)]);
    }

    public function failed(?\Throwable $e): void
    {
        Log::error('[CallNotification] Gave up', ['call_log_id' => $this->callLogId, 'error' => $e?->getMessage()]);
    }

    // A hang-up leaves all of these empty - nothing worth emailing about.
    private static function hasDetails(CallLog $callLog): bool
    {
        foreach (['caller_name', 'callback_number', 'address', 'postcode', 'message'] as $field) {
            if (filled($callLog->$field))
                return true;
        }

        return false;
    }
}
