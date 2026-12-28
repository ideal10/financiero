<?php

declare(strict_types=1);

namespace Modules\Contabilidad\Exogena\Formato;

use App\Audit\AuditAction;
use App\Audit\AuditContext;
use App\Audit\AuditDetail;
use App\Audit\AuditEntry;
use App\Audit\ConnectionAuditLog;
use Illuminate\Database\Connection;
use Modules\Contabilidad\Exogena\Concepto\ConfiguracionConceptoRepository;
use Modules\Contabilidad\Exogena\InvalidExogena;

/**
 * Saves how a format is reported. Replaces what
 * cont-parametrosExogena{Crear,Editar}.php wrote.
 *
 * Kept: one row per column of the catalog, shown or not, with a limit of zero
 * for those not shown; one row per account of the format's concepts, with
 * column 0 when it has none; and editing writes everything again.
 *
 * Deliberate differences: the accounts and what they take are read from the
 * concepts, not from the browser, and each is matched by its concept and
 * code, not by its position. Everything goes in one transaction.
 */
final readonly class ConfiguracionFormatoRecorder
{
    public const string AUDIT_FUNCTION = 'Configuración de formatos de exógena';

    public function __construct(private Connection $db, private ConfiguracionFormatoRepository $repository, private ConfiguracionConceptoRepository $concepts)
    {
    }

    /**
     * @throws InvalidExogena
     */
    public function create(ConfiguracionFormatoForm $form, AuditContext $audit): void
    {
        $this->db->transaction(function () use ($form, $audit): void {
            $exists = $this->db->table('contexogenaformatos')->where('formato', $form->format)->where('estado', 'S')->lockForUpdate()->exists();
            if (! $exists) {
                throw new InvalidExogena("El formato {$form->format} no existe o está inactivo.");
            }
            if ($this->repository->find($form->format) !== null) {
                throw new InvalidExogena("La configuración del formato {$form->format} ya fue creada, pruebe con otro.");
            }
            $saved = $this->write($form, null);
            $this->record($audit, AuditAction::Create, new AuditDetail(['Formato' => $form->format], ConfiguracionFormato::AUDIT_COLUMNS, $saved->auditRows()));
        });
    }

    /**
     * @throws InvalidExogena
     */
    public function update(ConfiguracionFormatoForm $form, AuditContext $audit): void
    {
        $this->db->transaction(function () use ($form, $audit): void {
            $this->db->table('contexogenaparametros_cab')->where('formato', $form->format)->lockForUpdate()->pluck('id');
            $before = $this->repository->find($form->format) ?? throw new InvalidExogena("El formato {$form->format} no está configurado.");
            $saved = $this->write($form, $before);
            $this->record($audit, AuditAction::Edit, AuditDetail::changes(['Formato' => $form->format], [], [], ConfiguracionFormato::AUDIT_COLUMNS, $before->auditRows(), $saved->auditRows()));
        });
    }

    /**
     * @throws InvalidExogena
     */
    private function write(ConfiguracionFormatoForm $form, ?ConfiguracionFormato $before): ConfiguracionFormato
    {
        $columns = array_map(
            static fn (ColumnaFormato $column): ColumnaFormato => new ColumnaFormato($column->id, $column->name, $column->isCalculated, isset($form->visible[$column->id]), $column->isCalculated ? $form->visible[$column->id] ?? 0 : 0),
            $this->repository->columns($before),
        );
        $calculated = array_map(static fn (ColumnaFormato $column): int => $column->id, array_filter($columns, static fn (ColumnaFormato $column): bool => $column->isCalculated));
        if (array_diff(array_keys($form->visible), array_map(static fn (ColumnaFormato $column): int => $column->id, $columns)) !== []) {
            throw new InvalidExogena('Una de las columnas ya no existe o está inactiva. Vuelva a cargar la página.');
        }

        $accounts = array_map(
            static fn (array $line): CuentaFormato => new CuentaFormato($line['concept'], $line['account'], $line['type'], $form->assigned[ConfiguracionFormatoForm::lineKey($line['concept'], $line['account'])] ?? 0),
            $this->concepts->linesOf($form->format),
        );
        if (! array_any($accounts, static fn (CuentaFormato $line): bool => $line->column !== 0)) {
            throw new InvalidExogena('Al menos una columna calculada debe tener una cuenta.');
        }
        if (array_any($accounts, static fn (CuentaFormato $line): bool => $line->column !== 0 && ! in_array($line->column, $calculated, true))) {
            throw new InvalidExogena('Las cuentas solo se asignan a columnas calculadas.');
        }

        $this->db->table('contexogenaparametros_cab')->where('formato', $form->format)->delete();
        $this->db->table('contexogenaparametros_det')->where('formato', $form->format)->delete();
        $this->db->table('contexogenaparametros_cab')->insert(array_map(static fn (ColumnaFormato $column): array => [
            'formato' => $form->format,
            'columna' => $column->id,
            'valor' => $column->limit,
            'tipo' => $column->isCalculated ? 2 : 1,
            'visible' => $column->isVisible ? 1 : 0,
        ], $columns));
        $this->db->table('contexogenaparametros_det')->insert(array_map(static fn (CuentaFormato $line): array => [
            'formato' => $form->format,
            'concepto' => $line->concept,
            'columna_id' => $line->column,
            'cuenta' => $line->account,
            'tipo' => $line->type,
        ], $accounts));

        return new ConfiguracionFormato($form->format, $columns, $accounts);
    }

    private function record(AuditContext $audit, AuditAction $action, AuditDetail $detail): void
    {
        (new ConnectionAuditLog($this->db))->record(new AuditEntry($audit, $action, self::AUDIT_FUNCTION, $detail->header['Formato'], $detail));
    }
}
