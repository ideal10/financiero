<?php

declare(strict_types=1);

namespace Modules\Almacen\Kardex;

use Illuminate\Database\Connection;
use Illuminate\Database\Query\Builder;

/**
 * El único que escribe `kardex_movimientos` y `kardex_capas`. Nunca cambia ni
 * borra una fila: todo se corrige con otra.
 *
 * Va dentro de la transacción de quien lo llama, que ya bloqueó los artículos.
 *
 * `kardex_capas` dice de dónde salió cada salida. La suma de las filas de una
 * salida es lo que esa salida tiene tomado hoy: tomar suma, devolver resta.
 */
final readonly class Libro
{
    public const string MOVIMIENTOS = 'kardex_movimientos';

    public const string CAPAS = 'kardex_capas';

    public function __construct(private Connection $db, private Parametros $parametros)
    {
    }

    /**
     * @return Capa lo que hay, en una sola capa; negativa si salió más de lo que entró
     */
    public function saldo(Clave $clave): Capa
    {
        $row = $this->de($clave)->selectRaw('COALESCE(SUM(cantidad), 0) AS cantidad, COALESCE(SUM(valor), 0) AS valor')->first();

        return self::capa($row);
    }

    public function ultimaFecha(Clave $clave): string
    {
        return (string) $this->de($clave)->max('fecha');
    }

    /**
     * Lo que se puede tomar, en el orden del método.
     *
     * @return list<Capa>
     */
    public function disponibles(Clave $clave): array
    {
        if (! $clave->metodo->usaCapas()) {
            $saldo = $this->saldo($clave);
            $faltantes = $this->faltantes($clave);
            $hay = new Capa(null, $saldo->cantidad + Capa::cantidadDe($faltantes), $saldo->valor + Capa::valorDe($faltantes));

            return $hay->cantidad > 0 ? [$hay] : [];
        }

        return $this->entradas($clave)->orderBy('m.id', $clave->metodo === Metodo::Ueps ? 'desc' : 'asc')->get()->map(self::capa(...))->all();
    }

    /**
     * Una entrada.
     *
     * @return int el movimiento
     */
    public function entrar(Clave $clave, int $cantidad, int $valor, Apunte $apunte): int
    {
        $id = $this->escribir($clave, $cantidad, $valor, $apunte);
        $this->cubrirFaltantes($clave, $id, $apunte);

        return $id;
    }

    /**
     * Una salida, al costo que da el método.
     *
     * @param  bool  $canGoNegative  lo que no alcance sale al último costo conocido
     * @return list<Capa> de dónde salió
     *
     * @throws InvalidKardex si no alcanza
     */
    public function salir(Clave $clave, int $cantidad, Apunte $apunte, bool $canGoNegative = false): array
    {
        $tomadas = Capa::tomar($this->disponibles($clave), $cantidad, $this->parametros->decimales);
        $hay = Capa::cantidadDe($tomadas);
        if ($hay < $cantidad) {
            if (! $canGoNegative) {
                throw new InvalidKardex("No alcanza: de {$clave->nombre} hay ".Cifras::leida($hay).' y se piden '.Cifras::leida($cantidad).'.', InvalidKardex::STOCK);
            }
            $tomadas[] = new Capa(null, $cantidad - $hay, Cifras::redondear(($cantidad - $hay) * $this->ultimoCosto($clave), $this->parametros->decimales), true);
        }
        $id = $this->escribir($clave, -$cantidad, -Capa::valorDe($tomadas), $apunte);
        $this->asignar($id, $id, $tomadas);

        return $tomadas;
    }

    /**
     * Devuelve unidades de una salida al costo con que salieron, y a las mismas
     * entradas: primero lo último que se tomó.
     *
     * @param  object  $salida  su fila
     */
    public function devolverSalida(Clave $clave, object $salida, int $cantidad, Apunte $apunte): void
    {
        $this->assertPendiente($salida, $cantidad, $clave);
        $asignadas = $this->asignadas((int) $salida->id)->orderByRaw('MIN(id) DESC')->get()->map(self::capa(...))->all();
        $devueltas = Capa::tomar($asignadas, $cantidad, $this->parametros->decimales);
        $id = $this->escribir($clave, $cantidad, Capa::valorDe($devueltas), $apunte);
        $this->asignar($id, (int) $salida->id, $devueltas, -1);
        $this->cubrirFaltantes($clave, $id, $apunte);
    }

    /**
     * Saca las unidades que trajo una entrada, al costo con que entraron. Es la
     * reversión de la entrada o su devolución al proveedor.
     *
     * @param  object  $entrada  su fila
     * @param  bool  $isAuthorized  en promedio, aunque haya salidas posteriores
     *
     * @throws InvalidKardex si ya se usaron
     */
    public function retirarEntrada(Clave $clave, object $entrada, int $cantidad, Apunte $apunte, bool $isAuthorized = false): void
    {
        $this->assertPendiente($entrada, $cantidad, $clave);
        $id = (int) $entrada->id;
        if ($clave->metodo->usaCapas()) {
            $queda = $this->entradas($clave)->where('m.id', $id)->get()->map(self::capa(...))->first();
            if ($queda === null || $queda->cantidad < $cantidad) {
                throw new InvalidKardex("De esta entrada de {$clave->nombre} quedan ".Cifras::leida($queda->cantidad ?? 0).'.'.$this->primero($this->salidasDe($id)));
            }
            $retirada = new Capa($id, $cantidad, $queda->costoDe($cantidad, $this->parametros->decimales));
        } else {
            $usos = $this->salidasPosteriores($clave, $id);
            if ($usos !== [] && ! ($isAuthorized && $this->parametros->entradaUsada === 'autorizar')) {
                throw new InvalidKardex("Después de esta entrada ya salió {$clave->nombre}, y en promedio todo se mezcla.".$this->primero($usos));
            }
            $retirada = new Capa(null, $cantidad, $this->pendiente($entrada)->costoDe($cantidad, $this->parametros->decimales));
            $saldo = $this->saldo($clave);
            $queda = new Capa(null, $saldo->cantidad - $cantidad, $saldo->valor - $retirada->valor);
            if ($queda->cantidad < 0) {
                throw new InvalidKardex("No alcanza: de {$clave->nombre} hay ".Cifras::leida($saldo->cantidad).' y hay que retirar '.Cifras::leida($cantidad).'.');
            }
            if ($queda->valor < 0 || ($queda->cantidad === 0 && $queda->valor !== 0)) {
                throw new InvalidKardex("No se puede: {$clave->nombre} quedaría con ".Cifras::leida($queda->cantidad).' unidades por $'.number_format($queda->valor / Cifras::VALOR, 2).'.'.$this->primero($usos));
            }
        }
        $movimiento = $this->escribir($clave, -$cantidad, -$retirada->valor, $apunte);
        $this->asignar($movimiento, $movimiento, [$retirada]);
    }

    /**
     * Lo que falta por revertir o devolver de un movimiento, en positivo.
     */
    public function pendiente(object $movimiento): Capa
    {
        $row = $this->db->table(self::MOVIMIENTOS)->where('id', $movimiento->id)->orWhere('revierte_id', $movimiento->id)->orWhere('origen_id', $movimiento->id)
            ->orWhereIn('revierte_id', fn (Builder $query) => $query->select('id')->from(self::MOVIMIENTOS)->where('origen_id', $movimiento->id))
            ->selectRaw('SUM(cantidad) AS cantidad, SUM(valor) AS valor')->first();
        $queda = self::capa($row);

        return new Capa(null, abs($queda->cantidad), abs($queda->valor));
    }

    /**
     * Lo que valen hoy esas unidades de una salida, con su costo ya regularizado.
     */
    public function costoDeSalida(object $salida, int $cantidad): int
    {
        $tomado = self::capa($this->db->table(self::CAPAS)->where('salida_id', $salida->id)->selectRaw('SUM(cantidad) AS cantidad, SUM(valor) AS valor')->first());
        // Lo devuelto antes ya se llevó su parte.
        $devuelto = self::capa($this->db->table(self::MOVIMIENTOS)->where('origen_id', $salida->id)
            ->orWhereIn('revierte_id', fn (Builder $query) => $query->select('id')->from(self::MOVIMIENTOS)->where('origen_id', $salida->id))
            ->selectRaw('COALESCE(SUM(cantidad), 0) AS cantidad, COALESCE(SUM(valor), 0) AS valor')->first());

        return (new Capa(null, $tomado->cantidad - $devuelto->cantidad, $tomado->valor - $devuelto->valor))->costoDe($cantidad, $this->parametros->decimales);
    }

    /**
     * @throws InvalidKardex
     */
    public function assertPendiente(object $movimiento, int $cantidad, Clave $clave): void
    {
        $pendiente = $this->pendiente($movimiento)->cantidad;
        if ($cantidad > $pendiente) {
            throw new InvalidKardex("De {$clave->nombre} quedan ".Cifras::leida($pendiente).' por revertir o devolver, no '.Cifras::leida($cantidad).'.');
        }
    }

    /**
     * Lo que salió sin existencia y sigue sin costo real, por salida.
     *
     * @return list<Capa> `entrada` es aquí la salida
     */
    private function faltantes(Clave $clave): array
    {
        return $this->db->table(self::CAPAS.' as c')->join(self::MOVIMIENTOS.' as m', 'm.id', '=', 'c.salida_id')
            ->where(['m.articulo_id' => $clave->articulo, 'm.bodega_id' => $clave->bodega, 'm.flujo' => $clave->flujo, 'c.provisional' => 1])
            ->groupBy('c.salida_id')->havingRaw('SUM(c.cantidad) > 0')->orderBy('c.salida_id')
            ->selectRaw('c.salida_id AS entrada_id, 1 AS provisional, SUM(c.cantidad) AS cantidad, SUM(c.valor) AS valor')
            ->get()->map(self::capa(...))->all();
    }

    /**
     * Lo que acaba de entrar cubre primero lo que salió sin existencia. La
     * diferencia con el costo provisional se corrige con un movimiento que solo
     * lleva valor.
     */
    private function cubrirFaltantes(Clave $clave, int $movimiento, Apunte $apunte): void
    {
        foreach ($this->faltantes($clave) as $faltante) {
            $reales = Capa::tomar($this->disponibles($clave), $faltante->cantidad, $this->parametros->decimales);
            $cantidad = Capa::cantidadDe($reales);
            if ($cantidad === 0) {
                return;
            }
            $provisional = new Capa(null, $cantidad, $faltante->costoDe($cantidad, $this->parametros->decimales), true);
            $this->asignar($movimiento, (int) $faltante->entrada, [$provisional], -1);
            $this->asignar($movimiento, (int) $faltante->entrada, $reales);
            $diferencia = Capa::valorDe($reales) - $provisional->valor;
            if ($diferencia !== 0) {
                $this->escribir($clave, 0, -$diferencia, new Apunte($apunte->documento, $apunte->linea, $apunte->fecha, Apunte::REGULARIZACION));
            }
        }
    }

    /**
     * Centavos por diezmilésima de unidad de la última entrada, en la bodega o,
     * si no hay, en cualquiera.
     *
     * @throws InvalidKardex
     */
    private function ultimoCosto(Clave $clave): float
    {
        $ultima = $this->db->table(self::MOVIMIENTOS)->where('articulo_id', $clave->articulo)->where('cantidad', '>', 0)->where('valor', '>', 0)
            ->orderByRaw('bodega_id = ? DESC', [$clave->bodega])->orderByDesc('id')->first();
        if ($ultima === null) {
            throw new InvalidKardex("{$clave->nombre} nunca ha tenido costo: no puede salir sin existencia.");
        }

        return Cifras::valor($ultima->valor) / Cifras::cantidad($ultima->cantidad);
    }

    private function escribir(Clave $clave, int $cantidad, int $valor, Apunte $apunte): int
    {
        return (int) $this->db->table(self::MOVIMIENTOS)->insertGetId([
            'documento_id' => $apunte->documento, 'linea_id' => $apunte->linea, 'fecha' => $apunte->fecha, 'articulo_id' => $clave->articulo, 'bodega_id' => $clave->bodega, 'flujo' => $clave->flujo,
            'clase' => $apunte->clase, 'cantidad' => Cifras::decimal($cantidad, Cifras::CANTIDAD), 'valor' => Cifras::decimal($valor, Cifras::VALOR), 'metodo' => $clave->metodo->value,
            'revierte_id' => $apunte->revierte, 'origen_id' => $apunte->origen,
        ]);
    }

    /**
     * @param  list<Capa>  $capas
     * @param  int  $signo  1 las toma, -1 las devuelve
     */
    private function asignar(int $movimiento, int $salida, array $capas, int $signo = 1): void
    {
        foreach ($capas as $capa) {
            $this->db->table(self::CAPAS)->insert([
                'movimiento_id' => $movimiento, 'salida_id' => $salida, 'entrada_id' => $capa->entrada, 'provisional' => (int) $capa->isProvisional,
                'cantidad' => Cifras::decimal($signo * $capa->cantidad, Cifras::CANTIDAD), 'valor' => Cifras::decimal($signo * $capa->valor, Cifras::VALOR),
            ]);
        }
    }

    /**
     * Las entradas de la clave con lo que les queda.
     */
    private function entradas(Clave $clave): Builder
    {
        return $this->db->table(self::MOVIMIENTOS.' as m')->leftJoin(self::CAPAS.' as c', 'c.entrada_id', '=', 'm.id')
            ->where(['m.articulo_id' => $clave->articulo, 'm.bodega_id' => $clave->bodega, 'm.flujo' => $clave->flujo])->where('m.cantidad', '>', 0)->whereNull('m.revierte_id')
            ->groupBy('m.id', 'm.cantidad', 'm.valor')->havingRaw('m.cantidad - COALESCE(SUM(c.cantidad), 0) > 0')
            ->selectRaw('m.id AS entrada_id, m.cantidad - COALESCE(SUM(c.cantidad), 0) AS cantidad, m.valor - COALESCE(SUM(c.valor), 0) AS valor');
    }

    private function asignadas(int $salida): Builder
    {
        return $this->db->table(self::CAPAS)->where('salida_id', $salida)->groupBy('entrada_id', 'provisional')->havingRaw('SUM(cantidad) > 0')
            ->selectRaw('entrada_id, provisional, SUM(cantidad) AS cantidad, SUM(valor) AS valor');
    }

    /**
     * Las salidas que tienen unidades de una entrada.
     *
     * @return list<string>
     */
    private function salidasDe(int $entrada): array
    {
        return $this->documentos($this->db->table(self::CAPAS.' as c')->join(self::MOVIMIENTOS.' as m', 'm.id', '=', 'c.salida_id')
            ->where('c.entrada_id', $entrada)->where('m.clase', Apunte::NORMAL)->groupBy('m.id', 'm.documento_id')->havingRaw('SUM(c.cantidad) > 0'));
    }

    /**
     * En promedio, las salidas que tomaron su costo con la entrada ya adentro:
     * las que siguieron y las que esa entrada cubrió. Una devolución al
     * proveedor no cuenta: salió al costo de su compra.
     *
     * @return list<string>
     */
    private function salidasPosteriores(Clave $clave, int $entrada): array
    {
        return $this->documentos($this->db->table(self::CAPAS.' as c')->join(self::MOVIMIENTOS.' as m', 'm.id', '=', 'c.salida_id')
            ->where(['m.articulo_id' => $clave->articulo, 'm.bodega_id' => $clave->bodega, 'm.flujo' => $clave->flujo, 'm.clase' => Apunte::NORMAL])->whereNull('m.origen_id')
            ->where(static fn (Builder $query): Builder => $query->where('m.id', '>', $entrada)->orWhereIn('m.id', static fn (Builder $cubiertas) => $cubiertas->select('salida_id')->from(self::CAPAS)->where(['movimiento_id' => $entrada, 'provisional' => 1])))
            ->groupBy('m.id', 'm.documento_id')->havingRaw('SUM(c.cantidad) > 0'));
    }

    /**
     * @param  Builder  $movimientos  con m.documento_id
     * @return list<string> "Consumo 3"
     */
    private function documentos(Builder $movimientos): array
    {
        $ids = $movimientos->pluck('m.documento_id')->unique()->all();

        return $ids === [] ? [] : $this->db->table('kardex_documentos as d')->join('kardex_tipos as t', 't.id', '=', 'd.tipo_id')->whereIn('d.id', $ids)->orderByDesc('d.id')
            ->get(['t.nombre', 'd.numero'])->map(static fn (object $row): string => "{$row->nombre} {$row->numero}")->all();
    }

    /**
     * @param  list<string>  $documentos
     */
    private function primero(array $documentos): string
    {
        $mostrados = implode(', ', array_slice($documentos, 0, 5));

        return $documentos === [] ? '' : " Primero hay que revertir o anular: {$mostrados}".(count($documentos) > 5 ? ' y '.(count($documentos) - 5).' más.' : '.');
    }

    private function de(Clave $clave): Builder
    {
        return $this->db->table(self::MOVIMIENTOS)->where(['articulo_id' => $clave->articulo, 'bodega_id' => $clave->bodega, 'flujo' => $clave->flujo]);
    }

    private static function capa(object $row): Capa
    {
        return new Capa(isset($row->entrada_id) ? (int) $row->entrada_id : null, Cifras::cantidad($row->cantidad), Cifras::valor($row->valor), (bool) ($row->provisional ?? false));
    }
}
