<?php

declare(strict_types=1);

namespace Modules\Contabilidad\ProgramacionContable;

use App\Audit\AuditAction;
use App\Audit\AuditContext;
use App\Audit\AuditDetail;
use App\Audit\AuditEntry;
use App\Audit\ConnectionAuditLog;
use Illuminate\Database\Connection;
use Modules\Contabilidad\EntradaParametro;
use Modules\Contabilidad\InvalidParametro;

/**
 * Los conceptos contables de cada cuenta de gasto CCPET
 * (`ccpetcuentas_concepto_contable`): el general, con el que se causa, y el de
 * nómina. Cada cambio deja la fila anterior en estado N y agrega otra.
 */
final readonly class ConceptosCcpet
{
    private const string FUNCION = 'Conceptos de las cuentas CCPET';

    /** Comienzo de la cuenta => tipo del concepto general. */
    private const array GENERAL = [
        '2.1.1.01' => 'F', '2.1.2' => 'F2', '2.1.3' => 'F3', '2.1.4' => 'F4', '2.1.5' => 'F5', '2.1.6' => 'F6', '2.1.7' => 'F7', '2.1.8' => 'F8',
        '2.2.1' => 'S1', '2.2.2' => 'S2',
        '2.3.1.01' => 'IN', '2.3.2' => 'I2', '2.3.3' => 'I3', '2.3.4' => 'I4', '2.3.5' => 'I5', '2.3.6' => 'I6', '2.3.7' => 'I7', '2.3.8' => 'I8',
        '2.4.5' => 'G1',
    ];

    /** Comienzo de la cuenta => tipo del concepto de nómina. */
    private const array NOMINA = [
        '2.1.1.01' => 'F', '2.1.1.02' => 'FT', '2.1.3' => 'F', '2.1.7' => 'F',
        '2.3.1.01' => 'IN', '2.3.1.02' => 'IT', '2.3.7' => 'IN',
        '2.4.1.01' => 'CP', '2.4.1.02' => 'CT',
    ];

    public function __construct(private Connection $db)
    {
    }

    /**
     * Las cuentas de la última versión del catálogo, en su orden, con los
     * conceptos que tienen. `clasifica` dice si los lleva o si solo agrupa.
     *
     * @return list<array{cuenta: string, nombre: string, clasifica: bool, tipoGeneral: string, tipoNomina: string, general: string, nomina: string}>
     */
    public function cuentas(): array
    {
        $guardados = $this->guardados();

        return $this->db->table('cuentasccpet')->where('version', $this->db->table('cuentasccpet')->max('version'))->orderBy('id')
            ->get(['codigo', 'nombre', 'tipo', 'codigo_auxiliar', 'nombre_auxiliar'])
            ->map(static function (object $fila) use ($guardados): array {
                $conAuxiliar = (string) $fila->codigo_auxiliar !== '';
                $cuenta = $fila->codigo.($conAuxiliar ? '-'.$fila->codigo_auxiliar : '');
                $clasifica = $fila->tipo === 'C';

                return [
                    'cuenta' => $cuenta, 'nombre' => trim($fila->nombre.($conAuxiliar ? '-'.$fila->nombre_auxiliar : '')), 'clasifica' => $clasifica,
                    'tipoGeneral' => $clasifica ? self::tipo(self::GENERAL, $cuenta) : '', 'tipoNomina' => $clasifica ? self::tipo(self::NOMINA, $cuenta) : '',
                    'general' => $guardados['c'.$cuenta]['general'] ?? '', 'nomina' => $guardados['c'.$cuenta]['nomina'] ?? '',
                ];
            })->all();
    }

    /**
     * Los conceptos que se pueden escoger, por tipo.
     *
     * @return array<string, list<array{codigo: string, nombre: string}>>
     */
    public function conceptos(): array
    {
        $conceptos = [];
        foreach (array_unique([...self::GENERAL, ...array_values(self::NOMINA)]) as $tipo) {
            $conceptos[$tipo] = $this->db->table('conceptoscontables')->where(TipoConcepto::deGasto($tipo)->llave())->orderBy('codigo')->get(['codigo', 'nombre'])
                ->map(static fn (object $fila): array => ['codigo' => (string) $fila->codigo, 'nombre' => trim((string) $fila->nombre)])->all();
        }

        return $conceptos;
    }

    /**
     * @param  array<string, mixed>  $entrada  filas, una lista en JSON de {cuenta, general, nomina} con las que cambian
     * @return bool false si no había cambios: no escribe nada
     *
     * @throws InvalidParametro
     */
    public function guardar(array $entrada, AuditContext $auditoria): bool
    {
        $filas = (new EntradaParametro($entrada))->filas('filas');

        return $this->db->transaction(function () use ($filas, $auditoria): bool {
            $this->db->table('ccpetcuentas_concepto_contable')->where('estado', 'S')->lockForUpdate()->get(['id']);
            $cuentas = [];
            foreach ($this->cuentas() as $cuenta) {
                $cuentas['c'.$cuenta['cuenta']] = $cuenta;
            }
            $conceptos = $this->conceptos();
            $cambios = [];
            foreach ($filas as $fila) {
                $cuenta = $cuentas['c'.$fila->texto('cuenta')] ?? null;
                if ($cuenta === null || ! $cuenta['clasifica']) {
                    throw new InvalidParametro("La cuenta {$fila->texto('cuenta')} no lleva conceptos contables.", 'filas');
                }
                [$general, $nomina] = [$fila->texto('general'), $fila->texto('nomina')];
                if ($general === $cuenta['general'] && $nomina === $cuenta['nomina']) {
                    continue;
                }
                $this->exigir($conceptos, $cuenta, 'general', $general);
                $this->exigir($conceptos, $cuenta, 'nomina', $nomina);

                $this->db->table('ccpetcuentas_concepto_contable')->where('cuenta_p', $cuenta['cuenta'])->where('estado', 'S')->update(['estado' => 'N']);
                if ($general !== '' || $nomina !== '') {
                    $this->db->table('ccpetcuentas_concepto_contable')->insert([
                        'cuenta_p' => $cuenta['cuenta'], 'concepto_cont' => $general, 'concepto_nom' => $nomina, 'fecha' => $auditoria->recordedAt, 'estado' => 'S',
                        // Un solo tipo para los dos: manda el de nómina, porque sin él la nómina no encuentra la cuenta.
                        'tipo' => $nomina !== '' && $cuenta['tipoNomina'] !== '' ? $cuenta['tipoNomina'] : ($cuenta['tipoGeneral'] ?: $cuenta['tipoNomina']),
                    ]);
                }
                $cambios[] = [$cuenta['cuenta'], $cuenta['general'] ?: AuditDetail::EMPTY, $general ?: AuditDetail::EMPTY, $cuenta['nomina'] ?: AuditDetail::EMPTY, $nomina ?: AuditDetail::EMPTY];
            }
            if ($cambios === []) {
                return false;
            }
            (new ConnectionAuditLog($this->db))->record(new AuditEntry($auditoria, AuditAction::Edit, self::FUNCION, '', new AuditDetail(
                ['Cuentas que cambiaron' => (string) count($cambios)],
                ['Cuenta', 'General antes', 'General después', 'Nómina antes', 'Nómina después'],
                $cambios,
            )));

            return true;
        });
    }

    /**
     * @param  array<string, list<array{codigo: string, nombre: string}>>  $conceptos
     * @param  array<string, bool|string>  $cuenta
     */
    private function exigir(array $conceptos, array $cuenta, string $campo, string $codigo): void
    {
        $tipo = $campo === 'general' ? $cuenta['tipoGeneral'] : $cuenta['tipoNomina'];
        if ($codigo !== '' && $codigo !== $cuenta[$campo] && ! in_array($codigo, array_column($conceptos[$tipo] ?? [], 'codigo'), true)) {
            throw new InvalidParametro("Cuenta {$cuenta['cuenta']}: el concepto {$codigo} no existe entre los suyos.", 'filas');
        }
    }

    /**
     * @param  array<string, string>  $tipos
     */
    private static function tipo(array $tipos, string $cuenta): string
    {
        return array_find($tipos, static fn (string $tipo, string $comienzo): bool => $cuenta === $comienzo || str_starts_with($cuenta, $comienzo.'.')) ?? '';
    }

    /**
     * @return array<string, array{general: string, nomina: string}>  por la cuenta, con "c" delante
     */
    private function guardados(): array
    {
        // Quedaron conceptos guardados como el texto "null".
        $codigo = static fn (mixed $valor): string => in_array($valor, [null, 'null'], true) ? '' : trim((string) $valor);
        $guardados = [];
        foreach ($this->db->table('ccpetcuentas_concepto_contable')->where('estado', 'S')->orderBy('id')->get() as $fila) {
            $guardados['c'.$fila->cuenta_p] = ['general' => $codigo($fila->concepto_cont), 'nomina' => $codigo($fila->concepto_nom)];
        }

        return $guardados;
    }
}
