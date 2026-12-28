<?php

declare(strict_types=1);

namespace Modules\Tesoreria\CodigoNotaBancaria;

use App\Audit\AuditAction;
use App\Audit\AuditContext;
use App\Audit\AuditDetail;
use App\Audit\AuditEntry;
use App\Audit\ConnectionAuditLog;
use Illuminate\Database\Connection;

/**
 * Crea, edita, activa y desactiva los códigos de notas bancarias. Reemplaza lo
 * que escribían teso-notasBancarias{Crear,Editar}.php.
 *
 * Se mantiene: una fila de configuración por año, que reemplaza la de ese año y
 * no toca las demás; el nombre en mayúsculas.
 *
 * Diferencias a propósito:
 *   - el año lo escoge quien guarda (antes, la vigencia del usuario) y solo se
 *     escribe la fila si algo cambia;
 *   - un gasto queda siempre sin rubro, y un ingreso puede no entrar al presupuesto;
 *   - no se repite el nombre de otro código, ni se cambia el tipo de uno que ya
 *     está en notas: cambiaría lo que dicen las guardadas;
 *   - todo va en una transacción, y cada guardado deja su auditoría.
 */
final readonly class CodigoNotaRecorder
{
    public const string NOT_FOUND = 'El código no existe.';

    /** El nombre de la función en el reporte de auditoría. */
    public const string AUDIT_FUNCTION = 'Códigos de notas bancarias';

    public function __construct(private Connection $db, private CodigoNotaRepository $repository, private CodigoNotaCatalog $catalog)
    {
    }

    /**
     * @return string el código guardado
     *
     * @throws InvalidCodigoNota
     */
    public function create(CodigoNotaForm $form, AuditContext $audit): string
    {
        return $this->db->transaction(function () use ($form, $audit): string {
            $this->db->table('tesogastosbancarios')->lockForUpdate()->pluck('codigo');
            $this->catalog->validate($form->settings);
            $this->assertNameIsFree($form->name);
            $code = $this->repository->nextCode();
            $this->db->table('tesogastosbancarios')->insert(['codigo' => $code, 'nombre' => $form->name, 'tipo' => $form->type->value, 'estado' => 'S']);
            $this->writeSettings($code, $form->settings);
            $this->record($audit, AuditAction::Create, $code, new AuditDetail(['Código' => $code] + (new CodigoNota($code, $form->name, $form->type, true, $form->settings))->auditHeader()));

            return $code;
        });
    }

    /**
     * @throws InvalidCodigoNota
     */
    public function update(string $code, CodigoNotaForm $form, AuditContext $audit): void
    {
        $this->db->transaction(function () use ($code, $form, $audit): void {
            $this->db->table('tesogastosbancarios')->lockForUpdate()->pluck('codigo');
            $before = $this->repository->find($code, $form->settings->year) ?? throw new InvalidCodigoNota(self::NOT_FOUND);
            $this->catalog->validate($form->settings);
            if ($form->name !== mb_strtoupper($before->name)) {
                $this->assertNameIsFree($form->name, $before->code);
            }
            if ($form->type !== $before->type && $this->repository->isUsed($before->code)) {
                throw new InvalidCodigoNota('El código ya está en notas bancarias: no se puede cambiar de gasto a ingreso ni al revés. Cree otro y desactive este.');
            }

            $this->db->table('tesogastosbancarios')->where('codigo', $before->code)->update(['nombre' => $form->name, 'tipo' => $form->type->value]);
            $settings = $before->settings;
            if (! $form->settings->sameAs($settings)) {
                $this->writeSettings($before->code, $form->settings);
                $settings = $form->settings;
            }
            $this->record($audit, AuditAction::Edit, $before->code, AuditDetail::changes(
                ['Código' => $before->code],
                $before->auditHeader(),
                (new CodigoNota($before->code, $form->name, $form->type, $before->isActive, $settings))->auditHeader(),
            ));
        });
    }

    /**
     * Uno inactivo deja de ofrecerse en las notas nuevas; las guardadas no cambian.
     *
     * @throws InvalidCodigoNota
     */
    public function setActive(string $code, bool $active, AuditContext $audit): void
    {
        $this->db->transaction(function () use ($code, $active, $audit): void {
            $row = $this->db->table('tesogastosbancarios')->where('codigo', $code)->lockForUpdate()->first() ?? throw new InvalidCodigoNota(self::NOT_FOUND);
            $before = CodigoNota::fromRow($row, null);
            if ($before->isActive === $active) {
                return;
            }
            $this->db->table('tesogastosbancarios')->where('codigo', $before->code)->update(['estado' => $active ? 'S' : 'N']);
            $this->record($audit, AuditAction::Edit, $before->code, AuditDetail::changes(
                ['Código' => $before->code, 'Código de nota' => $before->name],
                $before->auditHeader(),
                (new CodigoNota($before->code, $before->name, $before->type, $active, null))->auditHeader(),
            ));
        });
    }

    /**
     * @throws InvalidCodigoNota
     */
    private function assertNameIsFree(string $name, string $except = ''): void
    {
        $other = $this->repository->codeNamed($name, $except);
        if ($other !== null) {
            throw new InvalidCodigoNota("El código {$other} ya tiene ese nombre.");
        }
    }

    private function writeSettings(string $code, ConfiguracionNota $settings): void
    {
        $this->db->table('tesogastosbancarios_det')->where('codigo', $code)->where('vigencia', $settings->year)->where('modulo', '4')->where('tipoconce', 'GB')->delete();
        $this->db->table('tesogastosbancarios_det')->insert([
            'codigo' => $code,
            'concepto' => $settings->concept,
            'modulo' => '4',
            'tipoconce' => 'GB',
            'cuentapres' => $settings->account,
            'estado' => 'S',
            'vigencia' => $settings->year,
            'fuente' => $settings->source,
            'cuenta_clasificadora' => $settings->classifierAccount,
        ]);
    }

    private function record(AuditContext $audit, AuditAction $action, string $code, AuditDetail $detail): void
    {
        (new ConnectionAuditLog($this->db))->record(new AuditEntry($audit, $action, self::AUDIT_FUNCTION, $code, $detail));
    }
}
