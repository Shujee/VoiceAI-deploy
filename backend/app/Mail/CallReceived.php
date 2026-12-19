<?php

namespace App\Mail;

use App\Models\CallLog;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Support\Str;

// "New call" email to the business. Every value here came from a caller via
// the LLM, so the views must only ever print them escaped.
class CallReceived extends Mailable
{
    use Queueable;

    public function __construct(public CallLog $callLog)
    {
    }

    public function envelope(): Envelope
    {
        $from = $this->callLog->caller_name
            ?: $this->callLog->callback_number
            ?: $this->callLog->caller_number
            ?: 'unknown caller';

        return new Envelope(subject: 'New call from ' . Str::limit(Str::squish($from), 80));
    }

    public function content(): Content
    {
        $log = $this->callLog;

        return new Content(
            view: 'mail.call-received',
            text: 'mail.call-received-text',
            with: [
                'businessName' => $log->business->name,
                'details' => array_filter([
                    'Name' => $log->caller_name,
                    'Phone number given' => $log->callback_number,
                    'Called from' => $log->caller_number,
                    'Address' => $log->address,
                    'Postcode' => $log->postcode,
                    'Type of call' => $log->call_type ? Str::headline($log->call_type) : null,
                    // Stored in UTC; the businesses are all in the UK.
                    'Time of call' => $log->started_at?->timezone('Europe/London')->format('D j M Y, H:i'),
                ], 'filled'),
                // Not 'message': Laravel reserves that name in mail views.
                'summary' => $log->message,
            ],
        );
    }
}
