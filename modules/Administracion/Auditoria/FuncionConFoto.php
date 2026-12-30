<?php

declare(strict_types=1);

namespace Modules\Administracion\Auditoria;

/**
 * Las funciones que en cada creación y edición guardan una foto de cómo quedó
 * el documento, y cómo comparar dos fotos seguidas. Se revisó qué guarda cada
 * una: una función nueva se agrega aquí solo después de revisarla. Las que
 * escriben con AuditDetail::changes() no van: su detalle ya trae el antes.
 */
final readonly class FuncionConFoto
{
    /**
     * @param  int  $lineKey  cuántas columnas, desde la primera, dicen que dos líneas son la misma
     * @param  list<string>  $identity  los datos que deben coincidir para que sea el mismo documento, además del consecutivo
     * @param  list<string>  $notRecorded  los datos que la pantalla a veces guardó vacíos sin que lo estuvieran
     */
    private function __construct(
        public int $lineKey,
        public array $identity = [],
        public array $notRecorded = [],
    ) {
    }

    public static function of(string $function): ?self
    {
        return match (AuditoriaRepository::folded($function)) {
            // El consecutivo es el rubro, y se repite cada año. El "Valor" de arriba siempre va vacío: el real está en la línea.
            'captura de presupuesto inicial' => new self(6, ['Vigencia'], ['Valor']),
            'liquidacion ingresos internos', 'liquidacion recaudo transferencia', 'recaudo transferencias' => new self(1),
            'obligaciones nuevo' => new self(2, ['Vigencia']),
            'permisos por perfil', 'permisos por usuario' => new self(3),
            'radicar destino de compra' => new self(6, ['Vigencia RP', 'Registro Presupuestal (RP)']),
            'registros no contables' => new self(1),
            // Al crear no guarda el total.
            'reversion rubros' => new self(4, [], ['Total']),
            default => null,
        };
    }
}
