<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

/** Email for the approval workflow (new submission / approved / sent back). */
class ApprovalNotification extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    /** Retries if the mail server is briefly unavailable (queued; sent by the queue worker). */
    public $tries = 3;
    public $backoff = 60;

    public string $heading;
    public array $lines;
    public string $actionText;
    public string $actionUrl;

    public function __construct(string $subject, string $heading, array $lines, string $actionText, string $actionUrl)
    {
        $this->subject = $subject;
        $this->heading = $heading;
        $this->lines = $lines;
        $this->actionText = $actionText;
        $this->actionUrl = $actionUrl;
    }

    public function build()
    {
        return $this->subject($this->subject)->view('emails.approval');
    }
}
