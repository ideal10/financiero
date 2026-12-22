<?php

declare(strict_types=1);

namespace Modules\Mipg\Entidad;

use App\Audit\AuditAction;
use App\Audit\AuditContext;
use App\Audit\AuditDetail;
use App\Audit\AuditSnapshot;
use App\Query;
use Closure;
use Modules\Mipg\EscrituraParametro;
use Modules\Mipg\InvalidParametroMipg;
use mysqli;

/**
 * Saves the data of the entity (`configbasica`) and the e-mail of each active
 * module (`configbasica_modulos`).
 *
 * The row is updated in place: mipg-infoEntidad.php deleted it and inserted
 * it again, which reset the parameters its form does not show (meta, secop,
 * formato_rubro, pague_hasta, pdf_factura, art_predial, art_notificacion).
 */
final class EntidadRecorder
{
    /** The largest document the INT columns of the providers keep. */
    private const int LAST_DOCUMENT = 2147483647;

    private const string EMAILS = 'SELECT m.nombre, c.correo FROM configbasica_modulos c INNER JOIN modulos m ON m.id_modulo = c.modulo_id WHERE c.correo <> \'\' ORDER BY m.nombre, c.id';

    private readonly EscrituraParametro $writer;

    public function __construct(private readonly mysqli $connection)
    {
        $this->writer = new EscrituraParametro($connection, 'configbasica', 'nit', 'Entidad', 'La entidad');
    }

    /**
     * @param  string  $currentOperator  the operator of the payroll sheet AMS has now
     * @param  (Closure(string): void)|null  $changeOperator  saves another operator in AMS; it runs last, so that if it fails nothing is saved here either
     *
     * @throws InvalidParametroMipg
     */
    public function save(EntidadForm $form, AuditContext $audit, string $currentOperator = '', ?Closure $changeOperator = null): void
    {
        $this->writer->transaction(function () use ($form, $audit, $currentOperator, $changeOperator): void {
            $current = $this->writer->one('SELECT * FROM configbasica LIMIT 1 FOR UPDATE');
            $before = $this->fields($current);
            $emailsBefore = $this->emailLines();

            $values = $this->values($form, $current ?? []);
            if ($current === null) {
                $values += ['estado' => 'S', 'art_predial' => '', 'art_notificacion' => ''];
                Query::execute(
                    $this->connection,
                    'INSERT INTO configbasica ('.implode(', ', array_keys($values)).') VALUES ('.implode(', ', array_fill(0, count($values), '?')).')',
                    array_values($values),
                );
            } else {
                Query::execute(
                    $this->connection,
                    'UPDATE configbasica SET '.implode(', ', array_map(fn (string $column): string => "{$column} = ?", array_keys($values))).' WHERE nit = ?',
                    [...array_values($values), $current['nit']],
                );
            }
            $this->writeEmails($form->emails);

            $after = $this->fields($this->writer->one('SELECT * FROM configbasica LIMIT 1'));
            $changesOperator = $form->operator !== '' && $form->operator !== $currentOperator && $changeOperator !== null;
            if ($changesOperator) {
                $before['Operador de planilla'] = $currentOperator;
                $after['Operador de planilla'] = $form->operator;
            }
            $this->writer->audit($audit, AuditAction::Edit, $form->texts['nit'], AuditDetail::changes(
                ['Entidad' => $form->texts['razon_social']],
                $before,
                $after,
                ['Módulo', 'Correo'],
                $emailsBefore,
                $this->emailLines(),
            ));

            if ($changesOperator) {
                $changeOperator($form->operator);
            }
        });
    }

    /**
     * @param  array<string, mixed>  $current
     * @return array<string, string> column => value
     */
    private function values(EntidadForm $form, array $current): array
    {
        $values = [];
        foreach (EntidadForm::TEXTS as $name => [$column]) {
            $values[$column] = $form->texts[$name];
        }
        foreach (EntidadForm::CHOICES as $name => [$column, $label, $options]) {
            $value = $form->choices[$name];
            if (! isset($options[$value]) && $value !== (string) ($current[$column] ?? '')) {
                throw new InvalidParametroMipg("Escoja una opción en: {$label}.");
            }
            $values[$column] = $value;
        }
        if ($this->writer->one('SELECT danemnpio FROM danemnpio WHERE danedpto = ? AND danemnpio = ? LIMIT 1', [$form->department, $form->municipality]) === null) {
            throw new InvalidParametroMipg('El municipio no es del departamento escogido.');
        }
        $values['depto'] = $form->department;
        $values['mnpio'] = $form->municipality;
        foreach (EntidadForm::THIRD_PARTIES as $name => [$documentColumn, $nameColumn, $label]) {
            [$values[$documentColumn], $values[$nameColumn]] = $this->thirdParty($form->documents[$name], $label, $documentColumn, $nameColumn, $current);
        }

        return $values;
    }

