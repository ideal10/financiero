<?php

declare(strict_types=1);

namespace Modules\Mipg\AtencionCiudadano;

use App\Audit\AuditAction;
use App\Audit\AuditContext;
use App\Audit\AuditDetail;
use App\Audit\AuditEntry;
use App\Audit\AuditLog;
use App\Audit\AuditSnapshot;
use App\Query;
use mysqli;
use Throwable;

/**
 * Files a document, edits a filing and annuls it, as plan-acradicacion.php,
 * plan-acradicacionmodificar.php and plan-acradicacionbuscar.php did, over
 * `planacradicacion`, `planacresponsables`, `planacarchivosad` and, for a
 * sender without document, `planradicacionsindoc`.
 *
 * Kept on purpose, each with a test: the number is the greatest of the year
 * plus one, starting at <year>000001; a type that needs a file only refuses
 * an edit without one, not a new filing; changing the type of a filing
 * counts its new deadline from the day of the edit; a filing somebody
 * already saw or answered cannot be edited but can be annulled; annulling
 * leaves the responsibles' rows as they are.
 *
 * Fixed on purpose (docs/es/mipg/atencion-ciudadano.md): the number, the
 * date and the time are taken when saving, inside one transaction; only
 * filings (tipot RA) are changed, never the internal task with the same
 * number; the responsibles who stay keep their row; the files added in an
 * edit reach their folder; the sender without document is saved in an edit
 * too. New: an audit entry for each action.
 */
