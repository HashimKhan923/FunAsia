<?php

namespace App\Modules\Trust\Services;

use App\Modules\Trust\Contracts\SmsSender;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * SMS drivers. `log` writes messages to the application log (local development);
 * `twilio` sends through Twilio's Messages API once TWILIO_* keys are set.
 */
final class Sms
{
    public static function driver(): SmsSender
    {
        $twilio = config('services.twilio');

        if (filled($twilio['sid'] ?? null) && filled($twilio['token'] ?? null) && filled($twilio['from'] ?? null)) {
            return new class($twilio['sid'], $twilio['token'], $twilio['from']) implements SmsSender
            {
                public function __construct(private string $sid, private string $token, private string $from) {}

                public function send(string $to, string $message): void
                {
                    Http::asForm()
                        ->withBasicAuth($this->sid, $this->token)
                        ->timeout(15)
                        ->post("https://api.twilio.com/2010-04-01/Accounts/{$this->sid}/Messages.json", [
                            'From' => $this->from,
                            'To' => $to,
                            'Body' => $message,
                        ])
                        ->throw();
                }
            };
        }

        return new class implements SmsSender
        {
            public function send(string $to, string $message): void
            {
                // Mask all but the last 4 digits so logs never hold a full number.
                Log::info('SMS (log driver)', ['to' => '•••'.substr($to, -4), 'message' => $message]);
            }
        };
    }
}
