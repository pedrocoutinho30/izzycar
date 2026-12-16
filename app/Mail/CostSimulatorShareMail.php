<?php

namespace App\Mail;

use App\Models\CostSimulator;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Attachment;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/** Simulação enviada a pedido do visitante (resumo + PDF em anexo). Não implica pedido de contacto. */
class CostSimulatorShareMail extends Mailable
{
    public function __construct(
        public CostSimulator $simulation,
        public array $breakdown,
        public string $resultUrl,
        public string $pdf,
        public string $vehicle = '',
    ) {
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            from: new Address('geral@izzycar.pt', 'Izzycar - Importação Automóvel'),
            subject: 'A sua Simulação de Custos de Importação',
        );
    }

    public function content(): Content
    {
        return new Content(view: 'emails.cost_simulator_share', with: [
            'eur' => fn ($v) => number_format((float) $v, 2, ',', '.')."\u{00A0}€",
        ]);
    }

    public function attachments(): array
    {
        return [
            Attachment::fromData(fn () => $this->pdf, 'simulacao-custos-importacao-'.$this->simulation->created_at->format('Ymd').'.pdf')
                ->withMime('application/pdf'),
        ];
    }
}
