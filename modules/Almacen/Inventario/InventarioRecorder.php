<?php

declare(strict_types=1);

namespace Modules\Almacen\Inventario;

use App\Audit\AuditAction;
use App\Audit\AuditContext;
use App\Audit\AuditDetail;
use App\Audit\AuditEntry;
use App\Audit\AuditLog;
use App\Query;
use Closure;
use Modules\Almacen\Inventario\Costeo\MetodoCosteo;
use Modules\Contabilidad\Comprobante\ComprobanteKey;
use Modules\Contabilidad\Comprobante\InvalidComprobanteWrite;
use Modules\Contabilidad\Comprobante\WriteGuard;
use mysqli;
use mysqli_sql_exception;
use Throwable;

/**
 * El único que escribe el Kardex. Un documento se registra completo o nada:
 * bloquea las existencias que toca, siempre en el mismo orden, calcula el costo
 * de lo que sale, escribe cada movimiento con el saldo que deja y hace el
 * comprobante.
 *
 * La existencia nunca es negativa, y nada se registra antes del último
 * movimiento de una existencia: los costos ya dados dejarían de ser los
 * correctos.
 *
 * Usa mysqli, y no el query builder, porque el comprobante se escribe con
 * ComprobanteStore, que es de mysqli, y los dos van en una sola transacción.
 */
