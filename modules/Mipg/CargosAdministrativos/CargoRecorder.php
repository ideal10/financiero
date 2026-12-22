<?php

declare(strict_types=1);

namespace Modules\Mipg\CargosAdministrativos;

use App\Audit\AuditAction;
use App\Audit\AuditContext;
use App\Audit\AuditDetail;
use App\Audit\AuditSnapshot;
use App\Query;
use Modules\Mipg\EscrituraParametro;
use Modules\Mipg\InvalidParametroMipg;
use mysqli;

/**
 * Writes the administrative positions (`planaccargos`) with their
 * requirements (`planaccargos_requisitos`). The name cannot repeat.
 *
 * Only the active requirements are replaced: the form does not show the
 * inactive ones, so the position keeps those it had. Kept from
 * mipg-cargosAdmEditar.php: a position may be its own boss, as some
 * databases have the mayor.
 */
final class CargoRecorder
{
    private const string ACTIVE_REQUIREMENTS = "SELECT r.id FROM hum_caracterizacion_requisito r
        INNER JOIN hum_caracterizacion_tipo t ON t.id = r.tipo_id
        INNER JOIN hum_caracterizacion_funciones f ON f.id = t.funcion_id
        WHERE r.estado = 'S' AND t.estado = 'S' AND f.estado = 'S'";

    private readonly EscrituraParametro $writer;

    public function __construct(private readonly mysqli $connection)
    {
        $this->writer = new EscrituraParametro($connection, 'planaccargos', 'codcargo', 'Cargos Administrativos', 'El cargo');
    }

    /**
     * @return string the new code
     *
     * @throws InvalidParametroMipg
     */
    public function create(CargoForm $form, AuditContext $audit): string
    {
        return $this->writer->transaction(function () use ($form, $audit): string {
            $code = (string) $this->writer->nextCode();
            $this->assertValid($form, $code);
            Query::execute(
                $this->connection,
                "INSERT INTO planaccargos (codcargo, codpadre, nombrecargo, dependencia, clasificacion, estado, tipo, grado) VALUES (?, ?, ?, ?, ?, 'S', ?, ?)",
                [$code, $form->boss, $form->name, $form->dependency, $form->level, $form->type, $form->grade],
            );
            $this->writeRequirements($code, $form->requirements);
            $this->writer->audit($audit, AuditAction::Create, $code, new AuditDetail(
                ['Código' => $code, ...$this->fields($code), 'Estado' => 'Activo'],
                ['Requisito'],
                $this->requirementLines($code),
            ));

            return $code;
        });
    }

    /**
     * @throws InvalidParametroMipg
     */
    public function update(string $code, CargoForm $form, AuditContext $audit): void
    {
        $this->writer->transaction(function () use ($code, $form, $audit): void {
            $before = $this->fields($code);
            $linesBefore = $this->requirementLines($code);
            $this->assertValid($form, $code);
            Query::execute(
                $this->connection,
                'UPDATE planaccargos SET codpadre = ?, nombrecargo = ?, dependencia = ?, clasificacion = ?, tipo = ?, grado = ? WHERE codcargo = ?',
                [$form->boss, $form->name, $form->dependency, $form->level, $form->type, $form->grade, $code],
            );
            $this->writeRequirements($code, $form->requirements);
            $this->writer->audit($audit, AuditAction::Edit, $code, AuditDetail::changes(
                ['Código' => $code],
                $before,
                $this->fields($code),
                ['Requisito'],
                $linesBefore,
                $this->requirementLines($code),
            ));
        });
    }

    /**
     * @throws InvalidParametroMipg
     */
    public function changeStatus(string $code, bool $active, AuditContext $audit): void
    {
        $this->writer->changeStatus($code, $active, fn (array $row): array => ['Nombre' => (string) $row['nombrecargo']], $audit);
    }

    private function assertValid(CargoForm $form, string $code): void
    {
        if ($this->writer->one('SELECT codcargo FROM planaccargos WHERE nombrecargo = ? AND codcargo <> ? LIMIT 1', [$form->name, $code]) !== null) {
            throw new InvalidParametroMipg('Ya existe un cargo con ese nombre.');
        }
        if ($form->boss !== 0 && $this->writer->one('SELECT codcargo FROM planaccargos WHERE codcargo = ?', [$form->boss]) === null) {
            throw new InvalidParametroMipg('El jefe directo no existe.');
        }
        if ($this->writer->one('SELECT codarea FROM planacareas WHERE codarea = ?', [$form->dependency]) === null) {
            throw new InvalidParametroMipg('La dependencia no existe.');
        }
        if ($this->writer->one('SELECT id_nivel FROM humnivelsalarial WHERE id_nivel = ?', [$form->level]) === null) {
            throw new InvalidParametroMipg('El nivel salarial no existe.');
        }
    }

    /**
     * @param  list<int>  $requirements
     */
    private function writeRequirements(string $code, array $requirements): void
    {
        $active = array_map(intval(...), array_column(Query::select($this->connection, self::ACTIVE_REQUIREMENTS), 'id'));
        Query::execute($this->connection, 'DELETE FROM planaccargos_requisitos WHERE cargo_id = ? AND requisito_id IN ('.self::ACTIVE_REQUIREMENTS.')', [$code]);
        foreach (array_intersect($requirements, $active) as $requirement) {
            Query::execute($this->connection, 'INSERT INTO planaccargos_requisitos (cargo_id, requisito_id) VALUES (?, ?)', [$code, $requirement]);
        }
    }

    /**
     * What the audit shows of the position, label => value.
     *
     * @return array<string, string>
     */
    private function fields(string $code): array
    {
        $row = $this->writer->locked($code);
        $names = $this->writer->one(
            'SELECT j.nombrecargo AS jefe, d.nombrearea, n.nombre AS nivel FROM planaccargos c
             LEFT JOIN planaccargos j ON j.codcargo = c.codpadre
             LEFT JOIN planacareas d ON d.codarea = c.dependencia
             LEFT JOIN humnivelsalarial n ON n.id_nivel = c.clasificacion WHERE c.codcargo = ?',
            [$code],
        );
        $row['tipo'] = CargoForm::TYPES[(string) $row['tipo']] ?? (string) $row['tipo'];

        return AuditSnapshot::fields([...$row, ...($names ?? [])], [
            'nombrecargo' => 'Nombre', 'jefe' => 'Jefe directo', 'nombrearea' => 'Dependencia', 'nivel' => 'Nivel salarial', 'tipo' => 'Tipo de cargo', 'grado' => 'Grado',
        ]);
    }

    /**
     * @return list<list<string>>
     */
    private function requirementLines(string $code): array
    {
        return AuditSnapshot::lines(
            Query::select($this->connection, 'SELECT r.nombre FROM planaccargos_requisitos p INNER JOIN hum_caracterizacion_requisito r ON r.id = p.requisito_id WHERE p.cargo_id = ? ORDER BY r.id', [$code]),
            ['nombre' => 'Requisito'],
        );
    }
}
