<?php

namespace App\Mail;

use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

class OtpMail extends Mailable
{
    public function __construct(public string $kode, public int $menit) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: '[TAWNA] Kode masuk');
    }

    public function content(): Content
    {
        return new Content(text: 'mail.otp');
    }
}
