<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Attachment;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class SkuHistoryReport extends Mailable
{
    use Queueable, SerializesModels;

    public string $dateFrom;
    public string $dateUntil;
    public string $csvContent;
    public string $filename;

    /**
     * Create a new message instance.
     */
    public function __construct(string $dateFrom, string $dateUntil, string $csvContent, string $filename)
    {
        $this->dateFrom = $dateFrom;
        $this->dateUntil = $dateUntil;
        $this->csvContent = $csvContent;
        $this->filename = $filename;
    }

    /**
     * Get the message envelope.
     */
    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'COGS Check History Report - ' . \Carbon\Carbon::parse($this->dateFrom)->format('d M Y') . ' to ' . \Carbon\Carbon::parse($this->dateUntil)->format('d M Y'),
        );
    }

    /**
     * Get the message content definition.
     */
    public function content(): Content
    {
        return new Content(
            view: 'emails.sku-history-report',
            with: [
                'dateFrom' => $this->dateFrom,
                'dateUntil' => $this->dateUntil,
            ],
        );
    }

    /**
     * Get the attachments for the message.
     *
     * @return array<int, \Illuminate\Mail\Mailables\Attachment>
     */
    public function attachments(): array
    {
        return [
            Attachment::fromData(fn () => $this->csvContent, $this->filename)
                ->withMime('text/csv'),
        ];
    }
}
