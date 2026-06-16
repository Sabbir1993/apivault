<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class MonitorDownAlert extends Mailable
{
    use Queueable, SerializesModels;

    public $payload;

    public function __construct($payload)
    {
        $this->payload = $payload;
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: '🚨 API Monitor Down: ' . ($this->payload['monitor'] ?? 'Unknown Monitor'),
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.monitor_alert',
        );
    }

    public function attachments(): array
    {
        return [];
    }
}
