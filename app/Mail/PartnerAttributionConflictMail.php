<?php

namespace App\Mail;

use App\Models\Client;
use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Support\Carbon;

/** Aviso à administração: um parceiro submeteu um cliente que ainda pertence a outro parceiro. */
class PartnerAttributionConflictMail extends Mailable
{
    use Queueable;

    public function __construct(
        public Client $cliente,
        public User $parceiroPedido,
        public User $parceiroAtual,
        public ?Carbon $expiraEm = null,
    ) {
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: "Conflito de parceiros — {$this->cliente->name}");
    }

    public function content(): Content
    {
        return new Content(view: 'emails.partner-attribution-conflict');
    }
}
