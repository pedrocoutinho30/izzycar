<?php

namespace App\Mail;

use App\Models\Proposal;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

/**
 * Enviado ao cliente quando uma cotação passa para o estado "Enviado" (com o link de acesso).
 * Nunca vai ao angariador: o link permite aceitar a cotação.
 */
class ProposalSentMail extends Mailable
{
    use Queueable, SerializesModels;

    public Proposal $proposal;
    public string $url;

    public function __construct(Proposal $proposal, string $url)
    {
        $this->proposal = $proposal;
        $this->url = $url;
    }

    public function build()
    {
        return $this->subject('A sua cotação Izzycar está pronta')
            ->view('emails.proposal_sent', [
                'proposal' => $this->proposal,
                'url' => $this->url,
            ]);
    }
}
