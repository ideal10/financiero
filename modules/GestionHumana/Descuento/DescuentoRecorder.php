<?php

declare(strict_types=1);

namespace Modules\GestionHumana\Descuento;

use App\Audit\AuditAction;
use App\Audit\AuditContext;
use App\Audit\AuditEntry;
use App\Audit\ConnectionAuditLog;
use DateTimeImmutable;
use Illuminate\Database\Connection;
use Modules\GestionHumana\Contrato\RetiroRepository;
use Modules\GestionHumana\Novedad\NovedadNomina;

/**
 * Crea, edita, activa e inactiva los descuentos: el descuento, sus cuotas y la auditoría se
 * guardan juntos o no se guarda nada (docs/es/gestion-humana/descuentos.md).
 *
 * Una cuota que ya está en una nómina no se toca: el egreso la encuentra por su mes.
 */
final readonly class DescuentoRecorder
{
    public const string TABLA = 'humretenempleados';

    /** El nombre de la función en el reporte de auditoría. */
    public const string FUNCION = 'Descuentos de nomina';

    private CatalogoDescuento $catalogo;

    private CuotaRepository $cuotas;

    private LimiteLibranza $limite;

    public function __construct(private Connection $db)
    {
        $this->catalogo = new CatalogoDescuento($db);
        $this->cuotas = new CuotaRepository($db);
        $this->limite = new LimiteLibranza($db);
    }

    /**
     * @return int el número del descuento
     *
     * @throws InvalidDescuento
     */
    public function crear(DescuentoForm $form, AuditContext $auditoria): int
    {
        return $this->db->transaction(function () use ($form, $auditoria): int {
            if ($form->cuotas === []) {
                throw new InvalidDescuento('Escriba en cuántas cuotas se descuenta.', 'cuotas');
            }
            $variable = $this->catalogo->variable($form->modo, $form->variable);
            $cuotas = $this->conTipoPago($form->cuotas);
            $documento = $this->documento($form->contrato, $cuotas);
            $this->limite->exigir($form->contrato, $this->limite->clase($form->modo, $variable), $cuotas);

            $id = (int) $this->db->table(self::TABLA)->insertGetId([
                'descripcion' => $form->descripcion, 'id_retencion' => $variable, 'fecha' => $form->fecha, 'empleado' => $documento, 'deuda' => $form->valor(), 'ncuotas' => count($cuotas),
                'estado' => 'S', 'idfuncionario' => $form->contrato, 'modo_pago' => $form->modo, 'habilitado' => 'H', 'tipopago' => CupoRepository::SUELDO,
                // Columnas del sistema anterior que nadie lee.
                'sncuotas' => 0, 'valorcuota' => 0, 'modopago' => 'I', 'id_ssf' => '', 'mes' => '',
            ]);
            foreach ($cuotas as $indice => $cuota) {
                $this->db->table(CuotaRepository::TABLA)->insert(['cab_id' => $id, 'cuota' => $indice + 1, 'mes' => $cuota['mes'], 'valor' => $cuota['valor'], 'tipo_pago' => $cuota['tipo_pago'], 'estado' => 'S']);
            }
            $this->auditar($auditoria, AuditAction::Create, $id);

            return $id;
        });
    }

    /**
     * Cambia la fecha, la descripción y las cuotas pendientes. El contrato, el modo de pago,
     * la variable y el número de cuotas quedan como se crearon.
     *
     * @return bool false si no había cambios: no escribe nada
     *
     * @throws InvalidDescuento
     */
    public function editar(int $id, DescuentoForm $form, AuditContext $auditoria): bool
    {
        return $this->db->transaction(function () use ($id, $form, $auditoria): bool {
            $guardado = $this->guardado($id);
            $contrato = (int) $guardado->idfuncionario;
            $antes = NovedadNomina::Descuento->foto($this->db, $id);
            $cuotas = $this->cuotas->de($id);
            $cambiadas = $this->cambiadas($cuotas, $form->cuotas);
            $cabecera = ['fecha' => $form->fecha, 'descripcion' => $form->descripcion];
            if ($cambiadas === [] && $form->fecha === (string) $guardado->fecha && $form->descripcion === (string) $guardado->descripcion) {
                return false;
            }
            if ($cambiadas !== []) {
                $cambiadas = $this->conTipoPago($cambiadas);
                $cabecera['empleado'] = $this->documento($contrato, array_values($cambiadas));
                $quedan = array_map(static fn (CuotaDescuento $cuota): array => $cambiadas[$cuota->id] ?? $cuota->paraCupo(), $cuotas);
                $this->limite->exigir($contrato, $this->limite->clase((string) $guardado->modo_pago, (string) $guardado->id_retencion), $quedan, $id);
                foreach ($cambiadas as $cuota) {
                    $this->db->table(CuotaRepository::TABLA)->where('id', $cuota['id'])->update(['mes' => $cuota['mes'], 'valor' => $cuota['valor'], 'tipo_pago' => $cuota['tipo_pago']]);
                }
                $cabecera['deuda'] = round(array_sum(array_column($quedan, 'valor')), 2);
            }
            $this->db->table(self::TABLA)->where('id', $id)->update($cabecera);
            $this->auditar($auditoria, AuditAction::Edit, $id, $antes);

            return true;
        });
    }

    /**
     * Inactivo no se descuenta. Uno pagado solo vuelve a activo si le quedaron cuotas sin
     * pagar, porque se anuló su egreso.
     *
     * @throws InvalidDescuento
     */
    public function cambiarEstado(int $id, bool $activar, AuditContext $auditoria): void
    {
        $this->db->transaction(function () use ($id, $activar, $auditoria): void {
            $estado = (string) $this->guardado($id)->estado;
            if ($estado === 'P' && ! ($activar && DescuentoEncontrado::sePuedeActivar($estado, $this->cuotas->de($id)))) {
                throw new InvalidDescuento('El descuento ya está pagado.');
            }
            if ($estado === ($activar ? 'S' : 'N')) {
                throw new InvalidDescuento('El descuento ya estaba '.($activar ? 'activo' : 'inactivo').'.');
            }
            if ($activar) {
                $this->limite->exigirReactivacion($id);
            }
            $antes = NovedadNomina::Descuento->foto($this->db, $id);
            $this->db->table(self::TABLA)->where('id', $id)->update(['estado' => $activar ? 'S' : 'N']);
            $this->auditar($auditoria, AuditAction::Edit, $id, $antes);
        });
    }

    /** @throws InvalidDescuento */
    private function guardado(int $id): object
    {
        return $this->db->table(self::TABLA)->where('id', $id)->lockForUpdate()->first(['idfuncionario', 'modo_pago', 'id_retencion', 'fecha', 'descripcion', 'estado']) ?? throw new InvalidDescuento('El descuento no existe.');
    }

    /**
     * Las pendientes que llegan distintas. De las que ya están en una nómina no se mira lo que
     * mande la pantalla.
     *
     * @param  list<CuotaDescuento>  $guardadas
     * @param  list<array{id: int, mes: string, valor: float, tipo_pago: string}>  $escritas
     * @return array<int, array{id: int, mes: string, valor: float, tipo_pago: string}>  por su id
     *
     * @throws InvalidDescuento si no son las mismas: alguien las cambió mientras tanto
     */
    private function cambiadas(array $guardadas, array $escritas): array
    {
        $porId = array_column($escritas, null, 'id');
        if (count($escritas) !== count($guardadas) || count($porId) !== count($guardadas)) {
            throw new InvalidDescuento('Las cuotas no son las que están guardadas. Recargue la página.', 'cuotas');
        }
        $cambiadas = [];
        foreach ($guardadas as $cuota) {
            $escrita = $porId[$cuota->id] ?? throw new InvalidDescuento('Las cuotas no son las que están guardadas. Recargue la página.', 'cuotas');
            if ($cuota->pendiente() && ($escrita['mes'] !== $cuota->mes || abs($escrita['valor'] - $cuota->valor) >= 0.005 || $escrita['tipo_pago'] !== $cuota->tipoPago)) {
                $cambiadas[$cuota->id] = $escrita;
            }
        }

        return $cambiadas;
    }

    /**
     * @template T of array
     *
     * @param  T  $cuotas
     * @return T
     *
     * @throws InvalidDescuento
     */
    private function conTipoPago(array $cuotas): array
    {
        $tipos = [];

        return array_map(function (array $cuota) use (&$tipos): array {
            $tipos[$cuota['tipo_pago']] ??= $this->catalogo->tipoPago($cuota['tipo_pago']);

            return ['tipo_pago' => $tipos[$cuota['tipo_pago']]] + $cuota;
        }, $cuotas);
    }

    /**
     * El documento de la persona, por el que la nómina encuentra el descuento.
     *
     * @param  list<array{mes: string}>  $cuotas
     *
     * @throws InvalidDescuento si ya se retiró para el mes de alguna cuota
     */
    private function documento(int $contrato, array $cuotas): string
    {
        $fila = $this->db->table('hum_contratos')->where('id', $contrato)->first(['tercero', 'estado']) ?? throw new InvalidDescuento("El contrato $contrato no existe.", 'contrato');
        if ($fila->estado === 'TERMINADO') {
            $retiro = (new RetiroRepository($this->db))->fecha($contrato) ?? throw new InvalidDescuento("El contrato $contrato está terminado y no tiene fecha de retiro. Escríbala en su Historial.", 'contrato');
            if (max(array_column($cuotas, 'mes')) > substr($retiro, 0, 7)) {
                throw new InvalidDescuento("La persona del contrato $contrato se retiró el ".(new DateTimeImmutable($retiro))->format('d/m/Y').': no puede tener cuotas después de ese mes.', 'cuotas');
            }
        }

        return (string) $fila->tercero;
    }

    /** @param  array{campos: array<string, string>, lineas: list<list<string>>}|null  $antes */
    private function auditar(AuditContext $auditoria, AuditAction $accion, int $id, ?array $antes = null): void
    {
        (new ConnectionAuditLog($this->db))->record(new AuditEntry($auditoria, $accion, self::FUNCION, (string) $id, NovedadNomina::Descuento->auditar($this->db, $id, $antes)));
    }
}
