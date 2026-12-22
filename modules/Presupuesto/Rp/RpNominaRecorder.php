<?php

declare(strict_types=1);

namespace Modules\Presupuesto\Rp;

use App\Audit\AuditAction;
use Illuminate\Database\Connection;
use Modules\Presupuesto\Cdp\AuditoriaCdp;
use Modules\Presupuesto\Cdp\AuditoriaCdpLog;

/**
 * Hace los RP (201) de un CDP de nómina, uno por funcionario con números
 * seguidos, como RegistroPresupuestalModel::insertDatos(), en una sola
 * transacción: cada RP con sus líneas, su cuenta bancaria, el vínculo con la
 * nómina en `hum_nom_cdp_rp` (una fila por RP) y las auditorías.
 *
 * Diferencias deliberadas, cada una con su prueba: los valores y rubros se
 * leen del CDP (el legacy guardaba los del navegador, incluido el saldo); lo
 * que suman los funcionarios no puede pasar del saldo de cada rubro; la
 * fecha es de la vigencia del CDP y sigue `configbasica.restriccion_fechas`,
 * como el RP básico; el número se toma con bloqueo; la cuenta bancaria tiene
 * que ser del funcionario y solo puede faltar si no tiene ninguna; el saldo
 * de cada RP es su valor y no el de todo el CDP; los vínculos de los
 * funcionarios que ya tenían RP se conservan; y ya no se aprueba el registro
 * de contrato cuyo código coincida con el contrato escrito, que es el número
 * de la liquidación.
 */
