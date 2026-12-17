<?php

declare(strict_types=1);

namespace Modules\Tesoreria\Parametros;

use App\Audit\AuditContext;
use App\Audit\AuditLog;
use App\Query;
use mysqli;
use Throwable;

/**
 * Reads and saves the treasury settings (see ParametrosTesoreria).
 *
 * The legacy screen deleted the `tesoparametros` row and inserted it again
 * with every field it showed. Saving now updates only the columns this
 * screen edits, so the property tax and industry and commerce settings, the
 * petty cash account (`cuentacajamenor`) and the print flags keep their
 * values; the row is inserted only when the table is empty. The primary
 * cash box's account is written to `cuentacaja`, which the legacy screens
 * read.
 */
final class ParametrosTesoreriaRepository
{
    private readonly CajaRepository $cashBoxes;

    public function __construct(private readonly mysqli $connection)
    {
        $this->cashBoxes = new CajaRepository($connection);
    }

    public function load(): ParametrosTesoreria
    {
        $row = Query::select(
            $this->connection,
            "SELECT cc_terorero, nombreteso, conta_pago, cuentatraslado, cuentapuente FROM tesoparametros WHERE estado = 'S' ORDER BY id LIMIT 1",
        )[0] ?? [];

        return new ParametrosTesoreria(
            (string) ($row['cc_terorero'] ?? ''),
            (string) ($row['nombreteso'] ?? ''),
            (string) ($row['conta_pago'] ?? ''),
            (string) ($row['cuentatraslado'] ?? ''),
            $this->domainAccount('CUENTA_MILES'),
            (string) ($row['cuentapuente'] ?? ''),
            $this->cashBoxes->all(),
        );
    }

    /**
     * The name of an account of the NICSP chart, '' when it is not there.
     */
    public function accountName(string $account): string
    {
        if ($account === '') {
            return '';
        }

        return trim((string) (Query::select($this->connection, 'SELECT nombre FROM cuentasnicsp WHERE cuenta = ? LIMIT 1', [$account])[0]['nombre'] ?? ''));
    }

    /**
     * Saves the settings in one transaction and returns them as saved, with
     * the treasurer's name read from `terceros`.
     *
     * @throws InvalidParametrosTesoreria when the treasurer or a cash box account does not exist, or the boxes changed since the screen read them
     */
    public function save(ParametrosTesoreria $settings, ?AuditContext $audit = null): ParametrosTesoreria
    {
        $stored = $this->load();
        $settings = $settings->withTreasurerName($this->treasurerName($settings->treasurer, $stored));
        $this->checkCashBoxes($settings->cashBoxes, $stored->cashBoxes);

        $this->connection->begin_transaction();
        try {
            $this->writeParameters($settings);
            $this->writeDomain('CUENTA_TRASLADO', $settings->transferAccount, null, 'TRASLADOS BANCARIOS');
            $this->writeDomain('CUENTA_MILES', $settings->thousandsAccount, $this->accountName($settings->thousandsAccount), 'Cuenta ajuste a los miles');
            $this->cashBoxes->save($settings->cashBoxes);
            $saved = $this->load();
            if ($audit !== null) {
                (new AuditLog($this->connection))->record(ParametrosTesoreriaAudit::edited($audit, $saved, $this->accountName(...)));
            }
            $this->connection->commit();
        } catch (Throwable $e) {
            $this->connection->rollback();
            throw $e;
        }

        return $saved;
    }

    /**
     * The name the legacy third party picker gave (tercerosgral-ventana01.php):
     * the company name of a NIT (document type 31), otherwise the surnames
     * and then the names. A document that is not in `terceros` keeps the
     * stored name only when it did not change.
     *
     * @throws InvalidParametrosTesoreria
     */
    private function treasurerName(string $document, ParametrosTesoreria $stored): string
    {
        if ($document === '') {
            return '';
        }
        $row = Query::select(
            $this->connection,
            "SELECT tipodoc, nombre1, nombre2, apellido1, apellido2, razonsocial FROM terceros WHERE cedulanit = ? AND estado = 'S' LIMIT 1",
            [$document],
        )[0] ?? null;
        if ($row === null) {
            if ($document === $stored->treasurer) {
                return $stored->treasurerName;
            }
            throw new InvalidParametrosTesoreria("El tesorero {$document} no es un tercero activo.");
        }
        if ((string) $row['tipodoc'] === '31') {
            return trim((string) $row['razonsocial']);
        }

        return implode(' ', array_filter(
            array_map(fn (mixed $part): string => trim((string) $part), [$row['apellido1'], $row['apellido2'], $row['nombre1'], $row['nombre2']]),
            fn (string $part): bool => $part !== '',
        ));
    }

