<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class MailSender extends Mailable
{
    use Queueable, SerializesModels;

    public string $subjectLine;
    public string $salutation;
    public string $body;
    public string $viewTemplate;

   // public function __construct($subjectLine, $salutation, $body, $viewTemplate)
   // {
       // $this->subjectLine = $subjectLine;
       // $this->salutation = $salutation;
     //   $this->body = $body;
   //     $this->viewTemplate = $viewTemplate;
 //   }
public function __construct(string $subjectLine, string $salutation, string $body, string $viewTemplate = 'emails.pincode')
{
    $this->subjectLine = $subjectLine;
    $this->salutation = $salutation;
    $this->body = $body;
    $this->viewTemplate = trim($viewTemplate); // ensure no whitespace or misformat
}
public function build(){

return $this->subject($this->subjectLine)
            ->markdown($this->viewTemplate, [
                'salutation' => $this->salutation,
                'body' => $this->body,
            ]);
}
}
