<?php

declare(strict_types=1);

namespace Modules\Presupuesto\Rp;

use Illuminate\Database\Connection;
use Illuminate\Database\Query\Builder;
use Modules\Presupuesto\Cdp\CdpBasicoCatalog;
use Modules\Presupuesto\Cdp\LineaCdp;
use Modules\Presupuesto\Cdp\SaldoCdpQuery;

/**
 * Los CDP de nómina que esperan sus RP y lo que le toca a cada funcionario
 * (`ccpetcdp_proyecto_aux`), como HelperPaginacion::cdpsNomina().
 *
 * Se conserva, cada cosa con su prueba: solo los CDP 201 de la vigencia que
 * no estén completos (C) ni anulados (N), el último primero; un RP por
 * documento, aunque tenga varios contratos; y los clasificadores de cada
 * línea son los de la línea del CDP.
 *
 * Diferencias deliberadas, cada una con su prueba: no se ofrecen los CDP sin
 * saldo ni los de planilla (`humnomina.tipo` 2, que van por el RP básico: el
 * legacy los mostraba y los rechazaba al guardar); se dejan fuera los
 * funcionarios que ya tienen RP vigente de ese CDP; lo que un funcionario
 * recibe varias veces por un rubro va en una sola línea; y el saldo es el de
 * toda la vigencia, para que un RP con fecha anterior no gaste lo que otro
 * ya comprometió.
 */
