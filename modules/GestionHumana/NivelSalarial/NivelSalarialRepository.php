<?php

declare(strict_types=1);

namespace Modules\GestionHumana\NivelSalarial;

use Illuminate\Database\Connection;
use Illuminate\Database\Query\Builder;

/**
 * Lee los niveles salariales y dice cuál salario rige en un año.
 */
final readonly class NivelSalarialRepository
{
    public const string TABLA = 'humnivelsalarial';

    public const string VALORES = 'hum_nivel_salarial_valores';

    public function __construct(private Connection $db)
    {
    }

    /**
     * El salario de un nivel en ese año, como subconsulta: es la única regla, y la
     * usan también las consultas antiguas de contratos. Rige el del año o, si no lo
     * tiene, el último anterior: al empezar el año se sigue pagando el salario
     * viejo hasta que sale el decreto. Antes del primer año registrado, ese.
     *
     * @param  string  $nivel  la columna con el id del nivel en la consulta que la contiene
     */
    public static function valorSql(int $vigencia, string $nivel = 's.id_nivel'): string
    {
        return self::vigenteSql('valor', $vigencia, $nivel);
    }

    /**
     * Los que cumplen los filtros, con el salario que rige ese año y desde cuándo.
     *
     * @param  string  $texto  parte del código o del nombre
     * @param  string  $estado  S, N o vacío para todos
     * @return list<array{id: int, nombre: string, valor: float, desde: int, estado: string}>
     */
    public function buscar(int $vigencia, string $texto = '', string $estado = ''): array
    {
        $contiene = '%'.addcslashes($texto, '\\%_').'%';

        return $this->db->table(self::TABLA.' AS s')
            ->when($texto !== '', static fn (Builder $q): Builder => $q->whereAny(['s.id_nivel', 's.nombre'], 'like', $contiene))
            ->when($estado !== '', static fn (Builder $q): Builder => $q->where('s.estado', $estado))
            ->select('s.id_nivel', 's.nombre', 's.estado')
            ->selectRaw(self::valorSql($vigencia).' AS valor, '.self::vigenteSql('vigencia', $vigencia, 's.id_nivel').' AS desde')
            ->orderBy('s.id_nivel')->get()
            ->map(static fn (object $fila): array => [
                'id' => (int) $fila->id_nivel, 'nombre' => (string) $fila->nombre, 'valor' => (float) $fila->valor, 'desde' => (int) $fila->desde, 'estado' => (string) $fila->estado,
            ])->all();
    }

    public function encontrar(int $id): ?NivelSalarial
    {
        $fila = $this->db->table(self::TABLA)->where('id_nivel', $id)->first();

        return $fila === null ? null : NivelSalarial::fromRow($fila, $this->db->table(self::VALORES)->where('nivel_id', $id)->orderBy('vigencia')->get());
    }

    /**
     * @return array{anterior: int, siguiente: int}  0 si no hay
     */
    public function vecinos(int $id): array
    {
        return [
            'anterior' => (int) $this->db->table(self::TABLA)->where('id_nivel', '<', $id)->max('id_nivel'),
            'siguiente' => (int) $this->db->table(self::TABLA)->where('id_nivel', '>', $id)->min('id_nivel'),
        ];
    }

    /**
     * @return list<string>  los cargos activos que lo tienen
     */
    public function cargos(int $id): array
    {
        return $this->db->table('planaccargos')->where('clasificacion', $id)->where('estado', 'S')->orderBy('codcargo')->pluck('nombrecargo')->all();
    }

    /** `<= … DESC` deja de primeras las que ya rigen; de ellas, o de las futuras, la más cercana. */
    private static function vigenteSql(string $columna, int $vigencia, string $nivel): string
    {
        return '(SELECT nsv.'.$columna.' FROM '.self::VALORES.' nsv WHERE nsv.nivel_id = '.$nivel
            ." ORDER BY nsv.vigencia <= {$vigencia} DESC, ABS(nsv.vigencia - {$vigencia}) LIMIT 1)";
    }
}
