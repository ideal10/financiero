<?php

declare(strict_types=1);

namespace Modules\Almacen\Kardex;

use App\Audit\AuditAction;
use App\Audit\AuditDetail;
use Illuminate\Database\UniqueConstraintViolationException;

/**
 * Corrige lo confirmado sin tocarlo: la reversión devuelve una línea, toda o en
 * parte; la anulación, lo que falte del documento completo. Cada una es otro
 * documento, con su fecha y vinculado al que corrige.
 */
final readonly class CorreccionRecorder
{
    private DocumentoRepository $documentos;

    public function __construct(private Registro $registro)
    {
        $this->documentos = new DocumentoRepository($registro->db);
    }

    /**
     * @param  array<int, int>  $cantidades  movimiento => cuánto, en diezmilésimas
     * @param  bool  $isAuthorized  aunque haya salidas posteriores, si los parámetros lo dejan
     * @return int el documento de la reversión
     *
     * @throws InvalidKardex
     */
    public function reverse(int $id, array $cantidades, string $fecha, string $motivo, string $llave, bool $isAuthorized = false): int
    {
        if ($cantidades === []) {
            throw new InvalidKardex('Escriba la cantidad por revertir de al menos un artículo.');
        }

        return $this->correct($id, 'reversion', $cantidades, $fecha, $motivo, $llave, $isAuthorized);
    }

    /**
     * @return int el documento de la anulación
     *
     * @throws InvalidKardex
     */
    public function annul(int $id, string $fecha, string $motivo, string $llave, bool $isAuthorized = false): int
    {
        return $this->correct($id, 'anulacion', null, $fecha, $motivo, $llave, $isAuthorized);
    }

    /**
     * @param  array<int, int>|null  $cantidades  null, todo lo pendiente
     */
    private function correct(int $id, string $accion, ?array $cantidades, string $fecha, string $motivo, string $llave, bool $isAuthorized): int
    {
        if ($motivo === '') {
            throw new InvalidKardex('Escriba el motivo.');
        }
        if ($fecha === '') {
            throw new InvalidKardex('Escriba la fecha.');
        }
        try {
            return $this->registro->db->transaction(fn (): int => $this->store($id, $accion, $cantidades, $fecha, $motivo, $llave, $isAuthorized));
        } catch (UniqueConstraintViolationException $e) {
            return $this->documentos->idOfLlave($llave) ?? throw $e;
        }
    }

    /**
     * @param  array<int, int>|null  $cantidades
     */
    private function store(int $id, string $accion, ?array $cantidades, string $fecha, string $motivo, string $llave, bool $isAuthorized): int
    {
        $db = $this->registro->db;
        $original = $this->registro->documento($id);
        $movimientos = $db->table(Libro::MOVIMIENTOS)->where('documento_id', $id)->where('clase', Apunte::NORMAL)->orderByDesc('id')->sharedLock()->get()->keyBy('id');
        $articulos = $this->registro->articulos($movimientos->pluck('articulo_id')->all());
        $bodegas = $this->registro->bodegas($movimientos->pluck('bodega_id')->all());
        $repetida = $this->documentos->idOfLlave($llave);
        if ($repetida !== null) {
            return $repetida;
        }
        $parametros = $this->registro->parametros();
        $libro = new Libro($db, $parametros);
        $before = $this->documentos->find($id) ?? [];
        $this->assertCorrectable($original, $before, $accion);

        $pendientes = $movimientos->map(static fn (object $movimiento): int => $cantidades === null ? $libro->pendiente($movimiento)->cantidad : ($cantidades[$movimiento->id] ?? 0))->filter()->all();
        if ($cantidades !== null && count($pendientes) !== count($cantidades)) {
            throw new InvalidKardex('Hay una línea que no es de este documento.');
        }
        $claves = [];
        foreach (array_keys($pendientes) as $movimiento) {
            $row = $movimientos[$movimiento];
            $claves[$movimiento] = $this->registro->clave($articulos[$row->articulo_id], $bodegas[$row->bodega_id], (string) $row->flujo);
        }
        $this->registro->assertFecha($fecha, array_values($claves), $libro, $parametros);

        $correccion = $this->registro->insertar([
            'tipo_id' => $db->table(Catalogo::Tipos->table())->where('codigo', $accion === 'reversion' ? 'REV' : 'ANU')->value('id'), 'llave' => $llave, 'fecha' => $fecha, 'flujo' => $original->flujo,
            'tercero_documento' => $original->tercero_documento, 'tercero_nombre' => $original->tercero_nombre, 'corrige_id' => $id, 'accion' => $accion, 'estado' => EstadoDocumento::Confirmado->value,
            'motivo' => $motivo, 'autorizado' => (int) ($isAuthorized && $parametros->entradaUsada === 'autorizar'), 'confirmado_en' => $this->registro->audit->recordedAt,
        ]);
        $recibieron = [];
        // De lo último a lo primero: un traslado devuelve antes lo que llegó.
        foreach ($pendientes as $movimiento => $cantidad) {
            $row = $movimientos[$movimiento];
            $apunte = new Apunte($correccion, null, $fecha, Apunte::REVERSION, (int) $movimiento);
            if ($cantidad % Cifras::CANTIDAD !== 0 && Cifras::cantidad($row->cantidad) % Cifras::CANTIDAD === 0 && ! $db->table(Catalogo::Unidades->table())->where('id', $articulos[$row->articulo_id]->unidad_id)->value('decimales')) {
                throw new InvalidKardex("La cantidad de {$articulos[$row->articulo_id]->nombre} va sin decimales.");
            }
            if ($row->cantidad < 0) {
                $libro->devolverSalida($claves[$movimiento], $row, $cantidad, $apunte);
                $recibieron[] = $claves[$movimiento];
            } else {
                $libro->retirarEntrada($claves[$movimiento], $row, $cantidad, $apunte, $isAuthorized);
            }
        }
        $this->registro->assertMismoMetodo($recibieron, $parametros);
        if ($accion === 'anulacion') {
            $db->table(DocumentoRepository::TABLE)->where('id', $id)->update(['estado' => EstadoDocumento::Anulado->value, 'motivo' => $motivo]);
        }
        $this->record($accion, $before, $this->documentos->find($correccion) ?? []);

        return $correccion;
    }

    /**
     * @param  array<string, mixed>  $before
     *
     * @throws InvalidKardex
     */
    private function assertCorrectable(object $original, array $before, string $accion): void
    {
        if ($original->accion !== 'normal') {
            throw new InvalidKardex('Una reversión o una anulación no se revierte: registre un documento nuevo.');
        }
        if ($original->estado !== EstadoDocumento::Confirmado->value) {
            throw new InvalidKardex($original->estado === EstadoDocumento::Anulado->value ? 'El documento ya está anulado.' : 'El documento es un borrador: todavía no ha movido el kardex.');
        }
        if ($accion === 'reversion' && $before['naturaleza'] === 'traslado') {
            throw new InvalidKardex('Un traslado solo se puede anular completo, en sus dos bodegas.');
        }
        // Lo devuelto ya se llevó su parte del costo: se deshace antes.
        $devolucion = $this->registro->db->table(DocumentoRepository::TABLE.' as d')->join(Catalogo::Tipos->table().' as t', 't.id', '=', 'd.tipo_id')
            ->where('d.origen_id', $original->id)->where('d.estado', EstadoDocumento::Confirmado->value)->first(['t.nombre', 'd.numero']);
        if ($devolucion !== null) {
            throw new InvalidKardex("Tiene una devolución. Primero hay que anular: {$devolucion->nombre} {$devolucion->numero}.");
        }
    }

    /**
     * @param  array<string, mixed>  $original
     * @param  array<string, mixed>  $correccion
     */
    private function record(string $accion, array $original, array $correccion): void
    {
        $lines = array_map(static fn (array $linea): array => [$linea['articulo'], $linea['bodega'], Cifras::leida(Cifras::cantidad($linea['cantidad'])), AuditDetail::amount((float) $linea['valor'])], $correccion['movimientos']);
        $header = ['Documento' => $original['nombre'], 'Corregido con' => $correccion['nombre'], 'Fecha' => $correccion['fecha'], 'Motivo' => $correccion['motivo']]
            + ($accion === 'anulacion' ? ['Estado' => 'Confirmado → Anulado'] : []) + ($correccion['autorizado'] ? ['Con salidas posteriores' => 'Autorizado por quien registra'] : []);
        $this->registro->auditar($accion === 'anulacion' ? AuditAction::Annul : AuditAction::Reverse, DocumentoRecorder::AUDIT_FUNCTION, $original['nombre'], new AuditDetail($header, ['Artículo', 'Bodega', 'Cantidad', 'Valor'], $lines));
    }
}