    /**
     * One that does not change keeps the name it was saved with, even if the
     * third party is gone or inactive, or was saved without its document.
     *
     * @param  array<string, mixed>  $current
     * @return array{string, string} document and name
     */
    private function thirdParty(string $document, string $label, string $documentColumn, string $nameColumn, array $current): array
    {
        $isNumber = $documentColumn !== 'cedulareplegal';
        $saved = (string) ($current[$documentColumn] ?? '');
        if ($current !== [] && $document === ($isNumber && $saved === '0' ? '' : $saved)) {
            return [$saved, (string) $current[$nameColumn]];
        }
        if ($document === '') {
            return [$isNumber ? '0' : '', ''];
        }
        if ($isNumber && (! ctype_digit($document) || (int) $document > self::LAST_DOCUMENT)) {
            throw new InvalidParametroMipg("{$label}: el documento {$document} no se puede guardar; debe ser un número de hasta ".self::LAST_DOCUMENT.'.');
        }
        $person = $this->writer->one(
            "SELECT CONCAT_WS(' ', NULLIF(TRIM(razonsocial), ''), NULLIF(TRIM(nombre1), ''), NULLIF(TRIM(nombre2), ''), NULLIF(TRIM(apellido1), ''), NULLIF(TRIM(apellido2), '')) AS nombre FROM terceros WHERE cedulanit = ? AND estado = 'S'",
            [$document],
        );
        if ($person === null) {
            throw new InvalidParametroMipg("{$label}: el tercero {$document} no existe o está inactivo.");
        }

        return [$document, mb_substr((string) $person['nombre'], 0, 200)];
    }

    /**
     * Only of the modules the form shows, which are the active ones: the
     * legacy page emptied the whole table.
     *
     * @param  array<int, string>  $emails
     */
    private function writeEmails(array $emails): void
    {
        $active = array_map(intval(...), array_column(Query::select($this->connection, "SELECT DISTINCT id_modulo FROM modulos WHERE estado = '1'"), 'id_modulo'));
        foreach (array_intersect_key($emails, array_flip($active)) as $module => $email) {
            Query::execute($this->connection, 'DELETE FROM configbasica_modulos WHERE modulo_id = ?', [$module]);
            Query::execute($this->connection, 'INSERT INTO configbasica_modulos (modulo_id, correo) VALUES (?, ?)', [$module, $email]);
        }
    }

    /**
     * What the audit shows of the entity, label => value.
     *
     * @param  array<string, mixed>|null  $row
     * @return array<string, string>
     */
    private function fields(?array $row): array
    {
        $labels = [];
        foreach (EntidadForm::TEXTS as [$column, $label]) {
            $labels[$column] = $label;
        }
        foreach (EntidadForm::CHOICES as [$column, $label, $options]) {
            $labels[$column] = $label;
            if ($row !== null && $row[$column] !== '') {
                $row[$column] = $options[(string) $row[$column]] ?? $row[$column];
            }
        }
        $labels += ['depto' => 'Departamento', 'mnpio' => 'Municipio'];
        foreach (EntidadForm::THIRD_PARTIES as [$document, $name, $label]) {
            $labels[$document] = $label;
            if ($row !== null) {
                $row[$document] = trim(((string) $row[$document] === '0' ? '' : $row[$document]).' '.$row[$name]);
            }
        }

        return AuditSnapshot::fields($row, $labels);
    }

    /**
     * @return list<list<string>>
     */
    private function emailLines(): array
    {
        return AuditSnapshot::lines(Query::select($this->connection, self::EMAILS), ['nombre' => 'Módulo', 'correo' => 'Correo']);
    }
}