    /**
     * The posted boxes must be the stored ones plus new ones, so a box is
     * never lost or set twice as primary by a screen opened before another
     * save; and an active box must have an active auxiliary account, since
     * its receipts post to it.
     *
     * @param  list<Caja>  $posted
     * @param  list<Caja>  $stored
     *
     * @throws InvalidParametrosTesoreria
     */
    private function checkCashBoxes(array $posted, array $stored): void
    {
        $postedIds = array_filter(array_map(fn (Caja $cashBox): ?int => $cashBox->id, $posted), fn (?int $id): bool => $id !== null);
        $storedIds = array_map(fn (Caja $cashBox): ?int => $cashBox->id, $stored);
        if (array_diff($postedIds, $storedIds) !== [] || array_diff($storedIds, $postedIds) !== [] || count($postedIds) !== count(array_unique($postedIds))) {
            throw new InvalidParametrosTesoreria('Las cajas cambiaron desde que abrió la pantalla; recárguela y guarde de nuevo.');
        }

        foreach ($posted as $cashBox) {
            if (! $cashBox->isActive) {
                continue;
            }
            $isAuxiliary = Query::select(
                $this->connection,
                "SELECT 1 FROM cuentasnicsp WHERE cuenta = ? AND estado = 'S' AND tipo = 'Auxiliar' LIMIT 1",
                [$cashBox->account],
            ) !== [];
            if (! $isAuxiliary) {
                throw new InvalidParametrosTesoreria("La cuenta {$cashBox->account} de la caja {$cashBox->name} no es una cuenta auxiliar activa del plan de cuentas.");
            }
        }
    }

    private function writeParameters(ParametrosTesoreria $settings): void
    {
        $values = [
            $settings->treasurer,
            $settings->treasurerName,
            $settings->withholdingsPostedIn,
            $settings->transferAccount,
            $settings->bridgeAccount,
            $settings->primaryCashBox()?->account ?? '',
        ];
        if (Query::select($this->connection, 'SELECT 1 FROM tesoparametros LIMIT 1') !== []) {
            Query::execute(
                $this->connection,
                'UPDATE tesoparametros SET cc_terorero = ?, nombreteso = ?, conta_pago = ?, cuentatraslado = ?, cuentapuente = ?, cuentacaja = ?',
                $values,
            );

            return;
        }

        // Every NOT NULL column without a default is given, so the insert
        // also works under a strict SQL mode.
        Query::execute(
            $this->connection,
            "INSERT INTO tesoparametros (cc_terorero, nombreteso, conta_pago, cuentatraslado, cuentapuente, cuentacaja,
                    id, estado, age_prespred, tmindustria, bomberil, impbeneficiario, interespredial, imptesorero, impalcalde,
                    desindustria, desavisos, desbomberil, intindustria, intavisos, intbomberil, cuentacajamenor, notabancariarp,
                    cobro_ambiental, cobro_bomberil, actreondeoica)
             VALUES (?, ?, ?, ?, ?, ?, 1, 'S', '', 0, '', '', '', '', '', 'N', 'N', 'N', 'N', 'N', 'N', '', '', '', 0, 'N')",
            $values,
        );
    }

    /**
     * Updates every `dominios` row of the name, as the legacy screen did, or
     * inserts one when there is none (the legacy insert had a syntax error
     * and never wrote).
     *
     * @param  string|null  $description  `descripcion_valor`; null leaves it as it is
     */
    private function writeDomain(string $name, string $value, ?string $description, string $domainDescription): void
    {
        if (Query::select($this->connection, 'SELECT 1 FROM dominios WHERE nombre_dominio = ? LIMIT 1', [$name]) !== []) {
            if ($description === null) {
                Query::execute($this->connection, 'UPDATE dominios SET valor_inicial = ? WHERE nombre_dominio = ?', [$value, $name]);
            } else {
                Query::execute($this->connection, 'UPDATE dominios SET valor_inicial = ?, descripcion_valor = ? WHERE nombre_dominio = ?', [$value, $description, $name]);
            }

            return;
        }

        Query::execute(
            $this->connection,
            "INSERT INTO dominios (valor_inicial, valor_final, descripcion_valor, nombre_dominio, tipo, descripcion_dominio) VALUES (?, '', ?, ?, '', ?)",
            [$value, $description ?? '', $name, $domainDescription],
        );
    }

    /**
     * The `valor_inicial` of a `dominios` account, read as the legacy screen
     * read it (Dominios::dominio()).
     */
    private function domainAccount(string $name): string
    {
        return (string) (Query::select(
            $this->connection,
            'SELECT valor_inicial FROM dominios WHERE nombre_dominio = ? ORDER BY descripcion_valor DESC LIMIT 1',
            [$name],
        )[0]['valor_inicial'] ?? '');
    }
}
