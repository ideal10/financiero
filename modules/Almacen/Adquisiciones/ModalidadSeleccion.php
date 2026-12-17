<?php

declare(strict_types=1);

namespace Modules\Almacen\Adquisiciones;

/**
 * The printable name of a procurement method (`plan_modalidad_seleccion.nombre`),
 * which the table stores as SECOP-style codes such as CONTRATACION_DIRECTA.
 */
final class ModalidadSeleccion
{
    private const array LABELS = [
        'LICITACION' => 'Licitación pública',
        'LICITACION OBRA PUBLICA' => 'Licitación pública de obra pública',
        'REGIMEN_ESPECIAL' => 'Régimen especial',
        'SUBASTA' => 'Subasta',
        'CONCURSO_MERITOS' => 'Concurso de méritos',
        'CONCURSO_MERITOS_ABIERTO' => 'Concurso de méritos abierto',
        'SELECCION_ABREVIADA' => 'Selección abreviada',
        'SELECCION_ABREVIADA_LIT_H_NUM_2_ART_2_LEY_1150_DE_2007' => 'Selección abreviada literal h numeral 2 artículo 2 Ley 1150 de 2007',
        'CONTRATACION_DIRECTA' => 'Contratación directa',
        'CONTRATACION_MINIMA_CUANTIA' => 'Contratación de mínima cuantía',
        'PROCESOS_SALUD' => 'Procesos de salud',
        'ASOCIACION_PUBLICO_PRIVADA' => 'Asociación público privada',
        'ASOCIACION_PUBLICO_PRIVADA_INICIATIVA_PRIVADA' => 'Asociación público privada de iniciativa privada',
        'CONTRATOS Y CONVENIOS CON MAS DE DOS PARTES' => 'Contratos y convenios con más de dos partes',
    ];

    /**
     * "Contratación directa" for CONTRATACION_DIRECTA; a name it does not
     * know gets its underscores as spaces and only its first letter
     * capitalized.
     */
    public static function label(string $name): string
    {
        $name = trim($name);
        if (isset(self::LABELS[mb_strtoupper($name)])) {
            return self::LABELS[mb_strtoupper($name)];
        }

        $words = mb_strtolower((string) preg_replace('/[_\s]+/u', ' ', $name));

        return mb_strtoupper(mb_substr($words, 0, 1)).mb_substr($words, 1);
    }
}
