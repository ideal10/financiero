<?php

declare(strict_types=1);

namespace Modules\Contratacion\Seguimiento;

/** Todo lo que se sabe de un contrato. */
final readonly class Expediente
{
    /**
     * @param  list<Hecho>  $hechos  por fecha
     * @param  list<AporteAlPlan>  $aportes
     * @param  list<ArchivoContrato>  $archivos  del más nuevo al más viejo
     * @param  list<array{clase: string, numero: string, orden: string, rp: string, fecha: string, concepto: string, valor: float}>  $movimientos  ReporteContratosQuery::movimientos()
     * @param  list<array{descripcion: string, unidad: string, cantidad: float, unitario: float, total: float}>  $items
     * @param  list<string>  $funciones
     * @param  list<array{fecha: string, usuario: string, accion: string, funcion: string}>  $cambios  de la auditoría
     * @param  array{forma_pago: string, garantias: string, secop_url: string, cuenta: string}  $datos  lo del registro que no trae ContratoReportado
     */
    public function __construct(
        public ContratoSeguido $seguido,
        public array $hechos,
        public array $aportes,
        public array $archivos,
        public array $movimientos,
        public array $items,
        public array $funciones,
        public array $cambios,
        public array $datos,
    ) {
    }

    /**
     * Los pasos del proceso y en cuál va, para <ui-steps>.
     *
     * @return list<array{label: string, note: string, state: string}>
     */
    public function pasos(): array
    {
        $contrato = $this->seguido->contrato;
        $novedades = $this->seguido->novedades;
        $situacion = $this->seguido->situacion();
        $primera = fn (string $etapa): string => array_find($this->hechos, static fn (Hecho $hecho): bool => $hecho->etapa === $etapa && ! $hecho->previsto)?->fecha ?? '';
        $cdp = array_find($this->hechos, static fn (Hecho $hecho): bool => str_starts_with($hecho->titulo, 'CDP '))?->fecha ?? '';
        $rp = $contrato->rps === [] ? '' : min(array_column($contrato->rps, 'fecha'));
        $corte = $contrato->corte;
        $yaPaso = static fn (string $fecha): string => $fecha !== '' && $fecha <= $corte ? $fecha : '';
        $terminado = in_array($situacion, [SituacionContrato::ConSaldo, SituacionContrato::Terminado, SituacionContrato::Liquidado], true);
        // Sin RP no puede haber empezado, aunque la fecha del registro ya haya pasado.
        $inicio = $rp === '' ? '' : $yaPaso($this->seguido->inicio());
        $pasos = [
            ['Planeación', $primera(Hecho::PLANEACION)],
            ['CDP', $cdp],
            ['Contrato', $contrato->principal->fecha],
            ['RP', $rp],
            ['Inicio', $inicio],
            ['Terminación', $terminado ? $this->seguido->terminacion() : ''],
            ['Liquidación', $novedades->ultima(TipoNovedad::Liquidacion)->fecha ?? ''],
        ];
        $ultimo = max(array_keys(array_filter($pasos, static fn (array $paso): bool => $paso[1] !== '')));

        return array_map(static fn (array $paso, int $posicion): array => [
            'label' => $paso[0],
            // Uno que falta antes de otro ya hecho no está pendiente: quedó sin registrar.
            'note' => $paso[1] !== '' ? Fecha::mostrar($paso[1]) : ($posicion < $ultimo ? 'Sin registro' : 'Pendiente'),
            'state' => $paso[1] !== '' ? 'done' : ($posicion === $ultimo + 1 ? 'current' : 'pending'),
        ], $pasos, array_keys($pasos));
    }

    /**
     * De dónde sale el dinero y a dónde va, para el diagrama: cada documento y
     * con cuál se conecta.
     *
     * @return array{nodos: list<array{id: string, columna: string, titulo: string, nota: string, valor: float}>, uniones: list<array{string, string}>}
     */
    public function cadena(): array
    {
        $contrato = $this->seguido->contrato;
        $nodos = [];
        $uniones = [];
        $poner = static function (string $id, string $columna, string $titulo, string $nota, float $valor) use (&$nodos): void {
            $nodos[$id] ??= ['id' => $id, 'columna' => $columna, 'titulo' => $titulo, 'nota' => $nota, 'valor' => $valor];
        };
        $primero = "registro-{$contrato->principal->id}";
        foreach ($this->aportes as $aporte) {
            $id = "proyecto-{$aporte->bpin}";
            $poner($id, 'Proyecto', $aporte->bpin, $aporte->proyecto, 0.0);
            $nodos[$id]['valor'] = round($nodos[$id]['valor'] + ($aporte->compromiso ?: $aporte->cdp), 2);
            foreach ([$contrato->principal, ...$contrato->adiciones] as $registro) {
                if (in_array("{$registro->vigencia}|{$registro->cdp}", $aporte->cdps, true)) {
                    $uniones["{$id}>registro-{$registro->id}"] = [$id, "registro-{$registro->id}"];
                }
            }
        }
        foreach ([$contrato->principal, ...$contrato->adiciones] as $registro) {
            $id = "registro-{$registro->id}";
            $poner($id, 'Contrato', $id === $primero ? $contrato->numero() : 'Adición', 'CDP '.$registro->cdp, $registro->valor);
            foreach ($contrato->rps as $rp) {
                if ($rp->cdp === $registro->cdp && $rp->vigencia === $registro->vigencia) {
                    $poner("rp-{$rp->vigencia}-{$rp->numero}", 'RP', "RP {$rp->numero}", Fecha::mostrar($rp->fecha), $rp->compromiso);
                    $uniones["{$id}>rp-{$rp->vigencia}-{$rp->numero}"] = [$id, "rp-{$rp->vigencia}-{$rp->numero}"];
                }
            }
        }
        $rpPorNumero = array_column(array_map(static fn ($rp): array => ['numero' => $rp->numero, 'id' => "rp-{$rp->vigencia}-{$rp->numero}"], $contrato->rps), 'id', 'numero');
        foreach ($this->movimientos as $movimiento) {
            $esOrden = $movimiento['clase'] === 'Orden de pago';
            $id = ($esOrden ? 'orden-' : 'egreso-').$movimiento['numero'];
            $poner($id, $esOrden ? 'Obligación' : 'Egreso', ($esOrden ? 'Obligación ' : 'Egreso ').$movimiento['numero'], $movimiento['fecha'], $movimiento['valor']);
            $desde = $esOrden ? ($rpPorNumero[$movimiento['rp']] ?? '') : 'orden-'.$movimiento['orden'];
            if (isset($nodos[$desde])) {
                $uniones["{$desde}>{$id}"] = [$desde, $id];
            }
        }

        return ['nodos' => array_values($nodos), 'uniones' => array_values($uniones)];
    }
}
