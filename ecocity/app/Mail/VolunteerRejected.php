<?php

namespace App\Mail;

use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

class VolunteerRejected extends Mailable
{
    public function __construct(public string $name, public string $reason) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'EcoCity: решение по вашей заявке');
    }

    public function content(): Content
    {
        return new Content(view: 'mail.volunteer-rejected');
    }
}
