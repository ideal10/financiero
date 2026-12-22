<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Presupuesto\Rp;

use App\Audit\AuditContext;
use Modules\Presupuesto\Cdp\AuditoriaCdp;
use Modules\Presupuesto\Cdp\CdpBasicoCatalog;
use Modules\Presupuesto\Cdp\SaldoCdpQuery;
use Modules\Presupuesto\Rp\CdpNominaPorRegistrarQuery;
use Modules\Presupuesto\Rp\RpNomina;
use Modules\Presupuesto\Rp\RpNominaRecorder;

/**
 * El CDP 20 de 2026 (nómina 668, solicitud 103, del 10 de marzo): Ana (10)
 * con sueldo 600 y prima 150, y Luis (20) con sueldo 400, sobre
 * RpBasicoDatabase.
 */
trait RpNominaDatabase
{
    use RpBasicoDatabase;

    private const array SALARY = ['cuenta' => '2.1.1.01.01.001.01', 'fuente' => '1.2.1.0.00', 'tipo_gasto' => 'Funcionamiento', 'divipola' => '50223', 'chip' => '1'];

    private const array BONUS = ['cuenta' => '2.1.1.01.01.001.06', 'fuente' => '1.2.1.0.00', 'tipo_gasto' => 'Funcionamiento', 'divipola' => '50223', 'chip' => '1'];

    private function payrollRpDatabase(): void
    {
        $this->rpDatabase();
        $this->db->statement("CREATE TABLE `humnomina` ( `id_nom` int(11) NOT NULL AUTO_INCREMENT, `vigencia` varchar(4) NOT NULL, `estado` varchar(1) NOT NULL, `tipo` tinyint(4) NOT NULL DEFAULT 1, PRIMARY KEY (`id_nom`) )");
        $this->db->statement("CREATE TABLE `ccpetcdp_proyecto_aux` ( `idcdp` int(11) NOT NULL AUTO_INCREMENT, `vigencia` varchar(4) NOT NULL, `consvigencia` smallint(6) NOT NULL, `documento` varchar(30) NOT NULL, `codFuncionario` int(11) NOT NULL, `nomFuncionario` varchar(200) NOT NULL, `valor` double NOT NULL, `seccionPresu` varchar(4) NOT NULL, `cuentaPresu` varchar(30) NOT NULL, `proyecto` varchar(100) NOT NULL, `programatico` varchar(20) NOT NULL, `fuente` varchar(20) NOT NULL, `meta` varchar(200) NOT NULL, PRIMARY KEY (`idcdp`) )");
        $this->seed('configbasica', ['nit' => '800', 'restriccion_fechas' => 'S']);
        $this->seed('ccpet_funciones', ['id' => 5, 'nombre' => 'Rp']);
        $this->seedThirdParty('10', 'ANA RUIZ', '111', 1);
        $this->seedThirdParty('20', 'LUIS DIAZ', '', 2);
    }

    /**
     * @param  array<string, int|string>  $header
     */
    private function seedPayrollCdp(array $header = [], int $payrollType = 1, string $payrollState = 'S'): void
    {
        $header = ['consvigencia' => 20, 'fecha' => '2026-03-10', 'valor' => 1150, 'solicita' => 'Talento humano', 'objeto' => 'Nómina de marzo', ...$header];
        $number = (int) $header['consvigencia'];
        $payroll = 648 + $number;
        $this->seedCdpHeader($header);
        $this->seedCdpLine([...self::SALARY, 'consvigencia' => $number, 'valor' => 1000]);
        $this->seedCdpLine([...self::BONUS, 'consvigencia' => $number, 'valor' => 150]);
        $this->seed('humnomina', ['id_nom' => $payroll, 'vigencia' => '2026', 'estado' => $payrollState, 'tipo' => $payrollType]);
        $this->seed('hum_nom_cdp_rp', ['nomina' => $payroll, 'cdp' => $number, 'rp' => 0, 'codaprobado' => 4, 'vigencia' => 2026, 'estado' => 'S', 'solicitud' => 103]);
        $this->seedEmployeeLine(['consvigencia' => $number]);
        $this->seedEmployeeLine(['consvigencia' => $number, 'documento' => '20', 'codFuncionario' => 6, 'nomFuncionario' => 'LUIS DIAZ', 'valor' => 400]);
        $this->seedEmployeeLine(['consvigencia' => $number, 'cuentaPresu' => self::BONUS['cuenta'], 'valor' => 150]);
    }

    /**
     * @param  array<string, float|int|string>  $values
     */
    private function seedEmployeeLine(array $values = []): void
    {
        $this->seed('ccpetcdp_proyecto_aux', [
            'vigencia' => '2026', 'consvigencia' => 20, 'documento' => '10', 'codFuncionario' => 5, 'nomFuncionario' => 'ANA RUIZ', 'valor' => 600,
            'seccionPresu' => '16', 'cuentaPresu' => self::SALARY['cuenta'], 'proyecto' => '', 'programatico' => '', 'fuente' => self::SALARY['fuente'], 'meta' => '', ...$values,
        ]);
    }

    /**
     * @param  array<string, string>  $input
     */
    private function rp(array $input = []): RpNomina
    {
        return RpNomina::fromInput(['cdp' => '20', 'date' => '15/03/2026', 'contract' => 'LIQ-668', 'purpose' => 'Pago de marzo', 'bank_accounts' => '{"10":"111","20":""}', ...$input]);
    }

    private function query(): CdpNominaPorRegistrarQuery
    {
        return new CdpNominaPorRegistrarQuery($this->db, new SaldoCdpQuery($this->db), new CdpBasicoCatalog($this->db));
    }

    private function recorder(): RpNominaRecorder
    {
        return new RpNominaRecorder($this->db, $this->query());
    }

    private function audit(): AuditoriaCdp
    {
        return new AuditoriaCdp(new AuditContext(11, 6700, 77, '10.0.0.1', '2026-03-15 10:00:00'), '1006856875', 'Carlos Vega', 'REGISTRO PRESUPUESTAL');
    }
}
