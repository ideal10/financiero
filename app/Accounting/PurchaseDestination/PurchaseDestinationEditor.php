<?php

declare(strict_types=1);

namespace App\Accounting\PurchaseDestination;

use App\Audit\AuditContext;

/**
 * The changes of Radicar destino de compra: Crear checks an RP and files the
 * purchase destination of its budget lines, Ver edits what the user set on
 * them and annuls the filing. Every rule is checked again when saving,
 * whatever the screen checked before, and the RP's data is read from the
 * database, not taken from the screen. With an AuditContext each change is
 * logged in the audit log (PurchaseDestinationAudit) in the same
 * transaction, so neither is kept without the other.
 *
 *     $editor = new PurchaseDestinationEditor($filings, $commitments, $catalog);
 *     $id = $editor->create('2026', 15, $settings, $withholdings, false, $auditContext);
 */
final readonly class PurchaseDestinationEditor
{
    public function __construct(
        private PurchaseDestinationRepository $filings,
        private BudgetCommitmentRepository $commitments,
        private PurchaseDestinationCatalog $catalog,
    ) {
    }

    /**
     * An RP that can be filed, with its budget lines: it exists in the fiscal
     * year, it has no filing that is not annulled, it is active, it has a
     * balance, payroll does not use it and it has budget lines with a value.
     *
     * @return array{commitment: array{number: string, fiscal_year: string, date: string, cdp_fiscal_year: string, contract: string, cdp: string, third_party: string, third_party_name: string|null, purpose: string, value: string, balance: string, status: string, movement: string, contract_record: string, secop_url: string}, lines: list<BudgetLine>}
     *
     * @throws InvalidPurchaseDestination when it cannot be filed
     */
    public function commitment(int $number, string $fiscalYear): array
    {
        if ($number <= 0) {
            throw new InvalidPurchaseDestination('Debe ingresar un número de registro presupuestal válido.');
        }
        if ($fiscalYear === '') {
            throw new InvalidPurchaseDestination('Debe seleccionar una vigencia antes de consultar el registro presupuestal.');
        }
        if ($this->filings->isFiled($number, $fiscalYear)) {
            throw new InvalidPurchaseDestination("El registro presupuestal {$number} ya se encuentra radicado.", alreadyFiled: true);
        }

        $commitment = $this->commitments->find($number, $fiscalYear);
        if ($commitment === null) {
            throw new InvalidPurchaseDestination("El registro presupuestal {$number} no fue encontrado para la vigencia {$fiscalYear}.");
        }
        if ($commitment['status'] !== 'S') {
            throw new InvalidPurchaseDestination("El registro presupuestal {$number} se encuentra anulado en presupuesto.");
        }
        if (round((float) $commitment['balance'], 2) <= 0) {
            throw new InvalidPurchaseDestination("El registro presupuestal N° {$number} no cuenta con saldo disponible.");
        }
        if ($this->commitments->isPayroll($number, $fiscalYear)) {
            throw new InvalidPurchaseDestination("El registro presupuestal N° {$number} corresponde a nómina y no puede ser radicado en este módulo.");
        }

        $lines = $this->commitments->lines($number, $fiscalYear);
        if ($lines === []) {
            throw new InvalidPurchaseDestination("El registro presupuestal N° {$number} no contiene detalle o rubros presupuestales disponibles.");
        }

        return ['commitment' => $commitment, 'lines' => $lines];
    }

    /**
     * Files the purchase destination of an RP. The header and the budget
     * lines come from the RP; the screen gives, for each of its budget lines,
     * the destination, the posting and the account pairs, and the
     * withholdings (or that none apply).
     *
     * @param  list<LineSetting>  $settings  one per budget line of the RP, by its RP line id
     * @param  list<array{id: int, code: string, percentage: float, value: float}>  $withholdings  as the screen sent them
     * @return int the filing's id
     *
     * @throws InvalidPurchaseDestination when the RP cannot be filed or a setting is missing
     */
    public function create(string $fiscalYear, int $number, array $settings, array $withholdings, bool $noWithholdings, ?AuditContext $audit = null): int
    {
        if ($fiscalYear === '' || $number <= 0 || $settings === []) {
            throw new InvalidPurchaseDestination('La información de cabecera o detalle del RP está incompleta.');
        }
        if ($this->filings->isFiled($number, $fiscalYear)) {
            throw new InvalidPurchaseDestination('Este registro presupuestal ya tiene un destino de compra radicado.');
        }

        ['commitment' => $commitment, 'lines' => $budgetLines] = $this->commitment($number, $fiscalYear);
        $lines = $this->matchBudgetLines($budgetLines, $settings);
        $value = round((float) $commitment['value'], 2);
        $applied = $this->withholdings($withholdings, $noWithholdings, $value);
        $header = [
            'fiscal_year' => $fiscalYear,
            'budget_commitment' => $number,
            'date' => self::storedText($commitment['date']),
            'third_party' => self::storedText($commitment['third_party']),
            'value' => $value,
            'contract' => self::storedText($commitment['contract']),
            'cdp' => (int) $commitment['cdp'],
            'description' => self::storedDescription($commitment['purpose']),
        ];

        return $this->filings->transaction(function () use ($header, $lines, $applied, $noWithholdings, $commitment, $audit): array {
            $id = $this->filings->insert($header, $lines, $applied);

            return [$id, $audit === null ? null : PurchaseDestinationAudit::created(
                $audit,
                $id,
                $header,
                (string) $commitment['third_party_name'],
                $lines,
                $applied,
                $noWithholdings,
            )];
        });
    }

    /**
     * Changes the destination, the posting and the account pairs of the
     * lines of an active filing, and replaces its withholdings.
     *
     * @param  list<LineSetting>  $settings  by filed line id
     * @param  list<array{id: int, code: string, percentage: float, value: float}>  $withholdings  as the screen sent them
     *
     * @throws InvalidPurchaseDestination when the filing cannot be edited or a setting is missing
     */
    public function update(int $id, array $settings, array $withholdings, bool $noWithholdings, ?AuditContext $audit = null): void
    {
        if ($id <= 0) {
            throw new InvalidPurchaseDestination('Identificador de radicado no válido.');
        }
        $filing = $this->filings->find($id) ?? throw new InvalidPurchaseDestination('El radicado no fue encontrado.');
        if ($filing['status'] !== 'S') {
            throw new InvalidPurchaseDestination('El radicado se encuentra anulado y no se puede modificar.');
        }
        if ($settings === []) {
            throw new InvalidPurchaseDestination('El detalle del radicado está vacío.');
        }

        $stored = $this->filings->read($id, $this->commitments->budgetChartVersion());
        $storedLines = [];
        foreach ($stored['lines'] ?? [] as $line) {
            $storedLines[$line->id] = $line;
        }
        $lines = [];
        foreach ($settings as $setting) {
            self::checkSetting($setting);
            $line = $storedLines[$setting->lineId] ?? throw new InvalidPurchaseDestination('El detalle del radicado cambió. Vuelva a cargarlo.');
            $lines[] = ['budget' => $line->budget, 'setting' => $setting];
        }
        $applied = $this->withholdings($withholdings, $noWithholdings, (float) $filing['value']);

        $this->filings->transaction(function () use ($id, $filing, $settings, $lines, $applied, $noWithholdings, $stored, $audit): array {
            $this->filings->update($id, $filing['fiscal_year'], $settings, $applied);

            return [null, $audit === null ? null : PurchaseDestinationAudit::edited(
                $audit,
                $filing,
                (string) ($stored['header']['third_party_name'] ?? ''),
                $lines,
                $applied,
                $noWithholdings,
            )];
        });
    }

    /**
     * Annuls an active filing whose RP no active or paid payment order uses.
     *
     * @throws InvalidPurchaseDestination when it cannot be annulled
     */
    public function annul(int $id, ?AuditContext $audit = null): void
    {
        if ($id <= 0) {
            throw new InvalidPurchaseDestination('Identificador no válido.');
        }
        $filing = $this->filings->find($id) ?? throw new InvalidPurchaseDestination('El radicado no fue encontrado.');
        if ($filing['status'] !== 'S') {
            throw new InvalidPurchaseDestination('El radicado ya se encuentra anulado.');
        }
        if ($this->commitments->hasPaymentOrders($filing['budget_commitment'], $filing['fiscal_year'])) {
            throw new InvalidPurchaseDestination('No es posible anular el radicado porque tiene órdenes de pago asociadas en estado activo o pagado.');
        }

        $this->filings->transaction(function () use ($id, $filing, $audit): array {
            $this->filings->annul($id);

            return [null, $audit === null ? null : PurchaseDestinationAudit::annulled($audit, $filing)];
        });
    }

    /**
     * A text of the RP as the filing stores it: trimmed, with runs of spaces
     * as one, as the legacy screen cleaned what it posted.
     */
    public static function storedText(string $text): string
    {
        return trim((string) preg_replace('/\s+/', ' ', $text));
    }

    /**
     * The RP's description as the filing stores it, as the legacy screen
     * cleaned it (replaceChar()): without accents, ñ, ç, commas or
     * semicolons, and with runs of spaces as one.
     */
    public static function storedDescription(string $description): string
    {
        $description = strtr($description, [
            'Á' => 'A', 'À' => 'A', 'Â' => 'A', 'Ä' => 'A', 'á' => 'a', 'à' => 'a', 'ä' => 'a', 'â' => 'a', 'ª' => 'a',
            'É' => 'E', 'È' => 'E', 'Ê' => 'E', 'Ë' => 'E', 'é' => 'e', 'è' => 'e', 'ë' => 'e', 'ê' => 'e',
            'Í' => 'I', 'Ì' => 'I', 'Ï' => 'I', 'Î' => 'I', 'í' => 'i', 'ì' => 'i', 'ï' => 'i', 'î' => 'i',
            'Ó' => 'O', 'Ò' => 'O', 'Ö' => 'O', 'Ô' => 'O', 'ó' => 'o', 'ò' => 'o', 'ö' => 'o', 'ô' => 'o',
            'Ú' => 'U', 'Ù' => 'U', 'Û' => 'U', 'Ü' => 'U', 'ú' => 'u', 'ù' => 'u', 'ü' => 'u', 'û' => 'u',
            'Ñ' => 'N', 'ñ' => 'n', 'Ç' => 'C', 'ç' => 'c', ',' => '', ';' => '',
        ]);

        return self::storedText($description);
    }

    /**
     * Pairs each budget line of the RP with its setting: every line needs
     * exactly one.
     *
     * @param  list<BudgetLine>  $budgetLines
     * @param  list<LineSetting>  $settings
     * @return list<array{budget: BudgetLine, setting: LineSetting}>
     */
    private function matchBudgetLines(array $budgetLines, array $settings): array
    {
        $byLine = [];
        foreach ($settings as $setting) {
            self::checkSetting($setting);
            if (isset($byLine[$setting->lineId])) {
                throw new InvalidPurchaseDestination('El detalle del registro presupuestal cambió. Vuelva a consultar el RP.');
            }
            $byLine[$setting->lineId] = $setting;
        }
        if (count($byLine) !== count($budgetLines)) {
            throw new InvalidPurchaseDestination('El detalle del registro presupuestal cambió. Vuelva a consultar el RP.');
        }

        return array_map(
            fn (BudgetLine $budget): array => [
                'budget' => $budget->stored(),
                'setting' => $byLine[$budget->budgetLineId] ?? throw new InvalidPurchaseDestination('El detalle del registro presupuestal cambió. Vuelva a consultar el RP.'),
            ],
            $budgetLines,
        );
    }

    /**
     * A line needs a destination and at least one account pair, each with
     * both accounts.
     */
    private static function checkSetting(LineSetting $setting): void
    {
        if ($setting->destination === '') {
            throw new InvalidPurchaseDestination('Debe seleccionar el destino de compra en todas las filas del detalle.');
        }
        foreach ($setting->accounts as $pair) {
            if ($pair['debit'] === '' || $pair['credit'] === '') {
                throw new InvalidPurchaseDestination('Debe ingresar las cuentas débito y crédito en todas las filas de la programación contable.');
            }
        }
        if ($setting->accounts === []) {
            throw new InvalidPurchaseDestination('Cada fila del detalle debe tener al menos una cuenta débito y crédito configurada.');
        }
    }

    /**
     * The withholdings to store: none when they do not apply; otherwise at
     * least one, each an existing withholding (found by its code when the
     * screen sent no id), adding up to no more than the RP's value.
     *
     * @param  list<array{id: int, code: string, percentage: float, value: float}>  $withholdings
     * @return list<Withholding>
     */
    private function withholdings(array $withholdings, bool $noWithholdings, float $value): array
    {
        if ($noWithholdings) {
            return [];
        }
        if ($withholdings === []) {
            throw new InvalidPurchaseDestination('Debe agregar al menos una retención o marcar la opción de que no aplican retenciones.');
        }

        $applied = [];
        foreach ($withholdings as $withholding) {
            $id = $withholding['id'] > 0 ? $withholding['id'] : ($withholding['code'] !== '' ? $this->catalog->withholdingIdByCode($withholding['code']) : 0);
            $stored = $id > 0 ? $this->catalog->withholding($id) : null;
            if ($stored === null) {
                throw new InvalidPurchaseDestination('No se pudo identificar el ID de una de las retenciones seleccionadas.');
            }
            $applied[] = new Withholding($id, $stored['code'], $stored['name'], round($withholding['percentage'], 2), round($withholding['value'], 2));
        }

        if (array_sum(array_map(fn (Withholding $withholding): float => $withholding->value, $applied)) > $value) {
            throw new InvalidPurchaseDestination('El total de las retenciones no puede superar el valor del registro presupuestal.');
        }

        return $applied;
    }
}
