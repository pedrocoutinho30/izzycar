<?php

namespace App\Console\Commands;

use App\Mail\MonthlyCommissionPaymentsMail;
use App\Services\MonthlyCommissionReport;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Mail;

class SendMonthlyCommissionPayments extends Command
{
    protected $signature = 'commissions:monthly-payments {--mes= : Mês dos processos concluídos (AAAA-MM); por omissão, o mês anterior}';
    protected $description = 'Envia à administração as comissões de parceiros a pagar (processos concluídos no mês anterior)';

    public function handle(MonthlyCommissionReport $relatorio): int
    {
        $mes = $this->option('mes')
            ? Carbon::createFromFormat('!Y-m', $this->option('mes'))
            : now()->subMonthNoOverflow()->startOfMonth();

        $grupos = $relatorio->grupos($mes);

        if ($grupos->isEmpty()) {
            $this->info('Sem comissões a pagar.');

            return Command::SUCCESS;
        }

        $adminEmail = config('mail.admin_address', env('MAIL_FROM_ADDRESS', 'geral@izzycar.pt'));
        Mail::to($adminEmail)->send(new MonthlyCommissionPaymentsMail($grupos, $mes));
        $this->info("Email enviado para {$adminEmail} com {$grupos->count()} parceiro(s).");

        return Command::SUCCESS;
    }
}
