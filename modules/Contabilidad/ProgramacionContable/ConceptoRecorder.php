<?php

declare(strict_types=1);

namespace Modules\Contabilidad\ProgramacionContable;

use App\Audit\AuditAction;
use App\Audit\AuditContext;
use App\Audit\AuditDetail;
use App\Audit\AuditEntry;
use App\Audit\ConnectionAuditLog;
use Illuminate\Database\Connection;
use Modules\Contabilidad\InvalidParametro;

/**
 * Crea y edita los conceptos contables de un tipo con su auditoría
 * (docs/es/contabilidad/programacion-contable.md). Solo escribe las líneas que
 * cambian: las demás conservan todo lo que tienen, también lo que no se ve.
 */
final readonly class ConceptoRecorder
{
    private const string FUNCION = 'Programación contable';

    public function __construct(private Connection $db, private TipoConcepto $tipo)
    {
    }

    /**
     * @return string el código
     *
     * @throws InvalidParametro
     */
    public function crear(Concepto $nuevo, AuditContext $auditoria): string
    {
        return $this->db->transaction(function () use ($nuevo, $auditoria): string {
            $ultimo = $this->db->table('conceptoscontables')->where($this->tipo->llave())->lockForUpdate()->pluck('codigo')->map(static fn (mixed $codigo): int => (int) $codigo)->max();
            $codigo = str_pad((string) ((int) $ultimo + 1), 2, '0', STR_PAD_LEFT);
            $nuevo = $this->revisar($nuevo, null);

            $this->db->table('conceptoscontables')->insert(['codigo' => $codigo, 'nombre' => $nuevo->nombre, 'almacen' => 'N', 'porcentaje' => $nuevo->porcentaje, ...$this->tipo->llave()]);
            foreach ($nuevo->lineas as $linea) {
                $this->insertar($codigo, $linea);
            }
            $this->auditar($auditoria, AuditAction::Create, $codigo, new AuditDetail(['Tipo' => $this->tipo->nombre, 'Código' => $codigo, ...$nuevo->datos($this->tipo)], LineaConcepto::COLUMNAS, $nuevo->celdas()));

            return $codigo;
        });
    }

    /**
     * @return bool false si no había cambios: no escribe nada
     *
     * @throws InvalidParametro
     */
    public function editar(string $codigo, Concepto $nuevo, AuditContext $auditoria): bool
    {
        return $this->db->transaction(function () use ($codigo, $nuevo, $auditoria): bool {
            $this->db->table('conceptoscontables')->where($this->tipo->llave())->where('codigo', $codigo)->lockForUpdate()->first();
            $antes = (new ConceptosContables($this->db, $this->tipo))->encontrar($codigo) ?? throw new InvalidParametro('El concepto contable no existe.');
            $nuevo = $this->revisar($nuevo, $antes);

            $lineasAntes = self::porId($antes->lineas);
            $eliminadas = array_diff_key($lineasAntes, self::porId($nuevo->lineas));
            $cambiadas = array_filter($nuevo->lineas, static fn (LineaConcepto $linea): bool => $linea->id === 0 || $linea->clave() !== $lineasAntes[$linea->id]->clave());
            $isCabecera = $nuevo->nombre !== $antes->nombre || $nuevo->porcentaje !== $antes->porcentaje;
            if (! $isCabecera && $eliminadas === [] && $cambiadas === []) {
                return false;
            }

            if ($isCabecera) {
                $this->db->table('conceptoscontables')->where($this->tipo->llave())->where('codigo', $codigo)->update(['nombre' => $nuevo->nombre, 'porcentaje' => $nuevo->porcentaje]);
            }
            $this->db->table('conceptoscontables_det')->whereIn('id_det', array_keys($eliminadas))->delete();
            foreach ($cambiadas as $linea) {
                if ($linea->id === 0) {
                    $this->insertar($codigo, $linea);
                } else {
                    $this->db->table('conceptoscontables_det')->where('id_det', $linea->id)->update($linea->toRow());
                }
            }
            $this->auditar($auditoria, AuditAction::Edit, $codigo, AuditDetail::changes(
                ['Tipo' => $this->tipo->nombre, 'Concepto' => $codigo.' - '.$antes->nombre],
                $antes->datos($this->tipo),
                $nuevo->datos($this->tipo),
                LineaConcepto::COLUMNAS,
                $antes->celdas(),
                $nuevo->celdas(),
            ));

            return true;
        });
    }

    /**
     * El concepto como se va a guardar. Lo que ya estaba y no cambia no se
     * revisa, para que una cuenta antigua no impida corregir otro dato.
     *
     * @throws InvalidParametro
     */
    private function revisar(Concepto $nuevo, ?Concepto $antes): Concepto
    {
        $nombre = $antes !== null && $this->tipo->normalizar($antes->nombre) === $nuevo->nombre ? $antes->nombre : $nuevo->nombre;
        if ($nombre !== $antes?->nombre && $this->db->table('conceptoscontables')->where($this->tipo->llave())->where('nombre', $nombre)->exists()) {
            throw new InvalidParametro('Ya existe un concepto de este tipo con ese nombre.', 'nombre');
        }

        $lineasAntes = self::porId($antes->lineas ?? []);
        $lineas = $cambiadas = [];
        foreach ($nuevo->lineas as $linea) {
            if ($linea->id !== 0 && (! isset($lineasAntes[$linea->id]) || in_array($linea->id, array_column($lineas, 'id'), true))) {
                throw new InvalidParametro('Las cuentas del concepto cambiaron mientras lo editaba. Vuelva a abrirlo.', 'filas');
            }
            if ($linea->id === 0 || $linea->clave() !== $lineasAntes[$linea->id]->clave()) {
                $cambiadas[] = $linea = $linea->paraGuardar($this->tipo);
            }
            $lineas[] = $linea;
        }
        $concepto = new Concepto($nombre, $this->tipo->conPorcentaje() || $antes === null ? $nuevo->porcentaje : $antes->porcentaje, $lineas);

        $veces = array_count_values(array_map(static fn (LineaConcepto $linea): string => $linea->clave(), $lineas));
        foreach ($cambiadas as $linea) {
            $this->validar($linea);
            if ($veces[$linea->clave()] > 1) {
                throw new InvalidParametro("La cuenta {$linea->cuenta} está repetida con los mismos datos.", 'filas');
            }
        }
        if ($antes === null || $cambiadas !== [] || count($lineas) !== count($antes->lineas)) {
            $this->validarConjunto($concepto, $cambiadas, $antes);
        }

        return $concepto;
    }

    private function validar(LineaConcepto $linea): void
    {
        if ($linea->cuenta === '') {
            throw new InvalidParametro('Escoja la cuenta de cada fila.', 'filas');
        }
        if (! Fecha::isValida($linea->fecha)) {
            throw new InvalidParametro("Cuenta {$linea->cuenta}: escriba desde qué fecha rige.", 'filas');
        }
        if (! in_array($linea->lado, [LineaConcepto::DEBITO, LineaConcepto::CREDITO], true)) {
            throw new InvalidParametro("Cuenta {$linea->cuenta}: escoja si es débito o crédito.", 'filas');
        }
        $this->exigirActivo('centrocosto', 'id_cc', $linea->centro, "Cuenta {$linea->cuenta}: escoja un centro de costo activo.");
        if ($linea->lado === LineaConcepto::DEBITO && ($this->tipo->isPresupuesto() || $linea->destino !== '' || $linea->asociada !== '')) {
            $this->exigirActivo('almdestinocompra', 'codigo', $linea->destino, "Cuenta {$linea->cuenta}: escoja un destino de compra activo.");
            if ($linea->asociada === '') {
                throw new InvalidParametro("Cuenta {$linea->cuenta}: escoja su cuenta asociada, una de las de crédito.", 'filas');
            }
        }
        (new CuentasLinea($this->db, $this->tipo))->exigir($linea);
    }

    /**
     * @param  list<LineaConcepto>  $cambiadas
     */
    private function validarConjunto(Concepto $concepto, array $cambiadas, ?Concepto $antes): void
    {
        if ($this->tipo->exigeCuentas() && $concepto->lineas === []) {
            throw new InvalidParametro('El concepto no puede guardarse sin cuentas.', 'filas');
        }
        if ($this->tipo->isPresupuesto() && ($concepto->creditos() === [] || $concepto->debitos() === [])) {
            throw new InvalidParametro('Agregue al menos una cuenta débito y una crédito.', 'filas');
        }

        $creditos = $concepto->creditos();
        $creditosAntes = $antes?->creditos() ?? [];
        foreach ($concepto->lineas as $linea) {
            $isSuelta = $linea->lado === LineaConcepto::DEBITO && $linea->asociada !== '' && ! in_array($linea->asociada, $creditos, true);
            if ($isSuelta && (in_array($linea, $cambiadas, true) || in_array($linea->asociada, $creditosAntes, true))) {
                throw new InvalidParametro("El débito {$linea->cuenta} está asociado a la cuenta {$linea->asociada}, que no está entre las de crédito.", 'filas');
            }
        }
    }

    private function exigirActivo(string $tabla, string $columna, string $codigo, string $mensaje): void
    {
        if ($codigo === '' || ! $this->db->table($tabla)->where($columna, $codigo)->where('estado', 'S')->exists()) {
            throw new InvalidParametro($mensaje, 'filas');
        }
    }

    private function insertar(string $codigo, LineaConcepto $linea): void
    {
        $this->db->table('conceptoscontables_det')->insert(['codigo' => $codigo, 'tipocuenta' => 'N', 'estado' => 'S', ...$this->tipo->llave(), ...$linea->toRow()]);
    }

    /**
     * @param  list<LineaConcepto>  $lineas
     * @return array<int, LineaConcepto>  sin las nuevas
     */
    private static function porId(array $lineas): array
    {
        $porId = array_column($lineas, null, 'id');
        unset($porId[0]);

        return $porId;
    }

    private function auditar(AuditContext $auditoria, AuditAction $accion, string $codigo, AuditDetail $detalle): void
    {
        (new ConnectionAuditLog($this->db))->record(new AuditEntry($auditoria, $accion, self::FUNCION, $codigo, $detalle));
    }
}