final readonly class RadicacionRecorder
{
    public const string AUDIT_FUNCTION = 'Atención al Ciudadano';

    public const string NOT_EDITABLE = 'La radicación ya fue revisada, contestada o anulada: no se puede modificar.';

    public const string ALREADY_ANNULLED = 'La radicación ya está anulada.';

    public const string NEEDS_FILE = 'El tipo de radicación exige por lo menos un archivo adjunto.';

    private const array HEADER_LABELS = [
        'tipo' => 'Tipo', 'fechalimite' => 'Fecha límite', 'idtercero' => 'Documento', 'tercero' => 'Tercero', 'direcciont' => 'Dirección',
        'emailt' => 'Correo', 'telefonot' => 'Teléfono', 'celulart' => 'Celular', 'descripcionr' => 'Descripción', 'tescrito' => 'Respuesta escrita',
        'ttelefono' => 'Respuesta telefónica', 'temail' => 'Respuesta por correo', 'nfolios' => 'Folios', 'mrecepcion' => 'Medio de recepción',
        'narchivosad' => 'Original', 'archivos' => 'Archivos',
    ];

    private const array RESPONSIBLE_LABELS = ['usuariocon' => 'Responsable', 'codcargo' => 'Cargo', 'estado' => 'Tipo'];

    public function __construct(private mysqli $connection, private RadicacionCatalog $catalog, private ArchivosRadicacion $files)
    {
    }

    /**
     * @param  list<array{name: string, tmp_name: string, error: int, size: int}>  $uploads
     * @param  string  $userDocument  who files it (`usuarios.cc_usu`)
     * @param  string  $now  Y-m-d H:i:s
     * @return int the filing's number
     *
     * @throws InvalidRadicacion
     */
    public function create(NuevaRadicacion $new, array $uploads, string $userDocument, string $now, AuditContext $audit): int
    {
        [$today, $time] = explode(' ', $now);
        $type = $this->type($new);
        $this->assertReception($new->reception);
        $this->assertSender($new);
        $this->assertFolios($new->folios);
        foreach ($new->responsibles as $responsible) {
            $this->assertEmployee($responsible);
        }

        $number = 0;
        $stored = [];
        try {
            $this->connection->begin_transaction();
            $last = (int) ($this->one("SELECT MAX(numeror) AS ultimo FROM planacradicacion WHERE tipot = 'RA' AND YEAR(fechar) = ? FOR UPDATE", [substr($today, 0, 4)])['ultimo'] ?? 0);
            $number = $last === 0 ? (int) (substr($today, 0, 4).'000001') : $last + 1;
            Query::execute(
                $this->connection,
                "INSERT INTO planacradicacion (numeror, codigobarras, fechar, horar, usuarior, tipor, fechalimite, idtercero, descripcionr, tescrito, ttelefono, temail,
                    telefonot, celulart, direcciont, emailt, documento, numeromod, nfolios, narchivosad, estado, tipot, horalimite, estado2, mrecepcion, id)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, '0', ?, ?, ?, 'RA', '00:00:00', '0', ?, ?)",
                [
                    $number, $number, $today, $time, $userDocument, $new->type, PlazoRespuesta::limit($today, $type['days'], $type['day_type']), $new->document, $new->description,
                    (int) $new->answerWritten, (int) $new->answerPhone, (int) $new->answerEmail, $new->phone, $new->mobile, $new->address, $new->email, $number.'.zip',
                    $new->folios, $new->original === '' ? '0' : $new->original, $new->initialStatus(), $new->reception, $this->next('planacradicacion', 'id'),
                ],
            );
            $this->writeUndocumented($number, $new);
            foreach ($new->responsibles as $responsible) {
                $this->addResponsible($number, $responsible, $userDocument, $today, $time);
            }
            $stored = $this->files->store($number, $uploads);
            $this->addFiles($number, $stored);
            $this->audit($audit, AuditAction::Create, $number, new AuditDetail(
                ['Radicación' => (string) $number, ...$this->header($number)],
                array_values(self::RESPONSIBLE_LABELS),
                $this->responsibleLines($number),
            ));
            $this->connection->commit();
        } catch (Throwable $e) {
            $this->connection->rollback();
            $this->files->discard($number, $stored);

            throw $e;
        }
        if ($stored !== []) {
            $this->files->pack($number, $stored);
        }

        return $number;
    }

    /**
     * @param  list<array{name: string, tmp_name: string, error: int, size: int}>  $uploads
     *
     * @throws InvalidRadicacion
     */
    public function update(int $number, NuevaRadicacion $new, array $uploads, string $userDocument, string $now, AuditContext $audit): void
    {
        [$today, $time] = explode(' ', $now);
        $type = $this->type($new);
        $this->assertFolios($new->folios);

        $stored = [];
        try {
            $this->connection->begin_transaction();
            $current = $this->locked($number);
            if (in_array((string) $current['estado2'], [EstadoRadicado::TOUCHED, EstadoRadicado::ANNULLED], true)) {
                throw new InvalidRadicacion(self::NOT_EDITABLE);
            }
            if ($new->reception !== (string) $current['mrecepcion']) {
                $this->assertReception($new->reception);
            }
            if ($new->document === '' || $new->document !== (string) $current['idtercero']) {
                $this->assertSender($new);
            }
            $before = $this->header($number);
            $linesBefore = $this->responsibleLines($number);

            $limit = (int) $current['tipor'] === $new->type ? (string) $current['fechalimite'] : PlazoRespuesta::limit($today, $type['days'], $type['day_type']);
            Query::execute(
                $this->connection,
                "UPDATE planacradicacion SET tipor = ?, fechalimite = ?, idtercero = ?, descripcionr = ?, tescrito = ?, ttelefono = ?, temail = ?, telefonot = ?, celulart = ?,
                    direcciont = ?, emailt = ?, nfolios = ?, narchivosad = ?, estado = ?, mrecepcion = ? WHERE numeror = ? AND tipot = 'RA'",
                [
                    $new->type, $limit, $new->document, $new->description, (int) $new->answerWritten, (int) $new->answerPhone, (int) $new->answerEmail, $new->phone, $new->mobile,
                    $new->address, $new->email, $new->folios, $new->original === '' ? '0' : $new->original, $new->initialStatus(), $new->reception, $number,
                ],
            );
            $this->writeUndocumented($number, $new);
            $this->syncResponsibles($number, $new, $userDocument, $today, $time);

            foreach ($new->removedFiles as $file) {
                Query::execute($this->connection, "DELETE FROM planacarchivosad WHERE idarchivoad = ? AND idradicacion = ? AND tipot = 'RA'", [$file, $number]);
            }
            $stored = $this->files->store($number, $uploads);
            $this->addFiles($number, $stored);
            $names = $this->fileNames($number);
            if ($type['needs_file'] && $names === []) {
                throw new InvalidRadicacion(self::NEEDS_FILE);
            }
            $this->audit($audit, AuditAction::Edit, $number, AuditDetail::changes(
                ['Radicación' => (string) $number],
                $before,
                $this->header($number),
                array_values(self::RESPONSIBLE_LABELS),
                $linesBefore,
                $this->responsibleLines($number),
            ));
            $this->connection->commit();
        } catch (Throwable $e) {
            $this->connection->rollback();
            $this->files->discard($number, $stored);

            throw $e;
        }
        if ($stored !== [] || $new->removedFiles !== []) {
            $this->files->pack($number, $names);
        }
    }

    /**
     * @throws InvalidRadicacion
     */
    public function annul(int $number, AuditContext $audit): void
    {
        try {
            $this->connection->begin_transaction();
            $current = $this->locked($number);
            if ((string) $current['estado2'] === EstadoRadicado::ANNULLED) {
                throw new InvalidRadicacion(self::ALREADY_ANNULLED);
            }
            Query::execute($this->connection, "UPDATE planacradicacion SET estado2 = '3' WHERE numeror = ? AND tipot = 'RA'", [$number]);
            $status = EstadoRadicado::of((string) $current['estado'], (string) $current['estado2'], '', '', '');
            $this->audit($audit, AuditAction::Annul, $number, AuditDetail::changes(
                ['Radicación' => (string) $number, 'Descripción' => (string) $current['descripcionr']],
                ['Estado' => $status->label],
                ['Estado' => 'Anulado'],
            ));
            $this->connection->commit();
        } catch (Throwable $e) {
            $this->connection->rollback();

            throw $e;
        }
    }

    /**
     * @return array{code: int, name: string, days: int, day_type: string, term: string, needs_file: bool}
     */
    private function type(NuevaRadicacion $new): array
    {
        return $this->catalog->typeOf($new->type) ?? throw new InvalidRadicacion('El tipo de radicación no existe.');
    }

    private function assertReception(string $reception): void
    {
        if (! isset(RadicacionCatalog::RECEPTIONS[$reception])) {
            throw new InvalidRadicacion('Falta seleccionar el medio de recepción.');
        }
    }

    private function assertSender(NuevaRadicacion $new): void
    {
        if ($new->document !== '' && $this->catalog->sender($new->document) === null) {
            throw new InvalidRadicacion("El tercero {$new->document} no existe o no está activo.");
        }
        if ($new->document === '' && $new->name === '') {
            throw new InvalidRadicacion('Falta agregar el tercero.');
        }
        if ($new->document === '' && $this->one("SHOW TABLES LIKE 'planradicacionsindoc'") === null) {
            throw new InvalidRadicacion('Para guardar un tercero sin documento hay que actualizar la base de datos: cierre sesión y vuelva a ingresar.');
        }
    }

    /**
     * Some databases keep the folios as a number, where a text would be
     * saved as 0.
     */
    private function assertFolios(string $folios): void
    {
        $column = $this->one("SHOW COLUMNS FROM planacradicacion LIKE 'nfolios'");
        if (str_starts_with((string) ($column['Type'] ?? ''), 'int') && ! ctype_digit($folios)) {
            throw new InvalidRadicacion('El número de folios debe ser un número entero.');
        }
    }

    /**
     * @param  array{document: string, position: int, kind: string}  $responsible
     */
    private function assertEmployee(array $responsible): void
    {
        if ($this->catalog->findEmployee($responsible['document'], $responsible['position']) === null) {
            throw new InvalidRadicacion("El responsable {$responsible['document']} no es un funcionario activo con ese cargo.");
        }
    }

    /**
     * Only a sender without document has a row; it goes away when an edit
     * gives them one.
     */
    private function writeUndocumented(int $number, NuevaRadicacion $new): void
    {
        if ($new->document === '') {
            Query::execute(
                $this->connection,
                'REPLACE INTO planradicacionsindoc (numeror, nombre, direccion, email, telefono, celular) VALUES (?, ?, ?, ?, ?, ?)',
                [$number, $new->name, $new->address, $new->email, $new->phone, $new->mobile],
            );
        } elseif ($this->one("SHOW TABLES LIKE 'planradicacionsindoc'") !== null) {
            Query::execute($this->connection, 'DELETE FROM planradicacionsindoc WHERE numeror = ?', [$number]);
        }
    }

    private function syncResponsibles(int $number, NuevaRadicacion $new, string $userDocument, string $today, string $time): void
    {
        $kept = [];
        foreach (Query::select($this->connection, "SELECT codigo, usuariocon, codcargo FROM planacresponsables WHERE codradicacion = ? AND tipot = 'RA' ORDER BY codigo", [$number]) as $row) {
            $match = array_find($new->responsibles, fn (array $responsible): bool => $responsible['document'] === (string) $row['usuariocon'] && $responsible['position'] === (int) $row['codcargo']);
            if ($match === null || isset($kept[$match['document']])) {
                Query::execute($this->connection, 'DELETE FROM planacresponsables WHERE codigo = ?', [$row['codigo']]);

                continue;
            }
            $kept[$match['document']] = true;
            Query::execute($this->connection, 'UPDATE planacresponsables SET estado = ? WHERE codigo = ?', [self::statusOf($match), $row['codigo']]);
        }
        foreach ($new->responsibles as $responsible) {
            if (! isset($kept[$responsible['document']])) {
                $this->assertEmployee($responsible);
                $this->addResponsible($number, $responsible, $userDocument, $today, $time);
            }
        }
    }

    /**
     * @param  array{document: string, position: int, kind: string}  $responsible
     */
    private function addResponsible(int $number, array $responsible, string $userDocument, string $today, string $time): void
    {
        Query::execute(
            $this->connection,
            "INSERT INTO planacresponsables (codigo, codradicacion, fechasig, fechares, usuarioasig, usuariocon, estado, archivos, respuesta, codcargo, tipot, consulta, idhistory, horasig, horresp, proceso)
             VALUES (?, ?, ?, '0000-00-00', ?, ?, ?, '', '', ?, 'RA', '', '0', ?, '00:00:00', '')",
            [$this->next('planacresponsables', 'codigo'), $number, $today, $userDocument, $responsible['document'], self::statusOf($responsible), $responsible['position'], $time],
        );
    }

    /**
     * @param  array{document: string, position: int, kind: string}  $responsible
     */
    private static function statusOf(array $responsible): string
    {
        return $responsible['kind'] === NuevaRadicacion::ANSWERS ? 'AN' : 'LN';
    }

    /**
     * @param  list<string>  $names
     */
    private function addFiles(int $number, array $names): void
    {
        foreach ($names as $name) {
            Query::execute($this->connection, "INSERT INTO planacarchivosad (idarchivoad, idradicacion, nomarchivo, tipot) VALUES (?, ?, ?, 'RA')", [$this->next('planacarchivosad', 'idarchivoad'), $number, $name]);
        }
    }

    /**
     * @return list<string>
     */
    private function fileNames(int $number): array
    {
        return array_map(strval(...), array_column(Query::select($this->connection, "SELECT nomarchivo FROM planacarchivosad WHERE idradicacion = ? AND tipot = 'RA' ORDER BY idarchivoad", [$number]), 'nomarchivo'));
    }

    /**
     * @return array<string, mixed>
     */
    private function locked(int $number): array
    {
        return $this->one("SELECT * FROM planacradicacion WHERE numeror = ? AND tipot = 'RA' ORDER BY id DESC LIMIT 1 FOR UPDATE", [$number])
            ?? throw new InvalidRadicacion("La radicación {$number} no existe.");
    }

    /**
     * What the audit shows of the filing, label => value.
     *
     * @return array<string, string>
     */
    private function header(int $number): array
    {
        $row = $this->locked($number);
        $type = $this->catalog->typeOf((int) $row['tipor']);
        $row['tipo'] = $type['name'] ?? (string) $row['tipor'];
        $row['tercero'] = (string) $row['idtercero'] === ''
            ? ($this->one("SHOW TABLES LIKE 'planradicacionsindoc'") === null ? '' : ($this->one('SELECT nombre FROM planradicacionsindoc WHERE numeror = ?', [$number])['nombre'] ?? ''))
            : ($this->catalog->sender((string) $row['idtercero'])['name'] ?? '');
        $row['mrecepcion'] = RadicacionCatalog::RECEPTIONS[(string) $row['mrecepcion']] ?? 'Ninguno';
        foreach (['tescrito', 'ttelefono', 'temail'] as $answer) {
            $row[$answer] = (int) $row[$answer] === 1;
        }
        $row['narchivosad'] = (int) $row['narchivosad'] === 0 ? '' : (string) $row['narchivosad'];
        $row['archivos'] = implode(', ', $this->fileNames($number));

        return AuditSnapshot::fields($row, self::HEADER_LABELS);
    }

    /**
     * @return list<list<string>>
     */
    private function responsibleLines(int $number): array
    {
        $rows = Query::select(
            $this->connection,
            "SELECT p.usuariocon, COALESCE(c.nombrecargo, '') AS codcargo, IF(p.estado = 'AN', 'Responder', 'Solo lectura') AS estado
             FROM planacresponsables p LEFT JOIN planaccargos c ON c.codcargo = p.codcargo WHERE p.codradicacion = ? AND p.tipot = 'RA' ORDER BY p.codigo",
            [$number],
        );

        return AuditSnapshot::lines($rows, self::RESPONSIBLE_LABELS);
    }

    private function audit(AuditContext $audit, AuditAction $action, int $number, AuditDetail $detail): void
    {
        (new AuditLog($this->connection))->record(new AuditEntry($audit, $action, self::AUDIT_FUNCTION, (string) $number, $detail));
    }

    /** The tables do not number their rows in every database. */
    private function next(string $table, string $column): int
    {
        return (int) ($this->one("SELECT COALESCE(MAX({$column}), 0) + 1 AS siguiente FROM {$table} FOR UPDATE")['siguiente'] ?? 1);
    }

    /**
     * @param  list<scalar|null>  $parameters
     * @return array<string, mixed>|null
     */
    private function one(string $sql, array $parameters = []): ?array
    {
        return Query::select($this->connection, $sql, $parameters)[0] ?? null;
    }
}
