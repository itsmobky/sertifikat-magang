<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class EmailOtpMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public string $code, public string $purpose = 'login') {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: $this->purpose === 'reset' ? 'Kode reset kata sandi Sertika' : 'Kode OTP login Sertika',
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'mail.otp',
            with: ['code' => $this->code, 'purpose' => $this->purpose],
        );
    }
}
