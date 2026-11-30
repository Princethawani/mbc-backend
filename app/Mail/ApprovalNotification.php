<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

/** Email for the approval workflow (new submission / approved / sent back). */
class ApprovalNotification extends Mailable
{
    use Queueable, SerializesModels;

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
