<?php

declare(strict_types=1);

namespace Modules\Almacen\Kardex;

use App\Audit\AuditAction;
use App\Audit\AuditDetail;
use Illuminate\Database\UniqueConstraintViolationException;

/**
 * Guarda los catálogos del kardex. Nada se elimina: se inactiva.
 */
final readonly class CatalogoRecorder
{
    private const array NATURALEZAS = ['entrada' => 'Entrada', 'salida' => 'Salida', 'traslado' => 'Traslado'];

    private CatalogoRepository $catalogos;

    public function __construct(private Registro $registro)
    {
        $this->catalogos = new CatalogoRepository($registro->db);
    }

    /**
     * @param  int|null  $id  null para crear
     * @param  array<array-key, mixed>  $input
     *
     * @throws InvalidKardex
     */
    public function save(Catalogo $catalogo, ?int $id, array $input): int
    {
        try {
            return $this->registro->db->transaction(fn (): int => $this->store($catalogo, $id, new Input($input)));
        } catch (UniqueConstraintViolationException) {
            throw new InvalidKardex($catalogo->hasCodigo() ? 'Ya existe otro con ese código o ese nombre.' : 'Ya existe otro con ese nombre.');
        }
    }

    private function store(Catalogo $catalogo, ?int $id, Input $read): int
    {
        $table = $this->registro->db->table($catalogo->table());
        $before = null;
        if ($id !== null) {
            // Espera a los movimientos en curso, que lo tienen bloqueado.
            (clone $table)->where('id', $id)->lockForUpdate()->first(['id']);
            $before = $this->catalogos->find($catalogo, $id) ?? throw new InvalidKardex("No existe {$catalogo->uno()}.");
        }
        $values = match ($catalogo) {
            Catalogo::Bodegas => $this->bodega($read, $before),
            Catalogo::Articulos => $this->articulo($read, $before),
            Catalogo::Unidades => ['sigla' => $read->required('sigla', 'la sigla', 10), 'decimales' => (int) $read->flag('decimales')],
            Catalogo::Categorias => [],
            Catalogo::Tipos => $this->tipo($read, $before),
        };
        $values += ['nombre' => $read->required('nombre', 'el nombre', $catalogo === Catalogo::Tipos ? 60 : ($catalogo === Catalogo::Unidades ? 50 : ($catalogo === Catalogo::Articulos ? 255 : 100)))];
        if ($catalogo->hasCodigo()) {
            $values['codigo'] = mb_strtoupper($read->required('codigo', 'el código', match ($catalogo) {
                Catalogo::Tipos => 5,
                Catalogo::Bodegas => 10,
                default => 20,
            }));
        }
        $values['activo'] = (int) ($before === null || $read->flag('activo'));
        if ($before !== null) {
            $this->assertChangeable($catalogo, $before, $values);
            $table->where('id', $id)->update($values);
        } else {
            $id = (int) $table->insertGetId($values);
        }
        $this->record($catalogo, $before, $this->catalogos->find($catalogo, $id) ?? []);

        return $id;
    }

    /**
     * @param  array<string, mixed>|null  $before
     * @return array<string, mixed>
     */
    private function bodega(Input $read, ?array $before): array
    {
        $metodo = Metodo::tryFrom($read->text('metodo')) ?? throw new InvalidKardex('Escoja el método de valuación.');
        if ($metodo->value !== ($before['metodo'] ?? null) && ! in_array($metodo, $this->registro->parametros()->metodos, true)) {
            throw new InvalidKardex("El método {$metodo->label()} no está habilitado en los parámetros.");
        }

        return ['metodo' => $metodo->value];
    }

    /**
     * @param  array<string, mixed>|null  $before
     * @return array<string, mixed>
     */
    private function articulo(Input $read, ?array $before): array
    {
        $values = ['servicio' => (int) $read->flag('servicio')];
        foreach ([[Catalogo::Categorias, 'categoria_id'], [Catalogo::Unidades, 'unidad_id']] as [$catalogo, $key]) {
            $option = $this->catalogos->find($catalogo, $read->id($key) ?? 0);
            if ($option === null || (! $option['activo'] && $option['id'] !== ($before[$key] ?? null))) {
                throw new InvalidKardex("Escoja {$catalogo->uno()}.");
            }
            $values[$key] = $option['id'];
        }

        return $values;
    }

    /**
     * De dónde sale el costo lo dice lo que hace el tipo: una devolución lo toma
     * del documento que cita, una entrada lo digita y el resto lo calcula.
     *
     * @param  array<string, mixed>|null  $before
     * @return array<string, mixed>
     */
    private function tipo(Input $read, ?array $before): array
    {
        $naturaleza = $read->choice('naturaleza', self::NATURALEZAS, 'Diga si es una entrada, una salida o un traslado.');
        $costo = match (true) {
            $naturaleza !== 'traslado' && $read->flag('devolucion') => 'origen',
            $naturaleza === 'entrada' => 'digitado',
            default => 'calculado',
        };

        return ['naturaleza' => $naturaleza, 'costo' => $costo, 'inicial' => (int) ($before['inicial'] ?? false), 'pide_tercero' => (int) $read->flag('pide_tercero'), 'pide_soporte' => (int) $read->flag('pide_soporte')];
    }

    /**
     * @param  array<string, mixed>  $before
     * @param  array<string, mixed>  $values
     *
     * @throws InvalidKardex
     */
    private function assertChangeable(Catalogo $catalogo, array $before, array $values): void
    {
        $fixed = match ($catalogo) {
            Catalogo::Bodegas => ['metodo' => 'el método de valuación'],
            Catalogo::Articulos => ['unidad_id' => 'la unidad de medida', 'servicio' => 'si es un servicio'],
            Catalogo::Tipos => ['naturaleza' => 'qué hace', 'costo' => 'de dónde sale su costo'],
            Catalogo::Unidades => ['decimales' => 'si admite decimales'],
            Catalogo::Categorias => [],
        };
        foreach ($fixed as $key => $name) {
            $isChanged = (string) (is_bool($before[$key]) ? (int) $before[$key] : $before[$key]) !== (string) $values[$key];
            if ($isChanged && $this->catalogos->isUsed($catalogo, $before['id'])) {
                throw new InvalidKardex("No se puede cambiar {$name}: ya tiene movimientos.");
            }
        }
        if (! $values['activo'] && $before['activo'] && in_array($catalogo, [Catalogo::Bodegas, Catalogo::Articulos], true)
            && $this->registro->db->table(Libro::MOVIMIENTOS)->where($catalogo === Catalogo::Bodegas ? 'bodega_id' : 'articulo_id', $before['id'])->groupBy('articulo_id', 'bodega_id', 'flujo')->havingRaw('SUM(cantidad) <> 0')->selectRaw('1')->first() !== null) {
            throw new InvalidKardex("No se puede inactivar {$catalogo->uno()}: todavía tiene existencias.");
        }
    }

    /**
     * @param  array<string, mixed>|null  $before
     * @param  array<string, mixed>  $after
     */
    private function record(Catalogo $catalogo, ?array $before, array $after): void
    {
        $reference = trim(($after['codigo'] ?? '').' '.$after['nombre']);
        $detail = $before === null ? new AuditDetail(self::shown($after)) : AuditDetail::changes(['Registro' => $reference], self::shown($before), self::shown($after));
        $this->registro->auditar($before === null ? AuditAction::Create : AuditAction::Edit, $catalogo->auditFunction(), $reference, $detail);
    }

    /**
     * @param  array<string, mixed>  $row
     * @return array<string, string>
     */
    private static function shown(array $row): array
    {
        $labels = [
            'codigo' => 'Código', 'nombre' => 'Nombre', 'metodo_nombre' => 'Método', 'categoria' => 'Categoría', 'unidad' => 'Unidad', 'sigla' => 'Sigla', 'decimales' => 'Admite decimales',
            'servicio' => 'Servicio', 'naturaleza' => 'Qué hace', 'costo' => 'Costo', 'pide_tercero' => 'Exige tercero', 'pide_soporte' => 'Exige soporte', 'activo' => 'Activo',
        ];
        $shown = [];
        foreach ($labels as $key => $label) {
            if (isset($row[$key])) {
                $shown[$label] = is_bool($row[$key]) ? ($row[$key] ? 'Sí' : 'No') : (string) $row[$key];
            }
        }

        return $shown;
    }
}
