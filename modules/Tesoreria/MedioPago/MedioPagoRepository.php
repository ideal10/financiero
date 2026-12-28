<?php

declare(strict_types=1);

namespace Modules\Tesoreria\MedioPago;

use Illuminate\Database\Connection;
use Modules\Tesoreria\Parametrizacion\Anomalia;
use Modules\Tesoreria\Parametrizacion\FiltroListado;
use Modules\Tesoreria\Tercero\TerceroRecord;

/**
 * Los medios de pago de Tesorería (`tesomediodepago`) y de Nómina
 * (`tesomediodepagossf`) en una sola lista, con lo que está mal en cada uno y
 * dónde se usan.
 */
final readonly class MedioPagoRepository
{
    /** El filtro propio de Buscar (FiltroListado). */
    public const array FILTERS = ['use'];

    /** El ancho de `tesopagotercerosvigant.mediopago`: tres cifras. */
    private const int LAST_NUMBER = 999;

    public function __construct(private Connection $db)
    {
    }

    /**
     * Primero los de Tesorería, por número.
     *
     * @return list<array{code: string, number: int, name: string, search: string, use: string, use_label: string, account: string, account_name: string, third_party: string, third_party_name: string, active: bool, uses: int, anomalies: list<array{type: string, message: string, error: bool}>}>
     */
    public function search(FiltroListado $filter = new FiltroListado()): array
    {
        $found = [];
        foreach ($this->all() as $medio) {
            $anomalias = $this->diagnose($medio);
            $accountName = $this->accountName($medio->account);
            $thirdPartyName = $this->thirdPartyName($medio->thirdParty);
            $row = [
                'code' => $medio->code(),
                'number' => $medio->number,
                'name' => $medio->name,
                'search' => implode(' ', [$medio->name, $medio->account, $accountName, $medio->thirdParty, $thirdPartyName]),
                'use' => $medio->use->value,
                'use_label' => $medio->use->label(),
                'account' => $medio->account,
                'account_name' => $accountName,
                'third_party' => $medio->thirdParty,
                'third_party_name' => $thirdPartyName,
                'active' => $medio->isActive,
                'uses' => array_sum(array_column($this->uses($medio), 'documents')),
                'anomalies' => array_map(static fn (Anomalia $anomalia): array => $anomalia->toArray(), $anomalias),
            ];
            if ($filter->matches($medio->code(), $row['search'], $medio->isActive, $anomalias, $row)) {
                $found[] = $row;
            }
        }

        return $found;
    }

    /**
     * @param  string  $code  el uso y el número (MedioPago::code())
     */
    public function find(string $code): ?MedioPago
    {
        [$use, $number] = MedioPago::parseCode($code) ?? [null, 0];
        $row = $use === null ? null : $this->db->table($use->table())->where('id', $number)->first();

        return $row === null ? null : MedioPago::fromRow($use, $row);
    }

    /**
     * @return list<Anomalia>
     */
    public function diagnose(MedioPago $medio): array
    {
        $thirdParty = $medio->thirdParty === '' ? null : $this->db->table('terceros')->where('cedulanit', $medio->thirdParty)->value('estado');

        return MedioPagoParametrizacion::diagnose(
            $medio,
            $this->db->table('cuentasnicsp')->where('cuenta', $medio->account)->first(['tipo', 'estado']),
            $thirdParty === null ? null : $thirdParty === 'S',
            $this->activeWithThirdParty($medio->thirdParty, $medio->use, $medio->number),
            $this->db->table('tesobancosctas')->where('cuenta', $medio->account)->exists(),
            $this->db->table($medio->use->table())->where('id', $medio->number)->count() > 1,
        );
    }

    /**
     * En qué documentos activos está, por clase de documento; no vienen las que no lo usan.
     *
     * @return list<array{label: string, documents: int, last: string, value: float}>
     */
    public function uses(MedioPago $medio): array
    {
        $number = (string) $medio->number;
        $queries = $medio->use === UsoMedio::Nomina ? [
            'Descuentos de nómina' => $this->db->table('humretenempleados')->where('modo_pago', 'SSF')->where('id_retencion', $number)
                ->selectRaw('COUNT(*) AS documentos, MAX(fecha) AS ultimo, SUM(deuda) AS valor'),
        ] : [
            'Egresos' => $this->db->table('tesoegresos')->where('pago', '')->where('tipo_propa', $number)->where('tipo_mov', '201')->where('estado', 'S')
                ->selectRaw('COUNT(*) AS documentos, MAX(fecha) AS ultimo, SUM(valorpago) AS valor'),
            'Egresos no presupuestales' => $this->db->table('tesopagotercerosvigant')->where('mediopago', $number)->where('estado', 'S')
                ->selectRaw('COUNT(*) AS documentos, MAX(fecha) AS ultimo, SUM(valor) AS valor'),
            'Recaudos de transferencias' => $this->db->table('tesorecaudotransferencia')->where('ncuentaban', $medio->thirdParty)->where('ncuentaban', '<>', '')->where('tipo_mov', '101')->where('estado', 'S')
                ->selectRaw('COUNT(*) AS documentos, MAX(fecha) AS ultimo, SUM(valortotal) AS valor'),
            'Recaudos del SGR' => $this->db->table('tesorecaudotransferenciasgr_det as d')->join('tesorecaudotransferenciasgr as c', 'c.id_recaudo', '=', 'd.id_recaudo')
                ->where('d.ingreso', $number)->where('c.tipo_mov', '101')->where('c.estado', 'S')
                ->selectRaw('COUNT(DISTINCT c.id_recaudo) AS documentos, MAX(c.fecha) AS ultimo, SUM(d.valor) AS valor'),
        ];

        $uses = [];
        foreach ($queries as $label => $query) {
            $row = $query->first();
            if ((int) $row->documentos > 0) {
                $uses[] = ['label' => $label, 'documents' => (int) $row->documentos, 'last' => (string) $row->ultimo, 'value' => round((float) $row->valor, 2)];
            }
        }

        return $uses;
    }

    /** Si algún recaudo, aun anulado, guardó ese tercero como su medio: entonces no cambia. */
    public function thirdPartyIsUsed(string $document): bool
    {
        return $document !== '' && $this->db->table('tesorecaudotransferencia')->where('ncuentaban', $document)->exists();
    }

    /**
     * Los nombres de los otros medios activos de Tesorería con ese tercero.
     *
     * @return list<string>
     */
    public function activeWithThirdParty(string $document, UsoMedio $use, int $except = 0): array
    {
        return $document === '' || ! $use->hasThirdParty() ? [] : $this->db->table($use->table())->where('tercero', $document)->where('estado', 'S')->where('id', '<>', $except)
            ->orderBy('id')->pluck('nombre')->map(static fn (mixed $name): string => trim((string) $name))->all();
    }

    /** El número del otro que ya tiene ese nombre en el mismo uso, o null. */
    public function numberNamed(string $name, UsoMedio $use, int $except = 0): ?int
    {
        $number = $this->db->table($use->table())->whereRaw('TRIM(nombre) = ?', [$name])->where('id', '<>', $except)->value('id');

        return $number === null ? null : (int) $number;
    }

    /**
     * El número que tomará Crear: el mayor más uno; se calcula otra vez al
     * guardar. En Nómina se salta los de las variables de descuento: la
     * declaración de retenciones no distingue un medio de una variable con el
     * mismo código.
     *
     * @throws InvalidMedioPago cuando se acaban
     */
    public function nextNumber(UsoMedio $use): int
    {
        $next = 1 + (int) $this->db->table($use->table())->max('id');
        while ($use === UsoMedio::Nomina && $this->db->table('humvariablesretenciones')->where('codigo', (string) $next)->exists()) {
            $next++;
        }
        if ($next > self::LAST_NUMBER) {
            throw new InvalidMedioPago('No quedan números disponibles: los documentos solo guardan tres cifras. Use uno inactivo.');
        }

        return $next;
    }

    public function isPostable(string $account): bool
    {
        return $this->db->table('cuentasnicsp')->where('cuenta', $account)->where('tipo', 'Auxiliar')->where('estado', 'S')->exists();
    }

    public function isActiveThirdParty(string $document): bool
    {
        return $this->db->table('terceros')->where('cedulanit', $document)->where('estado', 'S')->exists();
    }

    public function accountName(string $account): string
    {
        return trim((string) $this->db->table('cuentasnicsp')->where('cuenta', $account)->value('nombre'));
    }

    public function thirdPartyName(string $document): string
    {
        $row = $document === '' ? null : $this->db->table('terceros')->where('cedulanit', $document)->first(TerceroRecord::NAME_COLUMNS);

        return $row === null ? '' : TerceroRecord::name($row);
    }

    /**
     * El anterior y el siguiente en el orden de Buscar, para las flechas de Ver.
     *
     * @return array{previous: string|null, next: string|null}
     */
    public function neighbors(MedioPago $medio): array
    {
        $codes = array_values(array_unique(array_map(static fn (MedioPago $other): string => $other->code(), $this->all())));
        $position = (int) array_search($medio->code(), $codes, true);

        return ['previous' => $codes[$position - 1] ?? null, 'next' => $codes[$position + 1] ?? null];
    }

    /**
     * @return list<MedioPago>
     */
    private function all(): array
    {
        return array_merge(...array_map(
            fn (UsoMedio $use): array => array_map(static fn (object $row): MedioPago => MedioPago::fromRow($use, $row), $this->db->table($use->table())->orderBy('id')->get()->all()),
            UsoMedio::cases(),
        ));
    }
}
