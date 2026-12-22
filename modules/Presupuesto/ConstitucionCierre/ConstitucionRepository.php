<?php

declare(strict_types=1);

namespace Modules\Presupuesto\ConstitucionCierre;

use Illuminate\Database\Connection;
use Illuminate\Database\Query\Builder;

/**
 * Lee las constituciones guardadas (`ccpet_cierre_constitucion` y su detalle).
 */
final readonly class ConstitucionRepository
{
    public const string TABLA = 'ccpet_cierre_constitucion';

    public const string DETALLE = 'ccpet_cierre_constitucion_det';

    public function __construct(private Connection $db)
    {
    }

    /** Falso mientras la migración no haya corrido en la base. */
    public function hayTablas(): bool
    {
        return $this->db->getSchemaBuilder()->hasTable(self::DETALLE);
    }

    /**
     * La constitución de ese tipo con sus líneas, o null.
     */
    public function buscarPorId(TipoConstitucion $tipo, int $id): ?Constitucion
    {
        $fila = $this->consulta($tipo)->where('cab.id', $id)->first();
        if ($fila === null) {
            return null;
        }
        $lineas = $this->db->table(self::DETALLE)->where('constitucion_id', $id)->orderBy('id')->get()
            ->map(static fn (object $linea): LineaConstitucion => LineaConstitucion::fromRow($linea))->all();

        return Constitucion::fromRow($fila, array_values($lineas));
    }

    /**
     * Las constituciones de un tipo, de la más reciente, sin sus líneas. El
     * texto busca en el acto, el concepto, y el RP o el tercero de las líneas.
     *
     * @return list<Constitucion>
     */
    public function buscar(TipoConstitucion $tipo, string $vigencia = '', string $estado = '', string $texto = ''): array
    {
        $consulta = $this->consulta($tipo);
        if ($vigencia !== '') {
            $consulta->where('cab.vigencia', $vigencia);
        }
        if ($estado !== '') {
            $consulta->where('cab.estado', $estado);
        }
        if ($texto !== '') {
            $parecido = '%'.addcslashes($texto, '%_\\').'%';
            $consulta->where(fn (Builder $o) => $o->where('cab.numero_acto', 'like', $parecido)->orWhere('cab.concepto', 'like', $parecido)
                ->orWhereExists(fn (Builder $det) => $det->from(self::DETALLE.' as det')->whereColumn('det.constitucion_id', 'cab.id')
                    ->where(fn (Builder $linea) => $linea->where('det.rp', $texto)->orWhere('det.documento', 'like', $parecido)->orWhere('det.tercero', 'like', $parecido))));
        }

        return array_values($consulta->orderByDesc('cab.vigencia')->orderByDesc('cab.consecutivo')->get()
            ->map(static fn (object $fila): Constitucion => Constitucion::fromRow($fila))->all());
    }

    /**
     * Quienes firmaron la última constitución activa del tipo, para proponerlos.
     *
     * @return array{ordenador: string, ordenador_cargo: string, responsable: string, responsable_cargo: string}
     */
    public function firmantes(TipoConstitucion $tipo): array
    {
        $fila = $this->db->table(self::TABLA)->where('tipo', $tipo->value)->where('estado', 'S')->orderByDesc('id')->first();

        return [
            'ordenador' => (string) ($fila->ordenador ?? ''),
            'ordenador_cargo' => (string) ($fila->ordenador_cargo ?? 'Ordenador(a) del gasto'),
            'responsable' => (string) ($fila->responsable ?? ''),
            'responsable_cargo' => (string) ($fila->responsable_cargo ?? $tipo->cargoResponsable()),
        ];
    }

    private function consulta(TipoConstitucion $tipo): Builder
    {
        return $this->db->table(self::TABLA.' as cab')->leftJoin('usuarios as usu', 'usu.id_usu', '=', 'cab.usuario_id')
            ->where('cab.tipo', $tipo->value)->select('cab.*', 'usu.nom_usu as usuario');
    }
}
