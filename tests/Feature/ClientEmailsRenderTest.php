<?php

namespace Tests\Feature;

use App\Models\Setting;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Tests\RefreshesDatabaseWithoutMysqlOnlyMigrations;
use Tests\TestCase;

/**
 * Os emails para clientes partilham o layout emails.layouts.izzy: têm de renderizar sem erros Blade,
 * manter os links de negócio e ter o rodapé com contactos das definições.
 * Com a variável de ambiente EMAIL_PREVIEW_DIR escreve cada HTML nessa pasta (para ver no browser).
 */
class ClientEmailsRenderTest extends TestCase
{
    use RefreshesDatabaseWithoutMysqlOnlyMigrations;

    protected function setUp(): void
    {
        parent::setUp();
        Cache::flush();
        Setting::create(['title' => 'phone', 'label' => 'phone', 'value' => '+351 910 000 000']);
        Setting::create(['title' => 'email', 'label' => 'email', 'value' => 'ola@izzycar.test']);
        Setting::create(['title' => 'address', 'label' => 'address', 'value' => 'Rua Exemplo 1, Porto']);
        Setting::flushCache();
    }

    private function emit(string $name, string $html): void
    {
        if ($dir = getenv('EMAIL_PREVIEW_DIR')) {
            @mkdir($dir, 0777, true);
            file_put_contents("$dir/$name.html", $html);
        }
    }

    private function check(string $name, string $view, array $data, array $contains): void
    {
        $html = view($view, $data)->render();
        $this->emit($name, $html);

        $this->assertStringContainsString('ola@izzycar.test', $html, "$name: rodapé sem email das definições");
        $this->assertStringContainsString('tel:+351910000000', $html, "$name: rodapé sem telefone");
        $this->assertStringContainsString('Rua Exemplo 1, Porto', $html, "$name: rodapé sem morada");
        $this->assertStringContainsString('alt="Izzycar"', $html);
        $this->assertStringNotContainsString('linear-gradient', $html);
        foreach ($contains as $needle) {
            $this->assertStringContainsString($needle, $html, "$name: falta «{$needle}»");
        }
    }

    public function test_emails_de_cotacao_e_processo(): void
    {
        $proposal = (object) ['brand' => 'BMW', 'model' => 'Série 3', 'version' => '320d', 'client' => (object) ['name' => 'Ana Cliente']];

        foreach ([false, true] as $ang) {
            $this->check('proposal_sent_'.($ang ? 'angariador' : 'cliente'), 'emails.proposal_sent', [
                'proposal' => $proposal, 'url' => 'https://izzycar.pt/cotacao/abc', 'forAngariador' => $ang, 'followupDays' => 5,
            ], ['https://izzycar.pt/cotacao/abc', 'Ver Cotação', 'Série 3', $ang ? 'Dentro de' : 'Olá']);

            $this->check('proposal_accepted_'.($ang ? 'angariador' : 'cliente'), 'emails.proposal_accepted', [
                'forAngariador' => $ang, 'tracking_url' => 'https://izzycar.pt/acompanhar/xyz',
                'data' => ['client_name' => 'Ana Cliente', 'brand' => 'BMW', 'model' => 'Série 3', 'version' => '320d', 'car_image' => null],
            ], ['https://izzycar.pt/acompanhar/xyz', 'Acompanhar o Processo', $ang ? 'Boas notícias' : 'Assine o contrato']);
        }

        $converted = new class {
            public $brand = 'BMW';
            public $modelCar = 'Série 3';
            public $version = '320d';
            public $tracking_code = 'TRK1';
            public function trackingUrl() { return 'https://izzycar.pt/acompanhar/TRK1'; }
        };
        $this->check('proposal_status_updated', 'emails.proposal_status_updated', [
            'client_name' => 'Ana', 'newStatus' => 'Matriculação', 'oldStatus' => 'ISV', 'matricula' => '00-AA-00', 'convertedProposal' => $converted,
        ], ['https://izzycar.pt/acompanhar/TRK1', '00-AA-00', 'Matriculação']);
    }