final readonly class CdpNominaPorRegistrarQuery
{
    /** Nómina de planilla: aportes a las entidades, no pagos a funcionarios. */
    private const string CONTRIBUTIONS_PAYROLL = '2';

    public function __construct(private Connection $db, private SaldoCdpQuery $balances, private CdpBasicoCatalog $catalog)
    {
    }

    /**
     * @return list<CdpNominaPorRegistrar>
     */
    public function pending(string $fiscalYear): array
    {
        $numbers = $this->db->table('ccpetcdp as c')
            ->where('c.vigencia', $fiscalYear)
            ->where('c.tipo_mov', '201')
            ->whereNotIn('c.estado', ['C', 'N'])
            ->whereExists(static fn (Builder $link) => $link->selectRaw('1')
                ->from('hum_nom_cdp_rp as h')
                ->join('humnomina as n', 'n.id_nom', '=', 'h.nomina')
                ->whereColumn('h.cdp', 'c.consvigencia')
                ->whereColumn('h.vigencia', 'c.vigencia')
                ->where('h.estado', 'S')
                ->where('n.estado', '<>', 'N')
                ->where('n.tipo', '<>', self::CONTRIBUTIONS_PAYROLL))
            ->orderByDesc('c.consvigencia')
            ->pluck('c.consvigencia');

        $pending = [];
        foreach ($numbers as $number) {
            try {
                $pending[] = $this->find($fiscalYear, (int) $number);
            } catch (InvalidRpNomina) {
                continue;
            }
        }

        return $pending;
    }

    /**
     * @param  bool  $lock  bloquea el CDP y sus vínculos hasta que termine la transacción
     *
     * @throws InvalidRpNomina si el CDP no se puede registrar por esta pantalla
     */
    public function find(string $fiscalYear, int $number, bool $lock = false): CdpNominaPorRegistrar
    {
        $header = $this->db->table('ccpetcdp')
            ->where('vigencia', $fiscalYear)
            ->where('tipo_mov', '201')
            ->where('consvigencia', $number)
            ->whereNotIn('estado', ['C', 'N'])
            ->when($lock, static fn (Builder $query) => $query->lockForUpdate())
            ->first();
        $payrollIds = $this->links($fiscalYear, $number)
            ->when($lock, static fn (Builder $query) => $query->lockForUpdate())
            ->distinct()
            ->pluck('nomina');
        if ($header === null || $payrollIds->isEmpty()) {
            throw new InvalidRpNomina("El CDP {$number} de {$fiscalYear} no es de nómina o ya no está activo.");
        }
        if ($payrollIds->count() > 1) {
            throw new InvalidRpNomina("El CDP {$number} está ligado a varias nóminas ({$payrollIds->implode(', ')}). Regístrelo por el RP básico.");
        }

        $payroll = $this->db->table('humnomina')->where('id_nom', $payrollIds->first())->first(['id_nom', 'tipo', 'estado']);
        if ($payroll === null || $payroll->estado === 'N') {
            throw new InvalidRpNomina("La nómina {$payrollIds->first()} del CDP {$number} está anulada.");
        }
        if ((string) $payroll->tipo === self::CONTRIBUTIONS_PAYROLL) {
            throw new InvalidRpNomina("El CDP {$number} es de una planilla. Regístrelo por el RP básico.");
        }
        $balance = $this->balances->balance($number, $fiscalYear, "{$fiscalYear}-12-31");
        if ($balance <= 0) {
            throw new InvalidRpNomina("El CDP {$number} no tiene saldo por registrar.");
        }

        return new CdpNominaPorRegistrar(
            $number,
            $fiscalYear,
            (string) $header->fecha,
            (string) $header->solicita,
            (string) $header->objeto,
            (int) $payroll->id_nom,
            $balance,
        );
    }

    /**
     * Las filas de `hum_nom_cdp_rp` que ligan el CDP con su nómina.
     */
    public function links(string $fiscalYear, int $number): Builder
    {
        return $this->db->table('hum_nom_cdp_rp')->where('vigencia', $fiscalYear)->where('cdp', $number)->where('estado', 'S');
    }

    /**
     * La primera fecha que puede llevar el RP: la del CDP o, si la entidad
     * restringe las fechas, la del último RP del año no anulado ni reversado.
     *
     * @return string Y-m-d
     */
    public function minimumDate(CdpNominaPorRegistrar $cdp): string
    {
        if ($this->db->table('configbasica')->value('restriccion_fechas') !== 'S') {
            return $cdp->date;
        }

        $latest = $this->db->table('ccpetrp')
            ->where('vigencia', $cdp->fiscalYear)
            ->where('tipo_mov', '201')
            ->whereNotIn('estado', ['N', 'R'])
            ->max('fecha');

        return max($cdp->date, (string) $latest);
    }

    /**
     * Los funcionarios del CDP sin RP vigente, en el orden en que se certificaron.
     *
     * @return list<FuncionarioRpNomina>
     *
     * @throws InvalidRpNomina si el detalle por funcionario no corresponde al CDP
     */
    public function employees(CdpNominaPorRegistrar $cdp): array
    {
        $registered = $this->registered($cdp);
        $cdpLines = $this->cdpLines($cdp);

        $names = $lines = [];
        $rows = $this->db->table('ccpetcdp_proyecto_aux')
            ->where('vigencia', $cdp->fiscalYear)
            ->where('consvigencia', $cdp->number)
            ->orderBy('idcdp')
            ->get();
        foreach ($rows as $row) {
            $document = trim((string) $row->documento);
            if (isset($registered[$document]) || (float) $row->valor == 0.0) {
                continue;
            }
            $name = trim((string) $row->nomFuncionario);
            $matches = $cdpLines[LineaRpNomina::key((string) $row->cuentaPresu, (string) $row->fuente, (string) $row->seccionPresu, (string) $row->programatico, (string) $row->proyecto)] ?? [];
            if ($matches === []) {
                throw new InvalidRpNomina("La cuenta {$row->cuentaPresu}, fuente {$row->fuente}, de {$name} no está en el CDP {$cdp->number}.");
            }
            $cdpLine = array_find($matches, static fn (LineaCdp $line): bool => $line->goal === (string) $row->meta) ?? $matches[0];
            $names[$document] ??= $name;
            $value = ($lines[$document][$cdpLine->id] ?? null)?->value ?? 0.0;
            $lines[$document][$cdpLine->id] = new LineaRpNomina($cdpLine, round($value + (float) $row->valor, 2));
        }

        $accounts = $this->bankAccounts(array_map(strval(...), array_keys($names)));
        $employees = [];
        foreach ($names as $document => $name) {
            $document = (string) $document;
            $employees[] = new FuncionarioRpNomina($document, $name, array_values($lines[$document]), isset($accounts[$document]), $accounts[$document] ?? []);
        }

        return $employees;
    }

    /**
     * Los RP vigentes de cada documento con ese CDP: los no anulados a los
     * que les queda valor después de sus reversiones.
     *
     * @return array<array-key, list<int>> números de RP por documento
     */
    public function registered(CdpNominaPorRegistrar $cdp): array
    {
        $rows = $this->db->table('ccpetrp as r')
            ->join('ccpetrp_detalle as d', static function ($join): void {
                $join->on('d.vigencia', '=', 'r.vigencia')->on('d.consvigencia', '=', 'r.consvigencia');
            })
            ->where('r.idcdp', $cdp->number)
            ->where('r.vigenciacdp', $cdp->fiscalYear)
            ->where('r.tipo_mov', '201')
            ->where('r.estado', '<>', 'N')
            ->groupBy('r.consvigencia', 'r.tercero')
            ->havingRaw("SUM(IF(d.tipo_mov LIKE '4%', -d.valor, d.valor)) > 0")
            ->orderBy('r.consvigencia')
            ->get(['r.consvigencia', 'r.tercero']);

        $registered = [];
        foreach ($rows as $row) {
            $registered[trim((string) $row->tercero)][] = (int) $row->consvigencia;
        }

        return $registered;
    }

    /**
     * Cada rubro que gastan los funcionarios, con su saldo en el CDP, lo que
     * suman y los nombres para mostrarlo.
     *
     * @param  list<FuncionarioRpNomina>  $employees
     * @return array<string, array{account: string, source: string, budgetSection: string, program: string, project: string, balance: float, value: float, names: array{account: string, source: string, budgetSection: string, project: string}}>
     */
    public function rubros(CdpNominaPorRegistrar $cdp, array $employees): array
    {
        $sections = array_column($this->catalog->budgetSections(), 'name', 'code');
        $rubros = [];
        foreach ($employees as $employee) {
            foreach ($employee->lines as $line) {
                $cdpLine = $line->cdpLine;
                $rubros[$line->balanceKey()] ??= [
                    'account' => $cdpLine->account,
                    'source' => $cdpLine->source,
                    'budgetSection' => $cdpLine->budgetSection,
                    'program' => $cdpLine->program,
                    'project' => $cdpLine->project,
                    'balance' => $this->balances->balance($cdp->number, $cdp->fiscalYear, "{$cdp->fiscalYear}-12-31", $cdpLine),
                    'value' => 0.0,
                    'names' => [
                        'account' => (string) ($this->catalog->findAccount($cdpLine->account)['name'] ?? ''),
                        'source' => (string) $this->catalog->sourceName($cdpLine->source),
                        'budgetSection' => (string) ($sections[$cdpLine->budgetSection] ?? ''),
                        'project' => $cdpLine->project === '' ? '' : (string) $this->catalog->projectName($cdpLine->project),
                    ],
                ];
                $rubros[$line->balanceKey()]['value'] = round($rubros[$line->balanceKey()]['value'] + $line->value, 2);
            }
        }

        return $rubros;
    }

    /**
     * @return array<string, non-empty-list<LineaCdp>>
     */
    private function cdpLines(CdpNominaPorRegistrar $cdp): array
    {
        $rows = $this->db->table('ccpetcdp_detalle')
            ->where('vigencia', $cdp->fiscalYear)
            ->where('tipo_mov', '201')
            ->where('consvigencia', $cdp->number)
            ->orderBy('id_cdpdetalle')
            ->get();

        $lines = [];
        foreach ($rows as $row) {
            $line = LineaCdp::fromRow((array) $row);
            $lines[LineaRpNomina::key($line->account, $line->source, $line->budgetSection, $line->program, $line->project)][] = $line;
        }

        return $lines;
    }

    /**
     * Las cuentas bancarias por documento; un documento sin tercero no aparece.
     *
     * @param  list<string>  $documents
     * @return array<array-key, list<array{number: string, bankName: string}>>
     */
    private function bankAccounts(array $documents): array
    {
        $rows = $this->db->table('terceros as t')
            ->leftJoin('teso_cuentas_terceros as c', 'c.id_tercero', '=', 't.id_tercero')
            ->leftJoin('hum_bancosfun as b', 'b.codigo', '=', 'c.codigo_banco')
            ->whereIn('t.cedulanit', $documents)
            ->orderBy('c.id')
            ->get(['t.cedulanit', 'c.numero_cuenta', 'b.nombre']);

        $accounts = [];
        foreach ($rows as $row) {
            $document = trim((string) $row->cedulanit);
            $accounts[$document] ??= [];
            $number = trim((string) $row->numero_cuenta);
            if ($number !== '' && ! in_array($number, array_column($accounts[$document], 'number'), true)) {
                $accounts[$document][] = ['number' => $number, 'bankName' => (string) $row->nombre];
            }
        }

        return $accounts;
    }
}
