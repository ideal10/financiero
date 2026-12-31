<?php

declare(strict_types=1);

namespace Modules\GestionHumana\Retencion;

use Closure;
use Illuminate\Database\Connection;
use Modules\GestionHumana\ParametrosNomina\ParametrosNominaRepository;
use Modules\GestionHumana\VariablesGenerales\SinVariablesGenerales;

/** Lo guardado de las retenciones de nómina, para Crear y Ver. */
final readonly class RetencionReader
{
    private const string CABECERA = 'hum_retencionesfun_cab';

    public function __construct(private Connection $db)
    {
    }

    public function existe(int $id): bool
    {
        return $this->db->table(self::CABECERA)->where('id', $id)->exists();
    }

    /** @return array{anterior: int|null, siguiente: int|null} */
    public function vecinos(int $id): array
    {
        $anterior = $this->db->table(self::CABECERA)->where('id', '<', $id)->max('id');
        $siguiente = $this->db->table(self::CABECERA)->where('id', '>', $id)->min('id');

        return ['anterior' => $anterior === null ? null : (int) $anterior, 'siguiente' => $siguiente === null ? null : (int) $siguiente];
    }

    /**
     * Las preliquidaciones a las que se les puede calcular: activas, sin pago y sin retención activa.
     *
     * @return list<array{id: int, mes: string, descripcion: string}>  la más reciente primero; mes, AAAA-MM
     */
    public function pendientes(): array
    {
        return array_values($this->db->table('hum_novedadespagos_cab as p')->where('p.estado', 'S')->where('p.prenomina', 0)
            ->whereNotExists(static fn ($query) => $query->selectRaw('1')->from(self::CABECERA.' as r')->whereColumn('r.novedad_id', 'p.id')->where('r.estado', 'S'))
            ->orderByDesc('p.id')->get(['p.id', 'p.mes', 'p.vigencia', 'p.descripcion'])
            ->map(static fn (object $fila): array => ['id' => (int) $fila->id, 'mes' => sprintf('%04d-%02d', $fila->vigencia, $fila->mes), 'descripcion' => (string) $fila->descripcion])->all());
    }

    /**
     * El código en `tesoretenciones` de la retención escogida en Parámetros de nómina.
     *
     * @throws InvalidRetencion si no hay
     */
    public function tipo(): string
    {
        $codigo = (string) $this->db->table('tesoretenciones')->where('id', (int) (new ParametrosNominaRepository($this->db))->actuales()->valores['retencion'])->value('codigo');

        return $codigo !== '' ? $codigo : throw new InvalidRetencion('No existe la retención para nómina. Escójala en Parametrización > Nómina > Parámetros.');
    }

    /**
     * Lo que se escogió la última vez para cada persona en ese año, para no escribirlo cada mes.
     *
     * @return array<string, array{retencion: int, opciones: OpcionesRetencion}>  por 'd' y el documento; sin quien no tenía nada
     */
    public function ultimasOpciones(int $vigencia): array
    {
        return $this->db->table('hum_retencionesfun as d')->join(self::CABECERA.' as c', 'c.id', '=', 'd.cc')
            ->where('c.estado', 'S')->where('d.vigencia', (string) $vigencia)->whereNotNull('d.procedimiento')->orderBy('c.id')
            ->get(['c.id', 'd.docfuncionario', 'd.nomfuncionario', 'd.procedimiento', 'd.dependiente', 'd.vivienda', 'd.medicina'])
            ->mapWithKeys(static fn (object $fila): array => ['d'.$fila->docfuncionario => ['retencion' => (int) $fila->id, 'opciones' => OpcionesRetencion::fromInput(['dependientes' => $fila->dependiente === 'S'] + (array) $fila, (string) $fila->nomfuncionario)]])
            ->reject(static fn (array $una): bool => $una['opciones']->porDefecto())->all();
    }

    /**
     * @param  Closure(int, list<array<string, mixed>>): list<FilaRetencion>  $calcular  de una preliquidación, con lo que se escogió para cada persona
     * @return array<string, mixed>|null  `filas`, como se guardaron; `actual`, como quedan hoy, y `cambios`, en qué
     *     difieren: solo si está activa y sin liquidar; `sinCalcular`, por qué no se pudo
     */
    public function leer(int $id, Closure $calcular): ?array
    {
        $cabecera = $this->db->table(self::CABECERA.' as c')->leftJoin('hum_novedadespagos_cab as p', 'p.id', '=', 'c.novedad_id')->where('c.id', $id)
            ->first(['c.*', 'p.mes', 'p.vigencia', 'p.descripcion']);
        if ($cabecera === null) {
            return null;
        }
        $filas = $this->filas($id);
        $actual = ['filas' => null, 'cambios' => []];
        $sinCalcular = '';
        if ($cabecera->estado === 'S' && (int) $cabecera->id_nom === 0) {
            try {
                $actual = RetencionActual::de($calcular((int) $cabecera->novedad_id, $filas), $filas);
            } catch (SinVariablesGenerales | InvalidRetencion $error) {
                // Se puede ver aunque hoy no se pueda calcular.
                $sinCalcular = $error->getMessage();
            }
        }

        return [
            'id' => $id,
            'preliquidacion' => (int) $cabecera->novedad_id,
            'descripcion' => (string) $cabecera->descripcion,
            'mes' => $cabecera->mes === null ? '' : sprintf('%04d-%02d', $cabecera->vigencia, $cabecera->mes),
            'fecha' => (string) $cabecera->fecha,
            'estado' => (string) $cabecera->estado,
            'liquidacion' => (int) $cabecera->id_nom ?: null,
            'filas' => $filas,
            'actual' => $actual['filas'],
            'cambios' => $actual['cambios'],
            'sinCalcular' => $sinCalcular,
        ];
    }

    /** @return list<array<string, mixed>>  como FilaRetencion::toArray(); las guardadas antes no tienen calculada, base ni pasos */
    private function filas(int $id): array
    {
        $numero = static fn (mixed $valor): ?float => $valor === null ? null : (float) $valor;

        return array_values($this->db->table('hum_retencionesfun as d')->leftJoin('ccpethumvariables as v', 'v.codigo', '=', 'd.tipopago')->where('d.cc', (string) $id)->orderBy('d.id')
            ->get(['d.*', 'v.nombre as nombre_pago'])->map(static fn (object $fila): array => [
                'documento' => (string) $fila->docfuncionario,
                'nombre' => trim((string) $fila->nomfuncionario),
                'contrato' => (string) $fila->cod_funcionario,
                'recibido' => null,
                'variables' => [['codigo' => (string) $fila->tipopago, 'nombre' => (string) $fila->nombre_pago]],
                'procedimiento' => (int) ($fila->procedimiento ?? 1),
                'dependientes' => $fila->dependiente === 'S',
                'vivienda' => (float) $fila->vivienda,
                'medicina' => (float) $fila->medicina,
                'base' => $numero($fila->base),
                'calculada' => $numero($fila->valor_calculado),
                'retencion' => (float) $fila->valorretencion,
                'tipo_pago' => (string) $fila->tipopago,
                'pasos' => json_decode((string) $fila->pasos, true) ?: [],
                'aviso' => '',
            ])->all());
    }
}
