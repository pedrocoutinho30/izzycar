<?php

namespace App\Support;

use App\Services\Isv\IsvInput;
use App\Services\Isv\IsvResult;

/** Tabela HTML do detalhe do ISV (simulador do site e cost_simulators.isv_table). */
final class IsvTableRenderer
{
    public static function render(IsvInput $input, IsvResult $result): string
    {
        if ($result->breakdown === null) {
            return '';
        }

        $b = $result->breakdown;
        $f = static fn (float $v): string => number_format($v, 2, ',', '.') . ' €';
        $cilindrada = e(is_scalar($input->cilindrada) ? (string) $input->cilindrada : '');
        $co2 = e(is_scalar($input->co2) ? (string) $input->co2 : '');
        $faixa = e(is_scalar($b['age_bracket']) ? (string) $b['age_bracket'] : '');
        $taxa = $b['applicable_rate'] * 100;
        $reducao = $b['age_reduction_rate'] * 100;
        $reducaoParticulas = $b['particles_surcharge'] == 0 ? '-' : $reducao . '%';

        return "
        <table class='table table-bordered'>
            <tr><th colspan='3'>Tabela ISV aplicável: A</th></tr>
            <tr>
                <td>01. Componente cilindrada</td>
                <td>{$cilindrada} cc</td>
                <td>" . $f($b['engine_component']) . "</td>
            </tr>
            <tr>
                <td>02. Componente ambiental</td>
                <td>{$co2} g/km</td>
                <td>" . $f($b['environmental_component']) . "</td>
            </tr>
            <tr>
                <td>03. Taxa aplicável da tabela</td>
                <td>{$taxa}%</td>
                <td>" . $f($b['applicable_amount']) . "</td>
            </tr>
            <tr>
                <td>04a. Redução de Anos de Uso (Cilindrada) {$faixa}</td>
                <td>{$reducao}%</td>
                <td>" . $f($b['engine_reduction']) . "</td>
            </tr>
            <tr>
                <td>04b. Redução de Anos de Uso (Ambiental) {$faixa}</td>
                <td>{$reducao}%</td>
                <td>" . $f($b['environmental_reduction']) . "</td>
            </tr>
            <tr>
                <td>05. Agravamento Partículas</td>
                <td>-</td>
                <td>" . $f($b['particles_surcharge']) . "</td>
            </tr>
            <tr>
                <td>05a. Redução de Anos de Uso (Partículas) {$faixa}</td>
                <td>{$reducaoParticulas}</td>
                <td>" . $f($b['particles_reduction']) . "</td>
            </tr>
            <tr>
                <th colspan='2'>06. Total ISV</th>
                <th>" . $f($b['total']) . "</th>
            </tr>
        </table>
    ";
    }
}