final readonly class RpNominaRecorder
{
    public function __construct(private Connection $db, private CdpNominaPorRegistrarQuery $cdps)
    {
    }

    /**
     * @return non-empty-list<int> los números de los RP
     *
     * @throws InvalidRpNomina
     */
    public function create(RpNomina $rp, string $userLogin, AuditoriaCdp $audit): array
    {
        return $this->db->transaction(function () use ($rp, $userLogin, $audit): array {
            $fiscalYear = $rp->fiscalYear();
            $number = (new ConsecutivoRp($this->db))->reserve($fiscalYear);
            $cdp = $this->cdps->find($fiscalYear, $rp->cdpNumber, lock: true);
            $this->assertDate($rp, $cdp);
            $employees = $this->cdps->employees($cdp);
            $this->assertEmployees($rp, $employees);
            $this->assertBalances($cdp, $employees);

            $link = $this->replaceableLink($cdp);
            $numbers = [];
            foreach ($employees as $employee) {
                $this->insertRp($rp, $employee, $number, $userLogin);
                $this->db->table('hum_nom_cdp_rp')->insert([
                    'nomina' => $cdp->payrollId, 'cdp' => $cdp->number, 'rp' => $number, 'codaprobado' => $link->codaprobado,
                    'vigencia' => $fiscalYear, 'estado' => 'S', 'solicitud' => $link->solicitud,
                ]);
                (new AuditoriaCdpLog($this->db, AuditoriaCdpLog::RP))->record($audit, AuditAction::Create, 'Crear', $number, (new AuditoriaRpDetalle($this->db))->created($fiscalYear, $number));
                $numbers[] = $number++;
            }

            return $numbers;
        });
    }

    /**
     * @throws InvalidRpNomina
     */
    private function assertDate(RpNomina $rp, CdpNominaPorRegistrar $cdp): void
    {
        if ($rp->date < $cdp->date) {
            throw new InvalidRpNomina('La fecha del RP no puede ser anterior a la del CDP ('.self::dmy($cdp->date).').');
        }
        $minimum = $this->cdps->minimumDate($cdp);
        if ($rp->date < $minimum) {
            throw new InvalidRpNomina('La fecha del RP no puede ser anterior a la del último RP creado ('.self::dmy($minimum).').');
        }
    }

    /**
     * @param  list<FuncionarioRpNomina>  $employees
     *
     * @throws InvalidRpNomina
     */
    private function assertEmployees(RpNomina $rp, array $employees): void
    {
        if ($employees === []) {
            throw new InvalidRpNomina("El CDP {$rp->cdpNumber} no tiene funcionarios por registrar.");
        }
        $documents = array_map(static fn (FuncionarioRpNomina $employee): string => $employee->document, $employees);
        $posted = array_map(strval(...), array_keys($rp->bankAccounts));
        if (array_diff($documents, $posted) !== [] || array_diff($posted, $documents) !== []) {
            throw new InvalidRpNomina('Los funcionarios por registrar cambiaron desde que se abrió el CDP. Escójalo otra vez.');
        }

        foreach ($employees as $employee) {
            $who = "{$employee->name} ({$employee->document})";
            if (! $employee->isThirdParty) {
                throw new InvalidRpNomina("{$who} no está creado como tercero.");
            }
            if ($employee->total() <= 0) {
                throw new InvalidRpNomina("{$who} no tiene valor para registrar.");
            }
            $account = $rp->bankAccounts[$employee->document];
            if ($account === '' && $employee->bankAccounts !== []) {
                throw new InvalidRpNomina("Falta escoger la cuenta bancaria de {$who}.");
            }
            if ($account !== '' && ! in_array($account, array_column($employee->bankAccounts, 'number'), true)) {
                throw new InvalidRpNomina("La cuenta bancaria {$account} no es de {$who}.");
            }
        }
    }

    /**
     * @param  list<FuncionarioRpNomina>  $employees
     *
     * @throws InvalidRpNomina
     */
    private function assertBalances(CdpNominaPorRegistrar $cdp, array $employees): void
    {
        foreach ($this->cdps->rubros($cdp, $employees) as $rubro) {
            if ($rubro['value'] > round($rubro['balance'], 2)) {
                throw new InvalidRpNomina("La cuenta {$rubro['account']}, fuente {$rubro['source']}, tiene un saldo de \$".self::money($rubro['balance'])." en el CDP {$cdp->number} y los funcionarios necesitan \$".self::money($rubro['value']).'.');
            }
        }
    }

    /**
     * Quita los vínculos que los RP nuevos reemplazan (el del CDP sin RP y
     * los de RP que ya no están vigentes) y devuelve los datos que se copian.
     *
     * @return object{codaprobado: float, solicitud: int}
     */
    private function replaceableLink(CdpNominaPorRegistrar $cdp): object
    {
        $links = $this->cdps->links($cdp->fiscalYear, $cdp->number);
        $link = (clone $links)->orderBy('id')->first(['codaprobado', 'solicitud']);
        $current = array_merge(...array_values($this->cdps->registered($cdp)));
        $links->whereNotIn('rp', $current)->delete();

        return $link;
    }

    private function insertRp(RpNomina $rp, FuncionarioRpNomina $employee, int $number, string $userLogin): void
    {
        $fiscalYear = $rp->fiscalYear();
        $total = $employee->total();
        $this->db->table('ccpetrp')->insert([
            'vigencia' => $fiscalYear, 'consvigencia' => $number, 'idcdp' => $rp->cdpNumber, 'estado' => 'S', 'fecha' => $rp->date,
            'tercero' => $employee->document, 'valor' => $total, 'saldo' => $total, 'contrato' => $rp->contract,
            'vigenciacdp' => $fiscalYear, 'tipo_mov' => '201', 'detalle' => $rp->purpose, 'user' => $userLogin, 'supervisor' => '',
        ]);
        $this->db->table('ccpetrp_banco')->insert([
            'vigencia' => $fiscalYear, 'consvigencia' => (string) $number, 'banco' => $rp->bankAccounts[$employee->document], 'estado' => 'S',
        ]);
        foreach ($employee->lines as $line) {
            $cdpLine = $line->cdpLine;
            $this->db->table('ccpetrp_detalle')->insert([
                'vigencia' => $fiscalYear, 'consvigencia' => $number, 'cuenta' => $cdpLine->account, 'productoservicio' => $cdpLine->productOrService,
                'fuente' => $cdpLine->source, 'valor' => $line->value, 'estado' => 'S', 'saldo' => $line->value, 'saldo_liberado' => 0,
                'tipo_mov' => '201', 'indicador_producto' => $cdpLine->program, 'medio_pago' => $cdpLine->paymentMethod,
                'codigo_vigenciag' => $cdpLine->expenseValidity, 'codigo_politicap' => '', 'bpim' => $cdpLine->project,
                'seccion_presupuestal' => $cdpLine->budgetSection, 'tipo_gasto' => $cdpLine->expenseType, 'divipola' => $cdpLine->divipola,
                'chip' => $cdpLine->chip, 'area' => $cdpLine->area, 'detalle_sectorial' => $cdpLine->sectoralDetail, 'meta' => $cdpLine->goal,
            ]);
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