final readonly class InventarioRecorder
{
    /** Dos documentos que chocan se vuelven a intentar. */
    private const int INTENTOS = 3;

    private const int LLAVE_REPETIDA = 1062;

    private const int INTERBLOQUEO = 1213;

    private ComprobanteInventario $comprobante;

    /**
     * @param  string  $hoy  Y-m-d
     */
    public function __construct(private mysqli $connection, WriteGuard $guard, private AuditContext $audit, private string $hoy)
    {
        $this->comprobante = new ComprobanteInventario($connection, $guard);
    }

    /**
     * @throws InvalidInventario
     * @throws InvalidComprobanteWrite
     */
    public function registrar(DocumentoBorrador $borrador): DocumentoGuardado
    {
        $this->assertFecha($borrador->fecha);
        self::assertCompleto($borrador);

        return $this->enTransaccion(function () use ($borrador): DocumentoGuardado {
            $bodegas = $this->bodegas($borrador);
            $this->assertExisten($borrador);
            $articulos = $this->articulos($borrador);
            [$documentoId, $numero] = $this->abrir($borrador, null);
            $existencias = $this->bloquear($articulos, array_keys($bodegas), $borrador->control);

            $registradas = [];
            foreach ($borrador->lineas as $indice => $linea) {
                $costo = $this->mover($borrador, $documentoId, $indice + 1, $linea, $articulos[$linea->articuloId], $existencias);
                $registradas[] = ['linea' => $linea, 'articulo' => $articulos[$linea->articuloId], 'costo' => $costo];
            }

            $comprobante = $this->comprobante->crear($borrador, $numero, $bodegas[$borrador->bodegaId], $registradas);
            $this->anotarComprobante($documentoId, $comprobante);
            $this->auditar(AuditAction::Create, $borrador->tipo, $numero, new AuditDetail(
                array_filter([
                    'Documento' => "{$borrador->tipo->label()} {$numero}",
                    'Fecha' => $borrador->fecha,
                    'Control' => $borrador->control->label(),
                    'Bodega' => $bodegas[$borrador->bodegaId],
                    'Bodega de destino' => $bodegas[$borrador->bodegaDestinoId ?? 0] ?? '',
                    'Tercero' => $borrador->tercero,
                    'Dependencia' => (string) $borrador->dependencia,
                    'Soporte' => $borrador->soporte,
                    'RP' => $borrador->rp === null ? '' : "{$borrador->rp} de {$borrador->rpVigencia}",
                    'Descripción' => $borrador->descripcion,
                    'Comprobante' => $comprobante?->lineVoucherId() ?? '',
                ], static fn (string $valor): bool => $valor !== ''),
                ['Artículo', 'Cantidad', 'Costo', 'Centro de costo', 'Cuenta'],
                array_map(static fn (array $fila): array => [
                    "{$fila['articulo']['codigo']} {$fila['articulo']['nombre']}", Decimales::cantidad($fila['linea']->cantidad), AuditDetail::amount($fila['costo'] / 100),
                    $fila['linea']->centroCosto, $fila['linea']->cuenta,
                ], $registradas),
            ));

            return new DocumentoGuardado($documentoId, $borrador->tipo, $numero, $comprobante);
        });
    }

    /**
     * Deshace un documento con otro, al mismo costo.
     *
     * @param  string  $fecha  Y-m-d
     *
     * @throws InvalidInventario
     * @throws InvalidComprobanteWrite
     */
    public function reversar(int $id, string $fecha, string $motivo): DocumentoGuardado
    {
        $this->assertFecha($fecha);
        if ($motivo === '' || mb_strlen($motivo) > DocumentoBorrador::LARGO_DESCRIPCION) {
            throw new InvalidInventario('Escriba el motivo de la reversión, en hasta '.DocumentoBorrador::LARGO_DESCRIPCION.' caracteres.');
        }

        return $this->enTransaccion(function () use ($id, $fecha, $motivo): DocumentoGuardado {
            $original = $this->uno('SELECT * FROM inventario_documentos WHERE id = ? FOR UPDATE', [$id]) ?? throw new InvalidInventario('El documento no existe.');
            if ($original['reversa_id'] !== null) {
                throw new InvalidInventario('Este documento ya es una reversión: no se reversa. Registre un documento nuevo.');
            }
            if ($this->uno('SELECT id FROM inventario_documentos WHERE reversa_id = ?', [$id]) !== null) {
                throw new InvalidInventario('El documento ya está reversado.');
            }

            $borrador = new DocumentoBorrador(
                TipoMovimiento::from((string) $original['tipo']),
                Control::from((string) $original['control']),
                $fecha,
                (int) $original['bodega_id'],
                $motivo,
                [],
                $original['bodega_destino_id'] === null ? null : (int) $original['bodega_destino_id'],
                (string) $original['tercero'],
                $original['dependencia'] === null ? null : (int) $original['dependencia'],
                (string) $original['soporte'],
                $original['rp'] === null ? null : (int) $original['rp'],
                $original['rp_vigencia'] === null ? null : (int) $original['rp_vigencia'],
            );
            if ($borrador->tipo === TipoMovimiento::SaldoInicial) {
                throw new InvalidInventario('El saldo inicial no se reversa: las diferencias se corrigen con una toma física.');
            }
            if ($borrador->tipo === TipoMovimiento::EntregaActivos && $this->uno("SELECT 1 FROM acticrearact WHERE origen = '4' AND estado = 'S' AND documento = ?", [$original['numero']]) !== null) {
                throw new InvalidInventario('Esta entrega ya tiene una orden de activación en Activos fijos.');
            }
            $lineas = array_column(Query::select($this->connection, 'SELECT * FROM inventario_lineas WHERE documento_id = ? ORDER BY orden', [$id]), null, 'id');
            $articulos = $this->leerArticulos(array_values(array_unique(array_map(static fn (array $linea): int => (int) $linea['articulo_id'], $lineas))));
            [$documentoId, $numero] = $this->abrir($borrador, $id);
            $existencias = $this->bloquear($articulos, array_values(array_filter([$borrador->bodegaId, $borrador->bodegaDestinoId])), $borrador->control);
            $porId = array_column(array_merge(...array_map(array_values(...), array_values($existencias))), null, 'id');

            $copias = [];
            foreach ($lineas as $lineaId => $linea) {
                $copias[$lineaId] = $this->escribirLinea($documentoId, [$linea['orden'], $linea['articulo_id'], $linea['cantidad'], $linea['costo'], $linea['referencia'], $linea['centro_costo'], $linea['cuenta']]);
            }

            // El último primero: un traslado se quita de donde llegó antes de volver.
            $movimientos = Query::select($this->connection, 'SELECT m.* FROM inventario_movimientos m JOIN inventario_lineas l ON l.id = m.linea_id WHERE l.documento_id = ? ORDER BY m.id DESC', [$id]);
            foreach ($movimientos as $movimiento) {
                $existencia = $porId[(int) $movimiento['existencia_id']];
                self::assertNoAntes($existencia, $fecha);
                $costeo = $this->costeo($articulos[$existencia->articuloId]);
                $cantidad = self::cantidad($movimiento['cantidad']);
                if ($cantidad > 0) {
                    $costeo->retirar($existencia, (int) $movimiento['id'], $cantidad);
                } else {
                    $costeo->restaurar((int) $movimiento['id']);
                }
                $this->escribirMovimiento($existencia, $copias[(int) $movimiento['linea_id']], $fecha, -$cantidad, -self::valor($movimiento['costo']));
            }

            $comprobante = $original['comprobante_numero'] === null ? null
                : $this->comprobante->reversar(new ComprobanteKey((int) $original['comprobante_tipo'], (int) $original['comprobante_numero']), $fecha, $motivo);
            $this->anotarComprobante($documentoId, $comprobante);
            $this->auditar(AuditAction::Reverse, $borrador->tipo, (int) $original['numero'], new AuditDetail(array_filter([
                'Documento' => "{$borrador->tipo->label()} {$original['numero']}",
                'Estado' => 'Registrado → Reversado',
                'Reversado con' => "{$borrador->tipo->label()} {$numero}",
                'Fecha' => $fecha,
                'Motivo' => $motivo,
                'Comprobante' => $comprobante?->lineVoucherId() ?? '',
            ], static fn (string $valor): bool => $valor !== '')));

            return new DocumentoGuardado($documentoId, $borrador->tipo, $numero, $comprobante);
        });
    }

    /**
     * @param  array<string, mixed>  $articulo
     * @param  array<int, array<int, Existencia>>  $existencias  por artículo y bodega
     * @return int el costo de la línea, en centavos
     */
    private function mover(DocumentoBorrador $borrador, int $documentoId, int $orden, LineaBorrador $linea, array $articulo, array $existencias): int
    {
        $existencia = $existencias[$linea->articuloId][$borrador->bodegaId];
        self::assertNoAntes($existencia, $borrador->fecha);
        $costeo = $this->costeo($articulo);
        $escribir = fn (int $costo, string $referencia): int => $this->escribirLinea($documentoId, [
            $orden, $linea->articuloId, Decimales::texto($linea->cantidad, Decimales::CANTIDAD), Decimales::texto($costo, Decimales::VALOR), $referencia, $linea->centroCosto, $linea->cuenta,
        ]);

        if ($borrador->tipo->isEntrada()) {
            $costo = (int) $linea->costo;
            $movimiento = $this->escribirMovimiento($existencia, $escribir($costo, $linea->referencia), $borrador->fecha, $linea->cantidad, $costo);
            $costeo->recibir($existencia, $movimiento, $linea->cantidad, $costo, $linea->referencia);

            return $costo;
        }

        if ($existencia->cantidad < $linea->cantidad) {
            throw new InvalidInventario("{$existencia->articulo}: solo hay ".Decimales::cantidad($existencia->cantidad).' en la bodega.');
        }
        $partes = $costeo->salida($existencia, $linea->cantidad, $linea->capaId);
        $costo = array_sum(array_column($partes, 'costo'));
        $lineaId = $escribir($costo, count($partes) === 1 ? $partes[0]->referencia : '');
        $costeo->tomar($this->escribirMovimiento($existencia, $lineaId, $borrador->fecha, -$linea->cantidad, -$costo), $partes);

        if ($borrador->bodegaDestinoId !== null) {
            $destino = $existencias[$linea->articuloId][$borrador->bodegaDestinoId];
            self::assertNoAntes($destino, $borrador->fecha);
            // Una entrada por cada capa, para que cada una conserve su costo.
            foreach ($partes as $parte) {
                $costeo->recibir($destino, $this->escribirMovimiento($destino, $lineaId, $borrador->fecha, $parte->cantidad, $parte->costo), $parte->cantidad, $parte->costo, $parte->referencia);
            }
        }

        return $costo;
    }

    /**
     * Escribe una fila del Kardex y deja la existencia como dice.
     */
    private function escribirMovimiento(Existencia $existencia, int $lineaId, string $fecha, int $cantidad, int $costo): int
    {
        $existencia->cantidad += $cantidad;
        $existencia->costo += $costo;
        $existencia->ultimoMovimiento = $fecha;
        $saldo = [Decimales::texto($existencia->cantidad, Decimales::CANTIDAD), Decimales::texto($existencia->costo, Decimales::VALOR)];
        Query::execute($this->connection, 'UPDATE inventario_existencias SET cantidad = ?, costo = ?, ultimo_movimiento = ? WHERE id = ?', [...$saldo, $fecha, $existencia->id]);
        Query::execute(
            $this->connection,
            'INSERT INTO inventario_movimientos (existencia_id, linea_id, fecha, cantidad, costo, saldo_cantidad, saldo_costo) VALUES (?, ?, ?, ?, ?, ?, ?)',
            [$existencia->id, $lineaId, $fecha, Decimales::texto($cantidad, Decimales::CANTIDAD), Decimales::texto($costo, Decimales::VALOR), ...$saldo],
        );

        return (int) $this->connection->insert_id;
    }

    /**
     * @param  list<scalar|null>  $valores  orden, artículo, cantidad, costo, referencia, centro de costo y cuenta
     */
    private function escribirLinea(int $documentoId, array $valores): int
    {
        Query::execute(
            $this->connection,
            'INSERT INTO inventario_lineas (documento_id, orden, articulo_id, cantidad, costo, referencia, centro_costo, cuenta) VALUES (?, ?, ?, ?, ?, ?, ?, ?)',
            [$documentoId, ...$valores],
        );

        return (int) $this->connection->insert_id;
    }

    /**
     * Le da al documento el número que sigue en su tipo.
     *
     * @return array{int, int} id y número
     */
    private function abrir(DocumentoBorrador $borrador, ?int $reversa): array
    {
        $ultimo = (int) ($this->uno('SELECT MAX(numero) AS ultimo FROM inventario_documentos WHERE tipo = ? FOR UPDATE', [$borrador->tipo->value])['ultimo'] ?? 0);
        if ($ultimo === 0 && $borrador->tipo === TipoMovimiento::EntregaActivos) {
            // Sigue la numeración de antes: activos fijos relaciona la orden de activación solo por ese número.
            $ultimo = (int) ($this->uno('SELECT MAX(consecutivo) AS ultimo FROM alm_salida_activos_cab', [])['ultimo'] ?? 0);
        }
        $numero = $ultimo + 1;
        Query::execute(
            $this->connection,
            'INSERT INTO inventario_documentos (tipo, numero, control, fecha, bodega_id, bodega_destino_id, tercero, dependencia, soporte, rp, rp_vigencia, descripcion, reversa_id, usuario_id, creado_en)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
            [
                $borrador->tipo->value, $numero, $borrador->control->value, $borrador->fecha, $borrador->bodegaId, $borrador->bodegaDestinoId, $borrador->tercero,
                $borrador->dependencia, $borrador->soporte, $borrador->rp, $borrador->rpVigencia, $borrador->descripcion, $reversa, $this->audit->userId, $this->audit->recordedAt,
            ],
        );

        return [(int) $this->connection->insert_id, $numero];
    }

    private function anotarComprobante(int $documentoId, ?ComprobanteKey $comprobante): void
    {
        if ($comprobante !== null) {
            Query::execute($this->connection, 'UPDATE inventario_documentos SET comprobante_tipo = ?, comprobante_numero = ? WHERE id = ?', [$comprobante->type, $comprobante->number, $documentoId]);
        }
    }

    /**
     * Las existencias de esos artículos en esas bodegas, creadas si son nuevas
     * y bloqueadas en el mismo orden por todos los documentos.
     *
     * @param  array<int, array<string, mixed>>  $articulos  por id
     * @param  list<int>  $bodegas
     * @return array<int, array<int, Existencia>> por artículo y bodega
     */
    private function bloquear(array $articulos, array $bodegas, Control $control): array
    {
        ksort($articulos);
        sort($bodegas);
        $existencias = [];
        foreach ($articulos as $articuloId => $articulo) {
            foreach ($bodegas as $bodegaId) {
                $llave = [$articuloId, $bodegaId, $control->value];
                Query::execute($this->connection, 'INSERT IGNORE INTO inventario_existencias (articulo_id, bodega_id, control) VALUES (?, ?, ?)', $llave);
                $fila = (array) $this->uno('SELECT id, cantidad, costo, ultimo_movimiento FROM inventario_existencias WHERE articulo_id = ? AND bodega_id = ? AND control = ? FOR UPDATE', $llave);
                $existencias[$articuloId][$bodegaId] = new Existencia(
                    (int) $fila['id'],
                    $articuloId,
                    $bodegaId,
                    (string) $articulo['nombre'],
                    self::cantidad($fila['cantidad']),
                    self::valor($fila['costo']),
                    $fila['ultimo_movimiento'],
                );
            }
        }

        return $existencias;
    }

    /**
     * @return array<int, array<string, mixed>> por id
     *
     * @throws InvalidInventario
     */
    private function articulos(DocumentoBorrador $borrador): array
    {
        $articulos = $this->leerArticulos(array_values(array_unique(array_column($borrador->lineas, 'articuloId'))));
        foreach ($articulos as $articulo) {
            // Lo que queda de un artículo inactivo sí puede salir.
            if ($borrador->tipo->isEntrada() && ! $articulo['activo']) {
                throw new InvalidInventario("{$articulo['nombre']}: el artículo está inactivo.");
            }
        }

        return $articulos;
    }

    /**
     * Los artículos, con sus grupos bloqueados para que nadie cambie el método
     * mientras tanto.
     *
     * @param  list<int>  $ids
     * @return array<int, array<string, mixed>> por id
     *
     * @throws InvalidInventario
     */
    private function leerArticulos(array $ids): array
    {
        $filas = Query::select(
            $this->connection,
            'SELECT a.id, a.codigo, a.nombre, a.activo, g.codigo AS grupo, g.metodo, g.concepto
               FROM inventario_articulos a JOIN inventario_grupos g ON g.id = a.grupo_id
              WHERE a.id IN ('.implode(', ', array_fill(0, count($ids), '?')).') ORDER BY g.id, a.id LOCK IN SHARE MODE',
            $ids,
        );
        if (count($filas) !== count($ids)) {
            throw new InvalidInventario('Uno de los artículos no existe.');
        }

        return array_column($filas, null, 'id');
    }

    /**
     * @return array<int, string> los códigos de las bodegas del documento, por id
     *
     * @throws InvalidInventario
     */
    private function bodegas(DocumentoBorrador $borrador): array
    {
        $bodegas = [];
        foreach (array_filter([$borrador->bodegaId, $borrador->bodegaDestinoId]) as $id) {
            $fila = $this->uno('SELECT codigo FROM inventario_bodegas WHERE id = ? AND activo = 1', [$id]) ?? throw new InvalidInventario('Escoja una bodega activa.');
            $bodegas[$id] = (string) $fila['codigo'];
        }

        return $bodegas ?: throw new InvalidInventario('Escoja una bodega activa.');
    }

    /**
     * @throws InvalidInventario
     */
    private function assertExisten(DocumentoBorrador $borrador): void
    {
        if ($borrador->tercero !== '' && $this->uno('SELECT 1 FROM terceros WHERE cedulanit = ?', [$borrador->tercero]) === null) {
            throw new InvalidInventario('El tercero no existe.');
        }
        if ($borrador->dependencia !== null && $this->uno('SELECT 1 FROM planacareas WHERE codarea = ?', [$borrador->dependencia]) === null) {
            throw new InvalidInventario('La dependencia no existe.');
        }
        if ($borrador->rp !== null && $this->uno('SELECT 1 FROM ccpetrp WHERE consvigencia = ? AND vigencia = ?', [$borrador->rp, $borrador->rpVigencia]) === null) {
            throw new InvalidInventario('El registro presupuestal no existe.');
        }
    }

    /**
     * @throws InvalidInventario
     */
    private static function assertCompleto(DocumentoBorrador $borrador): void
    {
        $tipo = $borrador->tipo;
        $falta = match (true) {
            $borrador->lineas === [] => 'Agregue al menos un artículo.',
            $borrador->descripcion === '' => 'Escriba la descripción.',
            mb_strlen($borrador->descripcion) > DocumentoBorrador::LARGO_DESCRIPCION => 'La descripción admite hasta '.DocumentoBorrador::LARGO_DESCRIPCION.' caracteres.',
            mb_strlen($borrador->soporte) > DocumentoBorrador::LARGO_SOPORTE => 'El soporte admite hasta '.DocumentoBorrador::LARGO_SOPORTE.' caracteres.',
            ($tipo === TipoMovimiento::Traslado) !== ($borrador->bodegaDestinoId !== null), $borrador->bodegaDestinoId === $borrador->bodegaId => 'Escoja una bodega de destino distinta de la de origen.',
            $tipo->pideTercero() && $borrador->tercero === '' => 'Escoja el tercero.',
            $tipo->pideDependencia() && $borrador->dependencia === null => 'Escoja la dependencia.',
            $tipo->pideSoporte() && $borrador->soporte === '' => 'Escriba el soporte: el contrato, la factura o el acta.',
            default => null,
        };
        if ($falta !== null) {
            throw new InvalidInventario($falta);
        }

        foreach ($borrador->lineas as $indice => $linea) {
            $numero = $indice + 1;
            if ($linea->cantidad <= 0) {
                throw new InvalidInventario("Línea {$numero}: la cantidad debe ser mayor que cero.");
            }
            // Solo una entrada dice su costo.
            if ($tipo->isEntrada() !== ($linea->costo !== null) || $linea->costo < 0) {
                throw new InvalidInventario("Línea {$numero}: el valor no es válido.");
            }
            if (mb_strlen($linea->referencia) > DocumentoBorrador::LARGO_REFERENCIA) {
                throw new InvalidInventario("Línea {$numero}: la serie o el lote admite hasta ".DocumentoBorrador::LARGO_REFERENCIA.' caracteres.');
            }
        }
    }

    /**
     * @throws InvalidInventario
     */
    private function assertFecha(string $fecha): void
    {
        if ($fecha > $this->hoy) {
            throw new InvalidInventario('La fecha no puede ser posterior a hoy.');
        }
        $this->comprobante->assertPeriodoAbierto($fecha);
    }

    /**
     * @throws InvalidInventario
     */
    private static function assertNoAntes(Existencia $existencia, string $fecha): void
    {
        $ultimo = $existencia->ultimoMovimiento;
        if ($ultimo !== null && $fecha < $ultimo) {
            throw new InvalidInventario("{$existencia->articulo}: su último movimiento es del ".implode('/', array_reverse(explode('-', $ultimo))).'. Use esa fecha o una posterior.');
        }
    }

    /**
     * @param  array<string, mixed>  $articulo
     */
    private function costeo(array $articulo): MetodoCosteo
    {
        return MetodoCosteo::de(MetodoValoracion::from((string) $articulo['metodo']), $this->connection);
    }

    private function auditar(AuditAction $accion, TipoMovimiento $tipo, int $numero, AuditDetail $detalle): void
    {
        (new AuditLog($this->connection))->record(new AuditEntry($this->audit, $accion, 'Inventario: '.$tipo->label(), (string) $numero, $detalle));
    }

    /**
     * En su propia transacción, o en la de quien llama si hay una abierta: la
     * migración carga todos los saldos iniciales o ninguno.
     *
     * @param  Closure(): DocumentoGuardado  $trabajo
     */
    private function enTransaccion(Closure $trabajo): DocumentoGuardado
    {
        if ((int) ($this->uno('SELECT @@in_transaction AS abierta', [])['abierta'] ?? 0) === 1) {
            return $trabajo();
        }

        for ($intento = 1; ; $intento++) {
            $this->connection->begin_transaction();
            try {
                $guardado = $trabajo();
                $this->connection->commit();

                return $guardado;
            } catch (Throwable $e) {
                // Antes del rollback, que la limpia.
                $error = $e instanceof mysqli_sql_exception ? $e->getCode() : $this->connection->errno;
                $this->connection->rollback();
                if ($e instanceof InvalidInventario || $intento === self::INTENTOS || ! in_array($error, [self::LLAVE_REPETIDA, self::INTERBLOQUEO], true)) {
                    throw $e;
                }
            }
        }
    }

    /**
     * @param  list<scalar|null>  $parametros
     * @return array<string, mixed>|null
     */
    private function uno(string $sql, array $parametros): ?array
    {
        return Query::select($this->connection, $sql, $parametros)[0] ?? null;
    }

    private static function cantidad(mixed $texto): int
    {
        return (int) Decimales::leer((string) $texto, Decimales::CANTIDAD);
    }

    private static function valor(mixed $texto): int
    {
        return (int) Decimales::leer((string) $texto, Decimales::VALOR);
    }
}
