<?php

namespace App\Mail;

use App\Models\LegalizationRequest;
use App\Services\PrivateFiles;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Attachment;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/** Aviso à administração: novo pedido de legalização pelo site (com os anexos do cliente). */
class LegalizationRequestMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public LegalizationRequest $pedido)
    {
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            replyTo: [new Address($this->pedido->email, $this->pedido->name)],
            subject: "Novo pedido de legalização"
                .($this->pedido->servicePlanLabel() ? " ({$this->pedido->servicePlanLabel()})" : '')
                ." — {$this->pedido->brand} {$this->pedido->model} ({$this->pedido->reference})",
        );
    }

    public function content(): Content
    {
        return new Content(view: 'emails.legalization_request');
    }

    public function attachments(): array
    {
        $anexos = [];
        foreach ((array) $this->pedido->documents as $path) {
            if ($absoluto = PrivateFiles::caminhoAbsoluto($path)) {
                $anexos[] = Attachment::fromPath($absoluto);
            }
        }

        return $anexos;
    }
}
