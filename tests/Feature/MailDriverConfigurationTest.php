<?php

namespace Tests\Feature;

use Illuminate\Mail\Transport\ResendTransport;
use Illuminate\Mail\Transport\SesTransport;
use Symfony\Component\Mailer\Bridge\Postmark\Transport\PostmarkApiTransport;
use Tests\TestCase;

/**
 * Regression guard for the M3 audit finding: config/mail.php listed
 * ses/postmark/resend as supported mailers, but the actual transport
 * packages weren't installed — switching MAIL_MAILER to any of them would
 * have thrown a "class not found" error at the first email send. These
 * tests fail loudly if that ever happens again (e.g. someone runs
 * `composer remove` on one of these by mistake).
 */
class MailDriverConfigurationTest extends TestCase
{
    public function test_ses_mailer_transport_resolves(): void
    {
        $transport = app('mail.manager')->mailer('ses')->getSymfonyTransport();

        $this->assertInstanceOf(SesTransport::class, $transport);
    }

    public function test_postmark_mailer_transport_resolves_once_credentials_are_set(): void
    {
        config(['services.postmark.key' => 'test-token']);

        $transport = app('mail.manager')->mailer('postmark')->getSymfonyTransport();

        $this->assertInstanceOf(PostmarkApiTransport::class, $transport);
    }

    public function test_resend_mailer_transport_resolves_once_credentials_are_set(): void
    {
        config(['services.resend.key' => 'test-key']);

        $transport = app('mail.manager')->mailer('resend')->getSymfonyTransport();

        $this->assertInstanceOf(ResendTransport::class, $transport);
    }

    /** Brevo has no dedicated transport — it's just SMTP with a Brevo host, already supported without any extra package. */
    public function test_smtp_mailer_still_works_unaffected(): void
    {
        $transport = app('mail.manager')->mailer('smtp')->getSymfonyTransport();

        $this->assertInstanceOf(\Symfony\Component\Mailer\Transport\Smtp\EsmtpTransport::class, $transport);
    }
}
