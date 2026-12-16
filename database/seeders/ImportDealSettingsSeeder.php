<?php

namespace Database\Seeders;

use App\Models\Setting;
use Illuminate\Database\Seeder;

/**
 * Cria as definições das Oportunidades de Importação para poderem ser editadas em Configurações.
 * Idempotente (não altera as que já existem). Sem as linhas, o código usa os mesmos valores por omissão.
 * Os custos padrão ficam vazios: os valores comerciais definem-se no backoffice.
 */
class ImportDealSettingsSeeder extends Seeder
{
    public const SETTINGS = [
        ['import_deals_enabled', 'Oportunidades de Importação: ativar', 'boolean', '1'],
        ['import_deals_menu', 'Oportunidades de Importação: mostrar no menu', 'boolean', '0'],
        ['import_deals_home', 'Oportunidades de Importação: mostrar na homepage', 'boolean', '0'],
        ['import_deals_home_max', 'Oportunidades de Importação: máximo na homepage', 'number', '3'],
        ['import_deals_validity_days', 'Oportunidades de Importação: validade padrão (dias)', 'number', '30'],
        ['import_deals_show_reference', 'Oportunidades de Importação: mostrar preço de referência', 'boolean', '1'],
        ['import_deals_show_percent', 'Oportunidades de Importação: mostrar poupança percentual', 'boolean', '1'],
        ['import_deals_default_template', 'Oportunidades de Importação: template padrão do Marketing Studio', 'text', 'oportunidade'],
        ['import_deals_default_transport', 'Oportunidades de Importação: transporte padrão (€)', 'number', ''],
        ['import_deals_default_inspection', 'Oportunidades de Importação: inspeção padrão (€)', 'number', ''],
        ['import_deals_default_legalization', 'Oportunidades de Importação: legalização padrão (€)', 'number', ''],
        ['import_deals_default_registration', 'Oportunidades de Importação: registo automóvel padrão (€)', 'number', ''],
        ['import_deals_default_fees', 'Oportunidades de Importação: honorários Izzycar padrão (€)', 'number', ''],
    ];

    public function run(): void
    {
        foreach (self::SETTINGS as [$label, $title, $type, $value]) {
            Setting::firstOrCreate(['label' => $label], ['title' => $title, 'type' => $type, 'value' => $value]);
        }
    }
}
