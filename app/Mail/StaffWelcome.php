<?php

namespace App\Mail;

use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

/**
 * Sent when someone gets a portal (staff) account or a portal role is added to
 * their existing app account. Contains a one-time "set your password" link.
 */
class StaffWelcome extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    /** Retries if the mail server is briefly unavailable (queued; sent by the queue worker). */
    public $tries = 3;
    public $backoff = 60;

    /** What each portal role can do, in plain words. */
    public const ROLE_DESCRIPTIONS = [
        'Super Admin'           => 'full access to the portal, including reports, push messages and user management',
        'Newsroom'              => 'create and edit news articles and categories (an approver reviews them before they go live)',
        'News Editor'           => 'review and approve news articles before they appear in the app',
        'Production'            => 'upload and edit TV programs (an approver reviews them before they go live)',
        'Programmes Approver'   => 'review and approve TV programs before they appear in the app',
        'Commercial Department' => 'manage adverts and view subscriptions and payments (an approver reviews adverts before they go live)',
        'Commercial Approver'   => 'review and approve adverts before they appear in the app, and view subscriptions and payments',
    ];

    public string $kicker = 'Welcome';
    public string $heading;
    public array $lines;
    public string $actionText = 'Set your password';
    public string $actionUrl;
    public ?string $footnote;

    public function __construct(User $user, string $role, string $setPasswordUrl, string $loginUrl, bool $existingAccount, int $linkHours)
    {
        $firstName = strtok(trim((string) $user->name), ' ') ?: 'there';
        $what = self::ROLE_DESCRIPTIONS[$role] ?? 'work in the portal';

        $this->subject = $existingAccount
            ? 'You now have access to the MBC App CMS'
            : 'Your MBC App CMS account';
        $this->heading = "Hi {$firstName}, welcome to the MBC App CMS";
        $this->actionUrl = $setPasswordUrl;

        $this->lines = [
            "You've been given the {$role} role, so you can {$what}.",
            $existingAccount
                ? "You can sign in with the email {$user->email} and the password you already use in the MBC Plus app, or set a new one below. Setting a new password changes it for the app as well."
                : "Your sign-in email is {$user->email}. Choose your password with the button below, then sign in at {$loginUrl}.",
        ];

        $this->footnote = "The link works once and expires in {$linkHours} hours. After that, use \"Forgot password\" on the sign-in page. "
            . "If you weren't expecting this email, you can ignore it.";
    }

    public function build()
    {
        return $this->subject($this->subject)->view('emails.approval');
    }
}
