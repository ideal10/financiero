<?php

declare(strict_types=1);

namespace Modules\GestionHumana\SolicitudCdpNomina;

use App\Audit\AuditAction;
use App\Audit\AuditContext;
use App\Audit\AuditDetail;
use App\Audit\AuditEntry;
use App\Audit\ConnectionAuditLog;
use DateTimeImmutable;
use Illuminate\Database\Connection;
use Modules\GestionHumana\Liquidacion\InvalidLiquidacion;

/** Crea, corrige y anula una solicitud de CDP de nómina. Los valores los calcula el servidor. */
final readonly class SolicitudRecorder
{
    public const string FUNCION = 'Solicitud cdp nomina';

    public const int MAX_DESCRIPCION = 800;

    private const array COLUMNAS = ['Cuenta', 'Nombre', 'Valor'];

    private SolicitudReader $solicitudes;

    public function __construct(private Connection $db)
    {
        $this->solicitudes = new SolicitudReader($db);
    }

    /**
     * @param  string  $visto  el total que vio el usuario
     * @return int su número
     *
     * @throws InvalidLiquidacion
     */
    public function crear(int $liquidacion, string $fecha, string $descripcion, string $visto, AuditContext $auditoria): int
    {
        self::exigirDatos($fecha, $descripcion);

        return $this->db->transaction(function () use ($liquidacion, $fecha, $descripcion, $visto, $auditoria): int {
            // Dos usuarios no la pueden pedir a la vez.
            $this->db->table('humnomina')->where('id_nom', $liquidacion)->lockForUpdate()->first(['id_nom']);
            $nomina = $this->solicitudes->sinSolicitud()->where('n.id_nom', $liquidacion)->first(['n.vigencia', 'n.descripcion'])
                ?? throw new InvalidLiquidacion("La liquidación $liquidacion ya tiene solicitud de CDP o está anulada. Actualice la página y escoja otra.", 'liquidacion');
            self::exigirVigencia($fecha, (string) $nomina->vigencia);
            $propuesta = (new PropuestaSolicitud($this->db))->de($liquidacion);
            if ($propuesta['problemas'] !== []) {
                throw new InvalidLiquidacion('Presupuesto no podría hacer el CDP. '.implode(' ', array_slice($propuesta['problemas'], 0, 3)), 'liquidacion');
            }
            if ($propuesta['total'] <= 0) {
                throw new InvalidLiquidacion("La liquidación $liquidacion no tiene valores para pedir.", 'liquidacion');
            }
            if (abs($propuesta['total'] - (float) $visto) >= 0.01) {
                throw InvalidLiquidacion::cambio();
            }

            $numero = 1 + (int) $this->db->table(SolicitudReader::TABLA)->lockForUpdate()->max('consecutivo');
            $id = (int) $this->db->table(SolicitudReader::TABLA)->insertGetId([
                'consecutivo' => $numero, 'vigencia' => (string) $nomina->vigencia, 'descripcion' => $descripcion, 'total' => $propuesta['total'], 'estado' => 'S', 'id_nom' => $liquidacion, 'fecha' => $fecha,
            ]);
            $this->db->table(SolicitudReader::DETALLE)->insert(array_map(static fn (array $linea): array => ['solicitud_id' => $id, 'codigo' => $linea['codigo'], 'valor' => $linea['valor']], $propuesta['lineas']));
            $this->db->table(SolicitudReader::ENLACE)->where('nomina', $liquidacion)->where('vigencia', $nomina->vigencia)->where('estado', 'S')->update(['solicitud' => $numero]);
            $this->auditar($auditoria, AuditAction::Create, $numero, new AuditDetail([
                'Liquidación' => "$liquidacion - {$nomina->descripcion}",
                'Fecha' => $fecha,
                'Objeto' => $descripcion,
                'Total' => AuditDetail::amount($propuesta['total']),
            ], self::COLUMNAS, self::lineas($propuesta['lineas'])));

            return $numero;
        });
    }

    /**
     * Cambia la fecha y el objeto mientras no tenga CDP.
     *
     * @return bool false si no había cambios: no escribe nada
     *
     * @throws InvalidLiquidacion
     */
    public function editar(int $numero, string $fecha, string $descripcion, AuditContext $auditoria): bool
    {
        self::exigirDatos($fecha, $descripcion);

        return $this->db->transaction(function () use ($numero, $fecha, $descripcion, $auditoria): bool {
            $guardada = $this->exigirPendiente($numero, 'cambiar');
            self::exigirVigencia($fecha, $guardada['vigencia']);
            $antes = ['Fecha' => $guardada['fecha'], 'Objeto' => $guardada['descripcion']];
            $despues = ['Fecha' => $fecha, 'Objeto' => $descripcion];
            if ($antes === $despues) {
                return false;
            }
            $this->db->table(SolicitudReader::TABLA)->where('consecutivo', $numero)->update(['fecha' => $fecha, 'descripcion' => $descripcion]);
            $this->auditar($auditoria, AuditAction::Edit, $numero, AuditDetail::changes(['Liquidación' => (string) $guardada['liquidacion']], $antes, $despues));

            return true;
        });
    }

    /**
     * Deja su liquidación libre para otra solicitud, o para anularla.
     *
     * @throws InvalidLiquidacion
     */
    public function anular(int $numero, AuditContext $auditoria): void
    {
        $this->db->transaction(function () use ($numero, $auditoria): void {
            $guardada = $this->exigirPendiente($numero, 'anular');
            $this->db->table(SolicitudReader::TABLA)->where('consecutivo', $numero)->update(['estado' => 'N']);
            $this->db->table(SolicitudReader::ENLACE)->where('solicitud', $numero)->where('nomina', $guardada['liquidacion'])->update(['solicitud' => 0]);
            $this->auditar($auditoria, AuditAction::Annul, $numero, new AuditDetail([
                'Liquidación' => "{$guardada['liquidacion']} - {$guardada['liquidacion_descripcion']}",
                'Estado' => 'Activa → Anulada',
                'Total' => AuditDetail::amount($guardada['total']),
            ]));
        });
    }

    /**
     * @return array<string, mixed>
     *
     * @throws InvalidLiquidacion
     */
    private function exigirPendiente(int $numero, string $accion): array
    {
        // El CDP bloquea la misma fila al guardarse (SolicitudNominaPendienteQuery::find()).
        $this->db->table(SolicitudReader::TABLA)->where('consecutivo', $numero)->lockForUpdate()->first(['id']);
        $guardada = $this->solicitudes->leer($numero) ?? throw new InvalidLiquidacion("La solicitud $numero no existe.");
        $motivo = match ($guardada['estado']) {
            EstadoSolicitud::Anulada->value => 'ya está anulada',
            EstadoSolicitud::ConCdp->value => "ya tiene el CDP {$guardada['cdp']}",
            default => null,
        };
        if ($motivo !== null) {
            throw new InvalidLiquidacion("La solicitud $numero $motivo. No se puede $accion.");
        }

        return $guardada;
    }

    /** @throws InvalidLiquidacion */
    private static function exigirDatos(string $fecha, string $descripcion): void
    {
        $dia = DateTimeImmutable::createFromFormat('!Y-m-d', $fecha);
        if ($dia === false || $dia->format('Y-m-d') !== $fecha) {
            throw new InvalidLiquidacion('Escriba la fecha de la solicitud.', 'fecha');
        }
        if ($descripcion === '' || mb_strlen($descripcion) > self::MAX_DESCRIPCION) {
            throw new InvalidLiquidacion('Escriba el objeto, de máximo '.self::MAX_DESCRIPCION.' caracteres.', 'descripcion');
        }
    }

    /** Presupuesto no ve la solicitud de una liquidación de otra vigencia. */
    private static function exigirVigencia(string $fecha, string $vigencia): void
    {
        if (substr($fecha, 0, 4) !== $vigencia) {
            throw new InvalidLiquidacion("La fecha debe ser de $vigencia, la vigencia de la liquidación.", 'fecha');
        }
    }

    /**
     * @param  list<array{codigo: string, nombre: string, valor: float}>  $lineas
     * @return list<list<string>>
     */
    private static function lineas(array $lineas): array
    {
        return array_map(static fn (array $linea): array => [$linea['codigo'], $linea['nombre'], AuditDetail::amount($linea['valor'])], $lineas);
    }

    private function auditar(AuditContext $auditoria, AuditAction $accion, int $numero, AuditDetail $detalle): void
    {
        (new ConnectionAuditLog($this->db))->record(new AuditEntry($auditoria, $accion, self::FUNCION, (string) $numero, $detalle));
    }
}
