<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/** Mensal, para a administração: que comissões pagar a que parceiro. */
class MonthlyCommissionPaymentsMail extends Mailable
{
    use Queueable;

    /** @param Collection<int, array> $grupos ver MonthlyCommissionReport::grupos() */
    public function __construct(public Collection $grupos, public Carbon $mes)
    {
    }

    public function envelope(): Envelope
    {
        $total = number_format($this->grupos->sum('total'), 2, ',', '.');

        return new Envelope(subject: 'Comissões a pagar — ' . $this->mes->copy()->locale('pt')->translatedFormat('F \d\e Y') . " ({$this->grupos->count()} parceiro(s), {$total} €)");
    }

    public function content(): Content
    {
        return new Content(view: 'emails.monthly-commission-payments');
    }
}
