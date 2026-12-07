<?php

namespace App\Mail;

use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/** Намеренно не ShouldQueue: пароль не должен попадать в таблицу jobs. */
class VolunteerApproved extends Mailable
{
    public function __construct(public string $name, public string $login, public string $temporaryPassword) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'EcoCity: ваша заявка одобрена');
    }

    public function content(): Content
    {
        return new Content(view: 'mail.volunteer-approved');
    }
}
