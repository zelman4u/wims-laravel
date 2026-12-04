<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class RecordActivityMail extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public $tries = 3;
    public $backoff = 60;

    public function __construct(
        public string $recipientName,
        public string $module,
        public string $activity,
        public array $details,
    ) {
        $this->afterCommit();
    }

    public function build(): static
    {
        return $this->subject('WIMS · '.$this->module.' · '.$this->activity.' · '.$this->details['Document number'])
            ->view('emails.record-activity');
    }
}
