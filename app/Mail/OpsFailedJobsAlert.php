<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class OpsFailedJobsAlert extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public readonly int $failedJobCount,
        public readonly string $detectedAt,
    ) {}

    public function build(): Mailable
    {
        return $this->subject('Peringatan: '.$this->failedJobCount.' failed queue job')
            ->view('emails.ops.failed-jobs-alert')
            ->with([
                'failedJobCount' => $this->failedJobCount,
                'detectedAt' => $this->detectedAt,
            ]);
    }
}
