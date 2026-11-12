<?php
declare(strict_types=1);

namespace Dengue;

/** Validación de la entrada del formulario por lista blanca (RNF-05, RF-02 a RF-04). */
final class Entrada
{
    public const DIAS    = ['1-2', '3-7', '8+'];
    public const SIGNOS  = ['A1', 'A2', 'A3', 'A4', 'G1', 'G2', 'G3'];
    /** Orden de los 8 bits de la matriz de casos. */
    public const BITS    = ['A1', 'A2', 'A3', 'A4', 'G1', 'G2', 'G3', 'R'];

    /**
     * @param array<string,mixed> $post
     * @return array{errores:array<string,string>,datos:?array{dias_fiebre:string,riesgo:bool,presentes:array<string,bool>}}
     */
    public static function validar(array $post): array
    {
        $errores = [];

        $dias = $post['dias_fiebre'] ?? null;
        if (!is_string($dias) || !in_array($dias, self::DIAS, true)) {
            $errores['dias_fiebre'] = 'Indique cuántos días lleva con fiebre.';
        }

        $riesgo = $post['riesgo'] ?? null;
        if (!is_string($riesgo) || !in_array($riesgo, ['si', 'no'], true)) {
            $errores['riesgo'] = 'Responda si hay una condición de riesgo.';
        }

        $presentes = [];
        foreach (self::SIGNOS as $codigo) {
            $v = $post[$codigo] ?? null;
            if (!is_string($v) || !in_array($v, ['si', 'no'], true)) {
                $errores[$codigo] = 'Responda sí o no.';
            } else {
                $presentes[$codigo] = $v === 'si';
            }
        }

        if ($errores) {
            return ['errores' => $errores, 'datos' => null];
        }
        return ['errores' => [], 'datos' => [
            'dias_fiebre' => $dias,
            'riesgo'      => $riesgo === 'si',
            'presentes'   => $presentes,
        ]];
    }

    /** Convierte una cadena de 8 bits (A1..G3,R) en datos de entrada. */
    public static function desdeBits(string $bits): array
    {
        $presentes = [];
        foreach (self::SIGNOS as $i => $codigo) {
            $presentes[$codigo] = $bits[$i] === '1';
        }
        return ['presentes' => $presentes, 'riesgo' => $bits[7] === '1'];
    }
}
