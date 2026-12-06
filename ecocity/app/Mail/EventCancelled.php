<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

class EventCancelled extends Mailable implements ShouldQueue
{
    use Queueable;

    public function __construct(public string $name, public string $eventTitle, public string $reason) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: "EcoCity: мероприятие «{$this->eventTitle}» отменено");
    }

    public function content(): Content
    {
        return new Content(view: 'mail.event-cancelled');
    }
}
