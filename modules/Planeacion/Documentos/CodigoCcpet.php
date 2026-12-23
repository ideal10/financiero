<?php

declare(strict_types=1);

namespace Modules\Planeacion\Documentos;

/**
 * Los códigos del catálogo de inversión como se muestran: "4103005" es
 * "41.03.005".
 */
final class CodigoCcpet
{
    private const array LARGOS = [2, 2, 3, 2];

    /** Un sector, programa, producto o indicador, según cuántos dígitos trae. */
    public static function conPuntos(string $codigo): string
    {
        $partes = [];
        $posicion = 0;
        foreach (self::LARGOS as $largo) {
            $partes[] = substr($codigo, $posicion, $largo);
            $posicion += $largo;
        }
        $partes[] = substr($codigo, $posicion);

        return implode('.', array_filter($partes, static fn (string $parte): bool => $parte !== ''));
    }
}
