<?php

namespace App\Http\Controllers\Tesoreria;

use App\Database;
use DateTimeImmutable;
use DateTimeZone;
use Modules\Tesoreria\Parametrizacion\ConceptoContable;

/**
 * Lo que comparten las pantallas que muestran las cuentas del concepto
 * contable escogido (assets/js/Tesoreria/conceptos_contables.js). El
 * controlador pone requirePermission(), text() y respond().
 */
trait ConsultaConceptoContable
{
    /**
     * POST tipo, codigo: lo parametrizado en el concepto; `concepto` es null si no existe.
     */
    public function getConcepto(): void
    {
        $this->requirePermission('r', json: true);

        $today = (new DateTimeImmutable('now', new DateTimeZone('America/Bogota')))->format('Y-m-d');
        $this->respond(['status' => true, 'concepto' => (new ConceptoContable(Database::connection(), $today))->find(self::text('tipo'), self::text('codigo'))]);
    }

    /**
     * Dónde se crean y se modifican los conceptos, y si el usuario puede hacerlo.
     * Va en datos-iniciales, después de requirePermission(), que carga los permisos.
     *
     * @param  list<string>  $types
     * @return array{puede_modificar: bool, menu: string, tipos: array<string, array<string, string>>}
     */
    private function programacionContable(array $types): array
    {
        return [
            'puede_modificar' => (bool) ($_SESSION['opciones_permisos'][ConceptoContable::MENU_OPTION]['w'] ?? false),
            'menu' => ConceptoContable::MENU_PATH,
            'tipos' => ConceptoContable::types($types),
        ];
    }
}
