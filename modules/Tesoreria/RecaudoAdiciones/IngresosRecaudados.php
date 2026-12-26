<?php

declare(strict_types=1);

namespace Modules\Tesoreria\RecaudoAdiciones;

use Illuminate\Database\Connection;
use Illuminate\Database\Query\Builder;

/**
 * Lo que ya se recaudó de los ingresos que adicionó un acto administrativo,
 * por Superávit fiscal o por Reservas. Las dos pantallas recaudan las mismas
 * adiciones (`ccpet_adiciones`) y la ejecución de ingresos suma las dos: lo
 * recaudado en una ya no se puede recaudar en la otra.
 */
final readonly class IngresosRecaudados
{
    public const string SURPLUS = 'tesosuperavit';

    public const string RESERVES = 'tesoreservas';

    private const string ACTIVE = 'S';

    /** Cada cabecera con su tabla de líneas, la llave que las une y las columnas de la sección y del medio de pago. */
    private const array DOCUMENTS = [
        self::SURPLUS => ['tesosuperavit_det', 'id_tesosuperavit', 'seccion_presupuestal', 'medio_pago'],
        self::RESERVES => ['tesoreservas_det', 'id_reserva', 'clasificacion', 'clasificador'],
    ];

    public function __construct(private Connection $db)
    {
    }

    /**
     * Lo que identifica un ingreso: las líneas no guardan el id de la adición,
     * así que se emparejan por estos datos.
     *
     * @param  array<string, mixed>|object  $row
     * @param  string  $account  la columna de la cuenta
     * @param  string  $validity  la columna de la vigencia del gasto
     */
    public static function keyOf(array|object $row, string $account, string $validity): string
    {
        $row = (array) $row;

        return implode('|', array_map(static fn (string $column): string => mb_strtoupper(trim((string) $row[$column])), [$account, 'fuente', 'seccion_presupuestal', 'medio_pago', $validity]));
    }

    /**
     * Lo recaudado de cada acto, para unirlo: id_acuerdo y recaudado.
     */
    public function byAgreement(): Builder
    {
        $documents = array_map(fn (string $document): Builder => $this->lines($document)->selectRaw('s.id_acuerdo, d.valor'), $this->documents());
        $all = array_shift($documents);
        foreach ($documents as $document) {
            $all->unionAll($document);
        }

        return $this->db->query()->fromSub($all, 't')->groupBy('t.id_acuerdo')->selectRaw('t.id_acuerdo, SUM(t.valor) AS recaudado');
    }

    /**
     * Lo recaudado de un acto, por ingreso (ver keyOf()).
     *
     * @param  string  $document  SURPLUS o RESERVES, si se deja por fuera el documento que se edita
     * @param  int  $number  el número de ese documento
     * @return array<string, float>
     */
    public function of(int $agreement, string $document = '', int $number = 0): array
    {
        $collected = [];
        foreach ($this->documents() as $table) {
            [, , $section, $medium] = self::DOCUMENTS[$table];
            $rows = $this->lines($table)->where('s.id_acuerdo', $agreement)
                ->when($table === $document, fn (Builder $others): Builder => $others->where('s.id', '!=', $number))
                ->get(['d.rubro', 'd.fuente', "d.{$section} as seccion_presupuestal", "d.{$medium} as medio_pago", 'd.vigencia_gasto', 'd.valor']);
            foreach ($rows as $row) {
                $key = self::keyOf($row, 'rubro', 'vigencia_gasto');
                $collected[$key] = ($collected[$key] ?? 0.0) + (float) $row->valor;
            }
        }

        return $collected;
    }

    private function lines(string $document): Builder
    {
        [$lines, $key] = self::DOCUMENTS[$document];

        return $this->db->table($lines.' as d')->join($document.' as s', 's.id', '=', 'd.'.$key)->where('s.estado', self::ACTIVE);
    }

    /**
     * Hay bases que no tienen las tablas de uno de los dos.
     *
     * @return non-empty-list<string>
     */
    private function documents(): array
    {
        $schema = $this->db->getSchemaBuilder();
        $existing = array_values(array_filter(array_keys(self::DOCUMENTS), static fn (string $document): bool => $schema->hasTable($document)));

        return $existing === [] ? [self::SURPLUS] : $existing;
    }
}
