<?php

declare(strict_types=1);

namespace Modules\Contabilidad\CentroCostoSeccion;

use App\Audit\AuditAction;
use App\Audit\AuditContext;
use App\Audit\AuditDetail;
use App\Audit\AuditEntry;
use App\Audit\ConnectionAuditLog;
use Illuminate\Database\Connection;
use Modules\Contabilidad\EntradaParametro;
use Modules\Contabilidad\InvalidParametro;

/**
 * Guarda con qué sección presupuestal va cada centro de costo, con su auditoría
 * (docs/es/contabilidad/parametros-union-centro-costo.md).
 */
final readonly class UnionRecorder
{
    private const string FUNCION = 'Unión centro de costo y sección presupuestal';

    public function __construct(private Connection $db)
    {
    }

    /**
     * Quita las que ya no están y agrega las nuevas al final; las demás
     * conservan su lugar, porque varios procesos toman la primera.
     *
     * @param  array<string, mixed>  $entrada  uniones, una lista en JSON de {seccion, centro}
     * @return bool false si no había cambios: no escribe nada
     *
     * @throws InvalidParametro
     */
    public function guardar(array $entrada, AuditContext $auditoria): bool
    {
        $nuevas = self::leer($entrada);

        return $this->db->transaction(function () use ($nuevas, $auditoria): bool {
            $this->db->table('centrocostos_seccionpresupuestal')->lockForUpdate()->get(['id']);
            $uniones = new Uniones($this->db);
            [$secciones, $centros] = [$uniones->secciones(), $uniones->centros()];
            $antes = $uniones->todas();

            $quedan = [];
            $sobran = [];
            foreach ($antes as $fila) {
                $clave = self::clave($fila['seccion'], $fila['centro']);
                if (isset($nuevas[$clave]) && ! isset($quedan[$clave])) {
                    $quedan[$clave] = $fila;
                } else {
                    $sobran[] = $fila['id'];
                }
            }
            $agregadas = array_diff_key($nuevas, $quedan);
            if ($sobran === [] && $agregadas === []) {
                return false;
            }

            foreach ($agregadas as $union) {
                self::exigirActivo($secciones, $union['seccion'], 'La sección presupuestal');
                self::exigirActivo($centros, $union['centro'], 'El centro de costo');
            }
            $this->db->table('centrocostos_seccionpresupuestal')->whereIn('id', $sobran)->delete();
            foreach ($agregadas as $union) {
                $this->db->table('centrocostos_seccionpresupuestal')->insert(['id_sp' => (int) $union['seccion'], 'id_cc' => $union['centro']]);
            }

            $filas = static fn (array $lista): array => array_map(static fn (array $union): array => [self::texto($secciones, $union['seccion']), self::texto($centros, $union['centro'])], array_values($lista));
            (new ConnectionAuditLog($this->db))->record(new AuditEntry($auditoria, AuditAction::Edit, self::FUNCION, '', AuditDetail::changes([], [], [], ['Sección presupuestal', 'Centro de costo'], $filas($antes), $filas([...$quedan, ...$agregadas]))));

            return true;
        });
    }

    /**
     * @param  array<string, mixed>  $entrada
     * @return array<string, array{seccion: string, centro: string}>
     */
    private static function leer(array $entrada): array
    {
        $uniones = [];
        foreach ((new EntradaParametro($entrada))->filas('uniones') as $fila) {
            $union = ['seccion' => $fila->texto('seccion'), 'centro' => $fila->texto('centro')];
            if ($union['seccion'] === '' || $union['centro'] === '') {
                throw new InvalidParametro('Complete cada fila o quítela.', 'uniones');
            }
            $clave = self::clave($union['seccion'], $union['centro']);
            if (isset($uniones[$clave])) {
                throw new InvalidParametro("La sección {$union['seccion']} con el centro {$union['centro']} está repetida.", 'uniones');
            }
            $uniones[$clave] = $union;
        }

        return $uniones;
    }

    /** La sección se compara como número, que es como se guarda. */
    private static function clave(string $seccion, string $centro): string
    {
        return (int) $seccion.'|'.$centro;
    }

    /**
     * @param  list<array{codigo: string, nombre: string, activo: bool}>  $opciones
     */
    private static function exigirActivo(array $opciones, string $codigo, string $que): void
    {
        foreach ($opciones as $opcion) {
            if ($opcion['codigo'] === $codigo && $opcion['activo']) {
                return;
            }
        }
        throw new InvalidParametro("{$que} {$codigo} no existe o no está en uso.", 'uniones');
    }

    /**
     * @param  list<array{codigo: string, nombre: string, activo: bool}>  $opciones
     */
    private static function texto(array $opciones, string $codigo): string
    {
        return trim($codigo.' - '.(array_column($opciones, 'nombre', 'codigo')[$codigo] ?? ''), ' -');
    }
}
