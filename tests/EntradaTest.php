<?php
declare(strict_types=1);

namespace Dengue\Tests;

use Dengue\Entrada;
use PHPUnit\Framework\TestCase;

final class EntradaTest extends TestCase
{
    private function valida(): array
    {
        $p = ['dias_fiebre' => '3-7', 'riesgo' => 'no'];
        foreach (Entrada::SIGNOS as $s) {
            $p[$s] = 'no';
        }
        return $p;
    }

    public function testEntradaValidaSeAcepta(): void
    {
        $r = Entrada::validar($this->valida());
        $this->assertSame([], $r['errores']);
        $this->assertFalse($r['datos']['riesgo']);
    }

    public function testNoSeAvanzaSinResponder(): void   // RF-02, RF-03, RF-04
    {
        foreach (array_merge(['dias_fiebre', 'riesgo'], Entrada::SIGNOS) as $campo) {
            $p = $this->valida();
            unset($p[$campo]);
            $r = Entrada::validar($p);
            $this->assertArrayHasKey($campo, $r['errores'], "Debe exigir $campo");
            $this->assertNull($r['datos']);
        }
    }

    public function testCP08EntradaMaliciosaSeRechaza(): void
    {
        $p = $this->valida();
        $p['dias_fiebre'] = "1-2'; DROP TABLE evaluacion;--";
        $p['A1'] = '<script>alert(1)</script>';
        $r = Entrada::validar($p);
        $this->assertArrayHasKey('dias_fiebre', $r['errores']);
        $this->assertArrayHasKey('A1', $r['errores']);
    }

    public function testValoresEnFormaDeArregloSeRechazan(): void
    {
        $p = $this->valida();
        $p['A2'] = ['si'];
        $this->assertArrayHasKey('A2', Entrada::validar($p)['errores']);
    }

    public function testDesdeBits(): void
    {
        $d = Entrada::desdeBits('10000011');
        $this->assertTrue($d['presentes']['A1']);
        $this->assertTrue($d['presentes']['G3']);
        $this->assertTrue($d['riesgo']);
        $this->assertFalse($d['presentes']['A2']);
    }
}
