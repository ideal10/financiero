<?php

declare(strict_types=1);

namespace Modules\Planeacion\Auditoria;

use App\Audit\AuditDetail;

/**
 * Cómo estaba un registro de Planeación en un momento, con los nombres que ve
 * el usuario. Uno al crear, o uno antes y otro después de editar, dan el
 * detalle de la auditoría.
 */
final readonly class RegistroAuditado
{
    /**
     * @param  array<string, string>  $identidad  lo que dice cuál es, en una edición; sus nombres no se repiten en $campos
     * @param  array<string, string>  $campos  nombre => valor
     * @param  list<string>  $columnas  las de $lineas
     * @param  list<list<string>>  $lineas
     */
    public function __construct(
        public array $identidad,
        public array $campos,
        public array $columnas = [],
        public array $lineas = [],
    ) {
    }

    /** Todo lo que se guardó. */
    public function creado(): AuditDetail
    {
        return new AuditDetail($this->campos, $this->lineas === [] ? [] : $this->columnas, $this->lineas);
    }

    /** Solo lo que cambió desde $antes, como «antes → después». */
    public function cambiosDesde(self $antes): AuditDetail
    {
        return AuditDetail::changes($antes->identidad, $antes->campos, $this->campos, $this->columnas, $antes->lineas, $this->lineas);
    }
}
