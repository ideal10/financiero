<?php

declare(strict_types=1);

namespace Modules\Almacen\Kardex;

use App\Audit\AuditAction;
use App\Audit\AuditDetail;
use Illuminate\Database\UniqueConstraintViolationException;

/**
 * Guarda los documentos del kardex: entradas, salidas y traslados. El borrador
 * se puede cambiar; al confirmarlo mueve el kardex y ya no cambia.
 */
final readonly class DocumentoRecorder
{
    public const string AUDIT_FUNCTION = 'Kardex de prueba';

    private DocumentoRepository $documentos;

    public function __construct(private Registro $registro)
    {
        $this->documentos = new DocumentoRepository($registro->db);
    }

    /**
     * @param  int|null  $id  null para crear
     * @param  list<string>  $accepted  los avisos que el usuario ya aceptó: InvalidKardex::STOCK o SOPORTE
     * @return int su id
     *
     * @throws InvalidKardex
     */
    public function save(?int $id, DatosDocumento $datos, bool $isConfirmed, array $accepted = []): int
    {
        try {
            return $this->registro->db->transaction(fn (): int => $this->store($id, $datos, $isConfirmed, $accepted));
        } catch (UniqueConstraintViolationException $e) {
            return $this->documentos->idOfLlave($datos->llave) ?? throw $e;
        }
    }

    /**
     * Deja anulado un borrador.
     *
     * @throws InvalidKardex
     */
    public function discard(int $id, string $motivo): void
    {
        $this->registro->db->transaction(function () use ($id, $motivo): void {
            $this->assertBorrador($this->registro->documento($id));
            $before = $this->documentos->find($id) ?? [];
            $this->registro->db->table(DocumentoRepository::TABLE)->where('id', $id)->update(['estado' => EstadoDocumento::Anulado->value, 'motivo' => $motivo]);
            $this->registro->auditar(AuditAction::Annul, self::AUDIT_FUNCTION, $before['nombre'], new AuditDetail(['Documento' => $before['nombre'], 'Estado' => 'Borrador → Anulado', 'Motivo' => $motivo]));
        });
    }

    /**
     * @param  list<string>  $accepted
     */
    private function store(?int $id, DatosDocumento $datos, bool $isConfirmed, array $accepted): int
    {
        $db = $this->registro->db;
        if ($id !== null) {
            $guardado = $this->registro->documento($id);
            $this->assertBorrador($guardado);
        }
        $articulos = $this->registro->articulos(array_column($datos->lineas, 'articulo'));
        $bodegas = $this->registro->bodegas([...array_column($datos->lineas, 'bodega'), ...array_column($datos->lineas, 'destino')]);
        // El mismo formulario, enviado dos veces: el segundo esperó a que se guardara el primero.
        $repetido = $id === null ? $this->documentos->idOfLlave($datos->llave) : null;
        if ($repetido !== null) {
            return $repetido;
        }
        $parametros = $this->registro->parametros();
        $tipo = $db->table(Catalogo::Tipos->table())->where('id', $datos->tipo)->where('activo', 1)->where('naturaleza', '<>', 'correccion')->first() ?? throw new InvalidKardex('El tipo de documento no existe o está inactivo.');
        if (isset($guardado) && (int) $guardado->tipo_id !== $datos->tipo) {
            throw new InvalidKardex('El tipo no se puede cambiar: con él va el número.');
        }
        $lineas = array_map(fn (LineaDocumento $linea): array => $this->line($linea, $tipo, $articulos, $bodegas, $parametros, $datos), $datos->lineas);
        $origenes = array_values(array_unique(array_filter(array_column($lineas, 'documento_origen'))));
        if (count($origenes) > 1) {
            throw new InvalidKardex('Una devolución es de un solo documento.');
        }
        $values = [
            'fecha' => $datos->fecha, 'flujo' => $parametros->separaFlujos ? $datos->flujo : 'contable', 'tercero_documento' => $datos->tercero, 'tercero_nombre' => $datos->tercero === '' ? '' : $this->documentos->terceroNombre($datos->tercero),
            'soporte_numero' => $datos->soporte, 'soporte_fecha' => $datos->soporteFecha ?: null, 'observacion' => $datos->observacion, 'origen_id' => $origenes[0] ?? null,
            'estado' => $isConfirmed ? EstadoDocumento::Confirmado->value : EstadoDocumento::Borrador->value, 'confirmado_en' => $isConfirmed ? $this->registro->audit->recordedAt : null,
        ];
        if ($isConfirmed) {
            $this->assertComplete($id, $datos, $tipo, $lineas, $parametros, $accepted);
        }

        $before = $id === null ? null : $this->documentos->find($id);
        if ($id === null) {
            $id = $this->registro->insertar(['tipo_id' => $datos->tipo, 'llave' => $datos->llave] + $values);
        } else {
            $db->table(DocumentoRepository::TABLE)->where('id', $id)->update($values);
            $db->table(DocumentoRepository::LINEAS)->where('documento_id', $id)->delete();
        }
        foreach ($lineas as &$linea) {
            unset($linea['documento_origen']);
            $linea['id'] = (int) $db->table(DocumentoRepository::LINEAS)->insertGetId(['documento_id' => $id] + $linea);
        }
        unset($linea);
        if ($isConfirmed) {
            $this->move($id, $datos->fecha, (string) $values['flujo'], $tipo, $lineas, $articulos, $bodegas, $parametros, in_array(InvalidKardex::STOCK, $accepted, true));
        }
        $this->record($before, $this->documentos->find($id) ?? []);

        return $id;
    }

    /**
     * La fila de una línea, con el documento que devuelve en `documento_origen`.
     *
     * @param  array<int, object>  $articulos
     * @param  array<int, object>  $bodegas
     * @return array<string, mixed>
     *
     * @throws InvalidKardex
     */
    private function line(LineaDocumento $linea, object $tipo, array $articulos, array $bodegas, Parametros $parametros, DatosDocumento $datos): array
    {
        $articulo = $articulos[$linea->articulo] ?? null;
        if ($articulo === null || ! $articulo->activo) {
            throw new InvalidKardex('Hay un artículo que no existe o está inactivo.');
        }
        if ($articulo->servicio) {
            throw new InvalidKardex("{$articulo->nombre} es un servicio: no entra al kardex.");
        }
        if ($linea->cantidad % Cifras::CANTIDAD !== 0 && ! $this->registro->db->table(Catalogo::Unidades->table())->where('id', $articulo->unidad_id)->value('decimales')) {
            throw new InvalidKardex("La cantidad de {$articulo->nombre} va sin decimales.");
        }
        foreach ([$linea->bodega, ...($tipo->naturaleza === 'traslado' ? [(int) $linea->destino] : [])] as $bodega) {
            if (! isset($bodegas[$bodega]) || ! $bodegas[$bodega]->activo) {
                throw new InvalidKardex("Escoja una bodega activa para {$articulo->nombre}.");
            }
        }
        if ($tipo->naturaleza === 'traslado' && $linea->bodega === $linea->destino) {
            throw new InvalidKardex("{$articulo->nombre} sale y llega a la misma bodega.");
        }
        $origen = $tipo->costo === 'origen' ? $this->origin($linea, $tipo, $articulo, $datos->flujo, $parametros) : null;
        $isTyped = $tipo->costo === 'digitado';

        return [
            'articulo_id' => $linea->articulo, 'bodega_id' => $linea->bodega, 'destino_id' => $tipo->naturaleza === 'traslado' ? $linea->destino : null, 'origen_id' => $origen?->id, 'documento_origen' => $origen?->documento_id,
            'cantidad' => Cifras::decimal($linea->cantidad, Cifras::CANTIDAD),
            'costo_unitario' => Cifras::decimal($isTyped ? $linea->unitario : 0, Cifras::VALOR),
            'impuesto' => $isTyped ? $linea->impuesto : 0,
            'suma_impuesto' => (int) ($isTyped && ($parametros->impuesto === 'sumar' || ($parametros->impuesto === 'linea' && $linea->sumaImpuesto))),
            'costo_total' => Cifras::decimal($isTyped ? $linea->costo($parametros) : 0, Cifras::VALOR),
        ];
    }

    /**
     * El movimiento que devuelve una línea: una salida, si la devolución entra;
     * una entrada, si sale.
     *
     * @throws InvalidKardex
     */
    private function origin(LineaDocumento $linea, object $tipo, object $articulo, string $flujo, Parametros $parametros): object
    {
        $origen = $linea->origen === null ? null : $this->documentos->returnable($tipo->naturaleza)->where('m.id', $linea->origen)->first(['m.*']);
        if ($origen === null || (int) $origen->articulo_id !== $linea->articulo || (int) $origen->bodega_id !== $linea->bodega || $origen->flujo !== ($parametros->separaFlujos ? $flujo : 'contable')) {
            throw new InvalidKardex("Escoja de qué documento se devuelve {$articulo->nombre}.");
        }

        return $origen;
    }

    /**
     * Lo que se le perdona a un borrador.
     *
     * @param  list<array<string, mixed>>  $lineas
     * @param  list<string>  $accepted
     *
     * @throws InvalidKardex
     */
    private function assertComplete(?int $id, DatosDocumento $datos, object $tipo, array $lineas, Parametros $parametros, array $accepted): void
    {
        if ($tipo->pide_tercero && $datos->tercero === '') {
            throw new InvalidKardex('Escoja el tercero.');
        }
        if ($tipo->pide_soporte && ($datos->soporte === '' || $datos->soporteFecha === '')) {
            throw new InvalidKardex('Escriba el número y la fecha del soporte.');
        }
        if ($tipo->costo === 'digitado' && $datos->observacion === '' && in_array('0.00', array_column($lineas, 'costo_total'), true)) {
            throw new InvalidKardex('Hay un artículo que entra sin costo. Explique por qué en la observación.');
        }
        $repetido = $datos->soporte === '' ? null : $this->registro->db->table(DocumentoRepository::TABLE)
            ->where(['tipo_id' => $datos->tipo, 'tercero_documento' => $datos->tercero, 'soporte_numero' => $datos->soporte])
            ->where('estado', '<>', EstadoDocumento::Anulado->value)->where('id', '<>', $id ?? 0)->value('numero');
        $canWarn = $parametros->soporteDuplicado === 'advertir';
        if ($repetido !== null && ! ($canWarn && in_array(InvalidKardex::SOPORTE, $accepted, true))) {
            throw new InvalidKardex("El soporte {$datos->soporte} ya está en {$tipo->nombre} {$repetido}.", $canWarn ? InvalidKardex::SOPORTE : '');
        }
    }

    /**
     * Escribe los movimientos.
     *
     * @param  list<array<string, mixed>>  $lineas
     * @param  array<int, object>  $articulos
     * @param  array<int, object>  $bodegas
     *
     * @throws InvalidKardex
     */
    private function move(int $id, string $fecha, string $flujo, object $tipo, array $lineas, array $articulos, array $bodegas, Parametros $parametros, bool $acceptsNegative): void
    {
        $libro = new Libro($this->registro->db, $parametros);
        $claves = [];
        foreach ($lineas as $linea) {
            foreach (array_filter([$linea['bodega_id'], $linea['destino_id']]) as $bodega) {
                $clave = $this->registro->clave($articulos[$linea['articulo_id']], $bodegas[$bodega], $flujo);
                $claves[$clave->id()] = $clave;
            }
        }
        $this->registro->assertFecha($fecha, array_values($claves), $libro, $parametros);
        if ($tipo->inicial) {
            foreach ($claves as $clave) {
                if ($libro->ultimaFecha($clave) !== '') {
                    throw new InvalidKardex("{$clave->nombre} ya tiene movimientos: el inventario inicial solo puede ser el primero.");
                }
            }
        }

        $recibieron = [];
        $canWarn = $tipo->naturaleza === 'salida' && $parametros->stockNegativo === 'advertir';
        try {
            foreach ($lineas as $linea) {
                $de = static fn (int $bodega): Clave => $claves["{$linea['articulo_id']}|{$bodega}|{$flujo}"];
                $clave = $de($linea['bodega_id']);
                $cantidad = Cifras::cantidad($linea['cantidad']);
                $apunte = new Apunte($id, $linea['id'], $fecha, origen: $linea['origen_id']);
                $origen = $linea['origen_id'] === null ? null : $this->registro->db->table(Libro::MOVIMIENTOS)->where('id', $linea['origen_id'])->first();
                if ($tipo->naturaleza === 'entrada') {
                    if ($origen !== null) {
                        $libro->assertPendiente($origen, $cantidad, $clave);
                    }
                    $libro->entrar($clave, $cantidad, $origen === null ? Cifras::valor($linea['costo_total']) : $libro->costoDeSalida($origen, $cantidad), $apunte);
                    $recibieron[] = $clave;
                } elseif ($origen !== null) {
                    $libro->retirarEntrada($clave, $origen, $cantidad, $apunte);
                } else {
                    $tomadas = $libro->salir($clave, $cantidad, $apunte, $canWarn && $acceptsNegative);
                    if ($tipo->naturaleza === 'traslado') {
                        $recibieron[] = $this->receive($libro, $de($linea['destino_id']), $tomadas, $apunte);
                    }
                }
            }
        } catch (InvalidKardex $e) {
            throw $canWarn ? $e : new InvalidKardex($e->getMessage());
        }
        $this->registro->assertMismoMetodo($recibieron, $parametros);
    }

    /**
     * El destino recibe lo que salió, al mismo costo: una capa por cada una que
     * se tomó, de la más antigua a la más reciente.
     *
     * @param  list<Capa>  $tomadas
     */
    private function receive(Libro $libro, Clave $destino, array $tomadas, Apunte $apunte): Clave
    {
        if (! $destino->metodo->usaCapas()) {
            $tomadas = [new Capa(null, Capa::cantidadDe($tomadas), Capa::valorDe($tomadas))];
        }
        usort($tomadas, static fn (Capa $a, Capa $b): int => $a->entrada <=> $b->entrada);
        foreach ($tomadas as $capa) {
            $libro->entrar($destino, $capa->cantidad, $capa->valor, $apunte);
        }

        return $destino;
    }

    private function assertBorrador(object $documento): void
    {
        if ($documento->estado !== EstadoDocumento::Borrador->value) {
            throw new InvalidKardex('El documento ya no es un borrador: no se puede cambiar.');
        }
    }

    /**
     * @param  array<string, mixed>|null  $before
     * @param  array<string, mixed>  $after
     */
    private function record(?array $before, array $after): void
    {
        [$fields, $lines] = DocumentoRepository::shown($after);
        if ($before === null) {
            $this->registro->auditar(AuditAction::Create, self::AUDIT_FUNCTION, $after['nombre'], new AuditDetail(array_filter($fields, static fn (string $value): bool => $value !== ''), array_values(DocumentoRepository::LINE_LABELS), $lines));

            return;
        }
        [$oldFields, $oldLines] = DocumentoRepository::shown($before);
        $this->registro->auditar(AuditAction::Edit, self::AUDIT_FUNCTION, $after['nombre'], AuditDetail::changes(['Documento' => $after['nombre']], $oldFields, $fields, array_values(DocumentoRepository::LINE_LABELS), $oldLines, $lines));
    }
}
