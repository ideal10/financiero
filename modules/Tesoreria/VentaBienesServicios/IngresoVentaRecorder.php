<?php

declare(strict_types=1);

namespace Modules\Tesoreria\VentaBienesServicios;

use App\Audit\AuditAction;
use App\Audit\AuditContext;
use App\Audit\AuditDetail;
use Illuminate\Database\Connection;

/**
 * Crea y edita los ingresos de venta de bienes y servicios. Reemplaza lo que
 * escribían teso-ingresosVentas.php y teso-editaingresosVentas.php.
 *
 * Se mantiene: el ingreso queda simple (`tipo` S), normal y sin destino, con
 * una sola línea al 100 % y la vigencia vacía; editar borra todas las líneas
 * del código, de todas las vigencias; el precio y las fuentes anteriores
 * pasan a estado N; sin concepto de IVA se guarda `-1`.
 *
 * Diferencias a propósito:
 *   - crear ya no desactiva las fuentes del ingreso de otros tributos del
 *     mismo código: la legacy ponía en N `tesoingresos_fuentes`, que es de la
 *     otra pantalla;
 *   - editar ya no borra `tesoingresos_tipo`, que tampoco es de esta pantalla;
 *   - la cuenta clasificadora se guarda como texto: la legacy la escribía sin
 *     comillas y no podía crear con un CUIN que tuviera puntos o letras;
 *   - el precio y las fuentes solo se escriben si cambian;
 *   - todo va en una transacción, y cada guardado deja su auditoría.
 */
final readonly class IngresoVentaRecorder
{
    public const string NOT_FOUND = 'El ingreso no existe.';

    /** El nombre de la función en el reporte de auditoría. */
    public const string AUDIT_FUNCTION = 'Ingresos venta de bienes y servicios';

    public function __construct(private Connection $db, private IngresoVentaRepository $repository, private IngresoVentaCatalog $catalog)
    {
    }

    /**
     * @return string el código guardado
     *
     * @throws InvalidIngresoVenta
     */
    public function create(IngresoVentaForm $form, AuditContext $audit): string
    {
        return $this->db->transaction(function () use ($form, $audit): string {
            $this->catalog->validate($form);
            $this->db->table('tesoingresos_ventas')->lockForUpdate()->pluck('codigo');
            $code = $this->repository->nextCode();
            $this->db->table('tesoingresos_ventas')->insert(['codigo' => $code, 'estado' => 'S'] + self::header($form));
            $this->writePrice($code, $form->price, $audit->recordedAt);
            $this->writeLine($code, $form);
            $this->writeSources($code, $form->sources);
            $this->record($audit, AuditAction::Create, $code, new AuditDetail(['Código' => $code] + IngresoVentaDetalle::fromForm($code, $form)->auditHeader()));

            return $code;
        });
    }

    /**
     * @throws InvalidIngresoVenta
     */
    public function update(string $code, IngresoVentaForm $form, AuditContext $audit): void
    {
        $this->db->transaction(function () use ($code, $form, $audit): void {
            $this->db->table('tesoingresos_ventas')->where('codigo', $code)->lockForUpdate()->first();
            $before = $this->repository->find($code) ?? throw new InvalidIngresoVenta(self::NOT_FOUND);
            $this->catalog->validate($form);
            $code = $before->code;

            $this->db->table('tesoingresos_ventas')->where('codigo', $code)->update(self::header($form));
            if ((float) $before->price !== (float) $form->price) {
                $this->writePrice($code, $form->price, $audit->recordedAt);
            }
            $this->db->table('tesoingresos_ventas_det')->where('codigo', $code)->delete();
            $this->writeLine($code, $form);
            if ($before->sources !== $form->sources) {
                $this->writeSources($code, $form->sources);
            }
            $this->record($audit, AuditAction::Edit, $code, AuditDetail::changes(
                ['Código' => $code],
                $before->auditHeader(),
                IngresoVentaDetalle::fromForm($code, $form, $before->status)->auditHeader(),
            ));
        });
    }

    /**
     * @return array<string, string>
     */
    private static function header(IngresoVentaForm $form): array
    {
        return [
            'nombre' => $form->name,
            'tipo' => 'S',
            'terceros' => '',
            'tipoIngreso' => 'normal',
            'gravado' => $form->accounted,
            'concepto_iva' => $form->vatConcept === '' ? IngresoVentaForm::NONE : $form->vatConcept,
        ];
    }

    private function writeLine(string $code, IngresoVentaForm $form): void
    {
        $this->db->table('tesoingresos_ventas_det')->insert([
            'codigo' => $code,
            'concepto' => $form->concept,
            'modulo' => '4',
            'tipoconce' => 'S',
            'porcentaje' => '100',
            'cuentapres' => $form->budgetAccount,
            'cuenta_clasificadora' => $form->classifierAccount,
            'estado' => 'S',
            'vigencia' => '',
            'fuente' => '',
        ]);
    }

    private function writePrice(string $code, string $price, string $date): void
    {
        $this->db->table('tesoingresos_ventas_precios')->where('ingreso', $code)->where('estado', 'S')->update(['estado' => 'N']);
        $this->db->table('tesoingresos_ventas_precios')->insert(['ingreso' => $code, 'precio' => (float) $price, 'fecha' => $date, 'estado' => 'S']);
    }

    /**
     * @param  list<string>  $sources
     */
    private function writeSources(string $code, array $sources): void
    {
        $this->db->table('tesoingresos_ventas_fuentes')->where('codigo', $code)->update(['estado' => 'N']);
        foreach ($sources as $source) {
            $this->db->table('tesoingresos_ventas_fuentes')->insert(['codigo' => $code, 'fuente' => $source, 'estado' => 'S']);
        }
    }

    private function record(AuditContext $audit, AuditAction $action, string $code, AuditDetail $detail): void
    {
        if ($audit->moduleId === 0) {
            return;
        }
        $this->db->table('auditoria')->insert([
            'modulo_id' => $audit->moduleId,
            'opcion_id' => $audit->optionId,
            'usuario_id' => $audit->userId,
            'accion' => $action->value,
            'ip' => $audit->ipAddress,
            'nombre_funcion' => self::AUDIT_FUNCTION,
            'fecha' => $audit->recordedAt,
            'consecutivo' => $code,
            'detalle' => $detail->toJson(),
        ]);
    }
}
