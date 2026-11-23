<?php

namespace Tests\Unit;

use App\Support\Locale;
use Illuminate\Http\Request;
use Tests\TestCase;

class IzLocaleTest extends TestCase
{
    private function norm(string $s): string
    {
        return preg_replace('/[\s\x{00A0}\x{202F}]+/u', ' ', $s);
    }

    public function test_iz_money_formata_em_pt_pt(): void
    {
        $this->assertSame('18 500 €', $this->norm(iz_money(18500)));
    }

    public function test_iz_number_formata_em_pt_pt(): void
    {
        $this->assertMatchesRegularExpression('/^1\D?234,5$/u', iz_number(1234.5, 1));
    }

    public function test_iz_date_formata_em_pt_pt(): void
    {
        $out = iz_date('2026-11-23');
        $this->assertStringContainsStringIgnoringCase('nov', $out);
        $this->assertStringContainsString('2026', $out);
    }

    public function test_resolve_so_devolve_idiomas_ativos(): void
    {
        config(['locales.enabled' => ['pt']]);
        $req = Request::create('/', 'GET', [], [], [], ['HTTP_ACCEPT_LANGUAGE' => 'de']);
        $this->assertSame('pt', Locale::resolve($req));
        $this->assertFalse(Locale::isMultilingual());
    }

    public function test_iz_date_devolve_vazio_para_valores_nulos_ou_invalidos(): void
    {
        $this->assertSame('', iz_date(null));
        $this->assertSame('', iz_date(''));
        $this->assertSame('', iz_date('   '));
        $this->assertSame('', iz_date('not a date'));
        $this->assertNotSame('', iz_date('2026-11-23'));
    }
}
