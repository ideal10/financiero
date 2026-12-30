<?php

declare(strict_types=1);

namespace Modules\Presupuesto\Cdp;

use App\Audit\AuditAction;
use Illuminate\Database\Connection;

/**
 * Guarda el CDP (201) de una solicitud de nómina, como
 * CdpNominaModel::insert_cab(), en una sola transacción: el CDP con una
 * línea por rubro, fuente y meta, el detalle por funcionario
 * (`ccpetcdp_proyecto_aux`, que leen el RP y el egreso de nómina), el
 * vínculo en `hum_nom_cdp_rp` y las auditorías.
 *
 * Se conserva, cada cosa con su prueba: cada línea guarda medio de pago
 * CSF, vigencia del gasto 1, CHIP '1', el DIVIPOLA de la entidad y el CPC
 * vacío; y `humnomina_det.totaldev` queda igual a `devendias`, que otros
 * reportes de nómina leen (el legacy lo escribía al consultar).
 *
 * Diferencias deliberadas, cada una con su prueba: los valores y rubros se
 * calculan otra vez de la nómina (el legacy guardaba los del navegador); la
 * solicitud tiene que seguir pendiente y sumar lo mismo que la nómina; el
 * CDP es de la vigencia de la solicitud y no anterior a ella ni, si
 * `configbasica.restriccion_fechas` es 'S', al último CDP; cada línea
 * necesita una fuente de su rubro; el saldo se revisa por lo que suman
 * todas las líneas que gastan de él; el número se toma con bloqueo; los
 * centros de costo de un mismo rubro van en una sola línea del CDP (en
 * varias, el RP de nómina las contaba dos veces); el pago de un funcionario
 * se puede repartir entre varias fuentes y cuentas; y queda auditado.
 */
