<?php

declare(strict_types=1);

namespace Modules\Tesoreria\Parametrizacion;

use Illuminate\Database\Connection;
use Modules\Contabilidad\ProgramacionContable\MenuProgramacion;

/**
 * Lo que tiene parametrizado un concepto contable de Tesorería
 * (`conceptoscontables_det`, módulo 4), para mostrarlo a quien lo escoge en un
 * ingreso, una retención o una nota bancaria, y las páginas donde se crea y se modifica.
 *
 * Es solo informativo: cada proceso busca sus cuentas por su lado.
 */
final readonly class ConceptoContable
{
    /** La opción del menú de la que cuelgan esas páginas, con sus permisos. */
    public const string MENU_OPTION = MenuProgramacion::RUTA.'/menu';

    public const string MENU_PATH = 'Parametrización › Contabilidad › Programación contable › Tesorería';

    /** tipo => cómo se llama, para qué sirve y su TipoConcepto::$ruta. */
    private const array TYPES = [
        'C' => ['Concepto de ingresos', 'Cuentas con las que se liquida y se recauda el ingreso.', 'tesoreria-ingresos'],
        'RI' => ['Concepto de ingreso', 'Cuenta donde queda lo que se descuenta en el pago.', 'tesoreria-retencion-ingresos'],
        'RE' => ['Concepto de causación', 'Cuenta con la que se reconoce el ingreso propio de la entidad.', 'tesoreria-retencion-causacion'],
        'SR' => ['Concepto SGR', 'Cuenta que se usa con los recursos de regalías.', 'tesoreria-retencion-sgr'],
        'GB' => ['Concepto de notas bancarias', 'Cuenta contra la que se contabiliza lo que cobra o abona el banco.', 'tesoreria-notas-bancarias'],
    ];

    /**
     * @param  string  $today  Y-m-d
     */
    public function __construct(private Connection $db, private string $today)
    {
    }

    /**
     * Lo que se dice de cada tipo y dónde se administra.
     *
     * @param  list<string>  $types
     * @return array<string, array{name: string, purpose: string, create: string, edit: string}>
     */
    public static function types(array $types): array
    {
        $described = [];
        foreach ($types as $type) {
            [$name, $purpose, $concept] = self::TYPES[$type];
            $described[$type] = ['name' => $name, 'purpose' => $purpose, 'create' => MenuProgramacion::RUTA."/conceptos/{$concept}/crear", 'edit' => MenuProgramacion::RUTA."/conceptos/{$concept}/ver/"];
        }

        return $described;
    }

    /**
     * Las cuentas activas del concepto: `current`, las que rigen hoy, y
     * `others`, las anteriores y las que empiezan después, la más nueva
     * primero. Null si el concepto no existe.
     *
     * En los ingresos (C) rigen juntas todas las de la última fecha; en las
     * retenciones y las notas bancarias, la última de cada centro de costo y
     * lado (CuentasConcepto).
     *
     * @return array{type: string, code: string, name: string, current: list<array<string, mixed>>, others: list<array<string, mixed>>}|null
     */
    public function find(string $type, string $code): ?array
    {
        if (! isset(self::TYPES[$type]) || $code === '') {
            return null;
        }
        $concept = $this->db->table('conceptoscontables')->select('codigo', 'nombre')->where('modulo', '4')->where('tipo', $type)->where('codigo', $code)->first();
        if ($concept === null) {
            return null;
        }

        $rows = $this->db->table('conceptoscontables_det as d')
            ->leftJoin('cuentasnicsp as n', 'n.cuenta', '=', 'd.cuenta')
            ->leftJoin('centrocosto as c', 'c.id_cc', '=', 'd.cc')
            ->select('d.cuenta', 'd.cc', 'd.debito', 'd.fechainicial', 'n.nombre as cuenta_nombre', 'c.nombre as cc_nombre')
            ->where('d.estado', 'S')->where('d.modulo', '4')->where('d.tipo', $type)->where('d.codigo', $code)->where('d.cuenta', '<>', '')
            ->orderByDesc('d.fechainicial')->orderByDesc('d.id_det')
            ->get()->all();

        $current = $others = $inForce = [];
        foreach ($rows as $row) {
            $date = (string) $row->fechainicial;
            $isDebit = (string) $row->debito === 'S';
            $account = [
                'account' => (string) $row->cuenta,
                'name' => $row->cuenta_nombre === null ? '' : (string) $row->cuenta_nombre,
                'exists' => $row->cuenta_nombre !== null,
                'cost_center' => (string) $row->cc,
                'cost_center_name' => (string) $row->cc_nombre,
                'side' => $isDebit ? 'debit' : 'credit',
                'starts_on' => $date,
                'upcoming' => $date > $this->today,
            ];
            $key = $type === 'C' ? '' : $row->cc.'|'.$account['side'];
            if ($account['upcoming'] || (isset($inForce[$key]) && ($type !== 'C' || $inForce[$key] !== $date))) {
                $others[] = $account;

                continue;
            }
            $inForce[$key] = $date;
            $current[] = $account;
        }

        return ['type' => $type, 'code' => (string) $concept->codigo, 'name' => (string) $concept->nombre, 'current' => $current, 'others' => $others];
    }
}