    public function test_emails_de_formularios_simulador_e_financiamento(): void
    {
        $proposal = (object) ['brand' => 'Audi', 'model' => 'A4', 'version' => null, 'fuel' => 'Diesel', 'budget' => 30000,
            'estimated_purchase_date' => '1_3_meses', 'buyer_type' => 'particular', 'payment_type' => 'financiamento'];
        $this->check('import_form_confirmation', 'emails.import_form_confirmation', [
            'client' => (object) ['name' => 'Rui'], 'proposal' => $proposal,
        ], ['Audi A4', 'até 30.000 €', '1 a 3 meses', 'Financiamento', '24 horas úteis']);

        $sim = (object) ['brand' => 'Audi', 'model' => 'A4', 'car_value' => 20000, 'isv_cost' => 3000.5, 'commission_cost' => 1, 'inspection_commission_cost' => 1,
            'transport' => 1, 'ipo_cost' => 1, 'imt_cost' => 1, 'registration_cost' => 1, 'plates_cost' => 1, 'total_cost' => 24000];
        $this->check('cost_simulator_result', 'emails.cost_simulator_result', [
            'simulation' => $sim, 'clientName' => 'Rui', 'resultUrl' => 'https://izzycar.pt/simulador/res/1',
        ], ['https://izzycar.pt/simulador/res/1', '3.000,50 €', '24.000,00 €', 'Preço Chave na Mão']);

        $this->check('legalization_tracking', 'emails.legalization_tracking', [
            'legalization' => (object) ['marca' => 'Seat', 'modelo' => 'Leon'], 'clientName' => 'Rui', 'trackingUrl' => 'https://izzycar.pt/legalizacao/t/1',
        ], ['https://izzycar.pt/legalizacao/t/1', 'Seat Leon']);

        $this->check('financing_documents', 'emails.financing_documents', ['client' => (object) ['name' => 'Rui']], ['xFin', 'RGPD']);
    }

    public function test_emails_de_conta_e_newsletters(): void
    {
        $this->check('set_password', 'emails.set_password', ['user' => (object) ['name' => 'Gestor'], 'url' => 'https://izzycar.pt/definir/tok'], ['https://izzycar.pt/definir/tok', 'válido durante 3 dias']);
        $this->check('newsletter-confirmation', 'emails.newsletter-confirmation', ['recipientName' => 'Rui', 'confirmUrl' => 'https://izzycar.pt/n/confirm?x=1'], ['https://izzycar.pt/n/confirm?x=1', 'Olá Rui']);

        $offers = [['image' => 'https://izzycar.pt/img/1.jpg', 'brand' => 'Mini', 'model' => 'Cooper', 'year' => 2022, 'kms' => '20.000', 'combustivel' => 'Gasolina',
            'price' => '25.000 €', 'savings' => '4.000 €', 'equipamentos' => 'GPS; Teto']];
        $this->check('newsletter', 'emails.newsletter', ['headline' => 'Ofertas do mês', 'intro' => 'Olá!', 'offers' => $offers, 'email' => 'rui@x.test'], ['Mini - Cooper', '4.000 €', 'newsletter/unsubscribe', 'Deixar de subscrever']);

        $this->check('newsletter-custos', 'emails.newsletter-custos-importacao', ['email' => 'rui@x.test'], ['Quanto paga mesmo', 'Mercedes EQS', 'formulario-importacao', 'newsletter/unsubscribe']);

        $newsletter = (object) ['offers' => new Collection([(object) ['is_active' => true, 'image' => 'x.jpg', 'brand' => 'Mini', 'model' => 'One', 'year' => 2021, 'kms' => 30000,
            'combustivel' => 'Gasolina', 'price' => 20000, 'savings' => 3000, 'equipamentos' => 'GPS;Teto']])];
        $this->check('newsletter-preview', 'emails.newsletter-preview', ['newsletter' => $newsletter, 'previewClient' => ['email' => 'rui@x.test']], ['Mini One', '20.000€', 'newsletter/unsubscribe', 'Recomendações do mês']);
    }
}