final readonly class CdpNominaRecorder
{
    /** Lo que puede variar el total por los centavos: la solicitud guarda pesos enteros. */
    private const float TOTAL_TOLERANCE = 1.0;

    private const string DEFAULT_CHIP = '1';

    private const string NOT_PENDING = 'La solicitud ya no está pendiente: otro usuario pudo haber creado su CDP o anularla.';

    public function __construct(
        private Connection $db,
        private SolicitudNominaPendienteQuery $requests,
        private LineasNominaQuery $payroll,
        private SaldoRubroQuery $balances,
    ) {
    }

    /**
     * @return int el número del CDP
     *
     * @throws InvalidCdpNomina
     */
    public function create(CdpNomina $cdp, string $userLogin, AuditoriaCdp $audit): int
    {
        return $this->db->transaction(function () use ($cdp, $userLogin, $audit): int {
            $fiscalYear = $cdp->fiscalYear();
            $number = (new ConsecutivoCdp($this->db))->reserve($fiscalYear);
            $request = $this->requests->find($cdp->requestId, lock: true);
            if ($request === null) {
                throw new InvalidCdpNomina(self::NOT_PENDING);
            }
            $this->assertDate($cdp, $request);
            $lines = $this->linesWithSource($cdp, $request);
            $total = round(array_sum(array_map(static fn (LineaNominaCdp $line): float => $line->value, $lines)), 2);
            $this->assertBalances($lines, $fiscalYear);

            $this->db->table('ccpetcdp')->insert([
                'vigencia' => $fiscalYear, 'consvigencia' => $number, 'fecha' => $cdp->date, 'valor' => $total,
                'estado' => 'S', 'solicita' => $cdp->requestedBy, 'objeto' => $cdp->purpose, 'saldo' => $total,
                'tipo_mov' => '201', 'user' => $userLogin,
            ]);
            $this->insertBudgetLines($lines, $fiscalYear, $number);
            $this->insertEmployeeLines($lines, $fiscalYear, $number);
            if ($this->requests->links($request)->update(['cdp' => $number]) === 0) {
                throw new InvalidCdpNomina(self::NOT_PENDING);
            }
            $this->db->table('humnomina_det')
                ->where('id_nom', $request->payrollId)
                ->where('detalle', '<>', LineasNominaQuery::VACATION_SALARY)
                ->update(['totaldev' => $this->db->raw('devendias')]);

            (new AuditoriaCdpLog($this->db))->record($audit, AuditAction::Create, 'Crear', $number, (new AuditoriaCdpDetalle($this->db))->created($fiscalYear, $number));

            return $number;
        });
    }

    /**
     * @throws InvalidCdpNomina
     */
    private function assertDate(CdpNomina $cdp, SolicitudNominaPendiente $request): void
    {
        if ($cdp->fiscalYear() !== $request->fiscalYear) {
            throw new InvalidCdpNomina("La fecha del CDP debe ser de {$request->fiscalYear}, la vigencia de la solicitud.");
        }
        if ($cdp->date < $request->requestDate) {
            throw new InvalidCdpNomina('La fecha del CDP no puede ser anterior a la de la solicitud ('.self::dmy($request->requestDate).').');
        }
        $minimum = $this->requests->minimumDate($request);
        if ($cdp->date < $minimum) {
            throw new InvalidCdpNomina('La fecha del CDP no puede ser anterior a la del último CDP creado ('.self::dmy($minimum).').');
        }
    }

    /**
     * Las líneas de la nómina con la fuente que escogió el usuario; de una
     * línea repartida, una por cada parte.
     *
     * @return non-empty-list<LineaNominaCdp>
     *
     * @throws InvalidCdpNomina
     */
    private function linesWithSource(CdpNomina $cdp, SolicitudNominaPendiente $request): array
    {
        $lines = $this->payroll->lines($request->payrollId);
        if ($lines === []) {
            throw new InvalidCdpNomina('La nómina de la solicitud no tiene valores para certificar.');
        }
        foreach ($lines as $line) {
            if ($line->problem !== '') {
                throw new InvalidCdpNomina("{$line->employeeName}, {$line->paymentName}: {$line->problem}");
            }
        }

        $total = array_sum(array_map(static fn (LineaNominaCdp $line): float => $line->value, $lines));
        $keys = array_map(static fn (LineaNominaCdp $line): string => $line->key, $lines);
        $posted = array_map(strval(...), [...array_keys($cdp->sources), ...array_keys($cdp->splits)]);
        if (abs($total - $request->total) > self::TOTAL_TOLERANCE) {
            throw new InvalidCdpNomina('La nómina suma $'.self::money($total).' y la solicitud es de $'.self::money($request->total).'. Anule la solicitud y hágala otra vez.');
        }
        if (array_diff($keys, $posted) !== [] || array_diff($posted, $keys) !== [] || count($posted) !== count($keys)) {
            throw new InvalidCdpNomina('La nómina cambió desde que se abrió la solicitud. Escójala otra vez.');
        }

        $chosen = [];
        foreach ($lines as $line) {
            if (isset($cdp->splits[$line->key])) {
                array_push($chosen, ...$this->split($line, $cdp->splits[$line->key]));
                continue;
            }
            if ($cdp->sources[$line->key] === '') {
                throw new InvalidCdpNomina("Falta la fuente de la cuenta {$line->account} ({$line->employeeName}).");
            }
            $chosen[] = $line->withSource($cdp->sources[$line->key]);
        }

        $offered = $this->payroll->sources($chosen);
        foreach ($chosen as $line) {
            if (! in_array($line->source, array_column($offered[$line->rubroKey()], 'code'), true)) {
                throw new InvalidCdpNomina("La fuente {$line->source} no es de la cuenta {$line->account}.");
            }
        }

        return $chosen;
    }

    /**
     * Las partes de una línea: suman su valor, no repiten cuenta y fuente, y
     * van a su cuenta o a una de LineasNominaQuery::otherAccounts().
     *
     * @param  non-empty-list<ParteNominaCdp>  $parts
     * @return non-empty-list<LineaNominaCdp>
     *
     * @throws InvalidCdpNomina
     */
    private function split(LineaNominaCdp $line, array $parts): array
    {
        $who = "{$line->employeeName}, {$line->paymentName}";
        $sum = round(array_sum(array_column($parts, 'value')), 2);
        if ($sum !== round($line->value, 2)) {
            throw new InvalidCdpNomina("{$who}: lo repartido suma \$".self::money($sum).' y el valor es de $'.self::money($line->value).'.');
        }
        $rubros = array_map(static fn (ParteNominaCdp $part): string => $part->account.'|'.$part->source, $parts);
        if (count(array_unique($rubros)) !== count($rubros)) {
            throw new InvalidCdpNomina("{$who}: hay una cuenta repetida con la misma fuente.");
        }
        $refused = array_diff(array_column($parts, 'account'), [$line->account, ...$this->payroll->otherAccounts($line)]);
        if ($refused !== []) {
            throw new InvalidCdpNomina("{$who}: no se puede cargar a la cuenta ".reset($refused).'.');
        }

        return array_map($line->withPart(...), $parts);
    }

    /**
     * @param  list<LineaNominaCdp>  $lines
     *
     * @throws InvalidCdpNomina
     */
    private function assertBalances(array $lines, string $fiscalYear): void
    {
        $used = $filters = [];
        foreach ($lines as $line) {
            $filter = $line->balanceFilters($fiscalYear);
            $filters[$filter->key()] = [$filter, $line];
            $used[$filter->key()] = ($used[$filter->key()] ?? 0.0) + $line->value;
        }
        foreach ($filters as $key => [$filter, $line]) {
            $balance = $this->balances->balance($filter);
            if (round($used[$key], 2) > round($balance, 2)) {
                $rubro = $line->isInvestment() ? "El proyecto {$line->project}, indicador {$line->program}" : "La cuenta {$line->account}";
                throw new InvalidCdpNomina("{$rubro}, fuente {$line->source}, sección {$line->budgetSection}, tiene un saldo de \$".self::money($balance).' y la nómina necesita $'.self::money($used[$key]).'.');
            }
        }
    }

    /**
     * @param  list<LineaNominaCdp>  $lines
     */
    private function insertBudgetLines(array $lines, string $fiscalYear, int $number): void
    {
        $settings = $this->db->table('configbasica')->first(['depto', 'mnpio']);
        $divipola = ($settings->depto ?? '').($settings->mnpio ?? '');

        $groups = [];
        foreach ($lines as $line) {
            $key = implode('|', [$line->rubroKey(), $line->source, $line->goal]);
            $groups[$key] ??= ['line' => $line, 'value' => 0.0];
            $groups[$key]['value'] = round($groups[$key]['value'] + $line->value, 2);
        }
        foreach ($groups as ['line' => $line, 'value' => $value]) {
            $this->db->table('ccpetcdp_detalle')->insert([
                'vigencia' => $fiscalYear, 'consvigencia' => $number, 'cuenta' => $line->account, 'productoservicio' => '',
                'fuente' => $line->source, 'valor' => $value, 'estado' => 'S', 'saldo' => $value, 'saldo_liberado' => 0,
                'tipo_mov' => '201', 'indicador_producto' => $line->program, 'medio_pago' => LineaNominaCdp::PAYMENT_METHOD,
                'proyecto' => '', 'codigo_vigenciag' => LineaNominaCdp::EXPENSE_VALIDITY, 'codigo_politicap' => '',
                'bpim' => $line->project, 'seccion_presupuestal' => $line->budgetSection, 'tipo_gasto' => $line->expenseTypeName(),
                'divipola' => $divipola, 'chip' => self::DEFAULT_CHIP, 'area' => '', 'detalle_sectorial' => '', 'meta' => $line->goal,
            ]);
        }
    }

    /**
     * @param  list<LineaNominaCdp>  $lines
     */
    private function insertEmployeeLines(array $lines, string $fiscalYear, int $number): void
    {
        $rows = [];
        foreach ($lines as $index => $line) {
            $rows[] = [
                'vigencia' => $fiscalYear, 'consvigencia' => $number, 'id' => $index + 1, 'idAux' => $index + 1,
                'documento' => $line->document, 'codFuncionario' => (int) $line->contractId,
                'nomFuncionario' => mb_substr($line->employeeName, 0, 200), 'tipoPago' => $line->paymentCode, 'valor' => $line->value,
                'seccionPresu' => $line->budgetSection, 'nombreSeccionP' => '', 'centroCosto' => $line->costCenter,
                'cuentaPresu' => $line->account, 'NombreCuentaP' => '', 'proyecto' => $line->project, 'nombreProyecto' => '',
                'programatico' => $line->program, 'nombreProgramatico' => '', 'fuente' => $line->source,
                'tipoGasto' => $line->expenseType, 'meta' => $line->goal,
            ];
        }
        foreach (array_chunk($rows, 200) as $chunk) {
            $this->db->table('ccpetcdp_proyecto_aux')->insert($chunk);
        }
    }

    private static function money(float $value): string
    {
        return number_format($value, 2, ',', '.');
    }

    private static function dmy(string $date): string
    {
        return implode('/', array_reverse(explode('-', $date)));
    }
}
