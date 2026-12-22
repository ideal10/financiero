<?php

declare(strict_types=1);

namespace Modules\Presupuesto\VigenciaRegalias;

use App\Audit\AuditAction;
use App\Audit\AuditContext;
use App\Audit\AuditDetail;
use Illuminate\Database\Connection;
use Illuminate\Database\Query\Builder;

/**
 * Lee, crea y activa las vigencias de regalías (`dominios`, VIGENCIA_RG).
 * Reemplaza ccp-vigencia.php y ccp-buscavigencia.php. La tabla no tiene id: una
 * vigencia se reconoce por sus dos años.
 *
 * Como la legacy, crear una la deja activa y solo hay una activa. Diferencias
 * deliberadas (docs/es/presupuesto/vigencia-regalias.md):
 * - una vigencia que encierra a otra también se cruza con ella;
 * - activar deja inactivas todas las demás: a las que compartían un solo año
 *   con la elegida la legacy les borraba el estado;
 * - deja auditoría, que no había.
 */
final readonly class VigenciaRegaliasRepository
{
    private const string DOMINIO = 'VIGENCIA_RG';

    public function __construct(private Connection $db)
    {
    }

    /**
     * Todas, de la más antigua a la más reciente.
     *
     * @return list<VigenciaRegalias>
     */
    public function todas(): array
    {
        return self::leer($this->tabla());
    }

    /**
     * @throws InvalidVigenciaRegalias
     */
    public function crear(VigenciaRegalias $nueva, AuditContext $auditoria, string $funcion): void
    {
        $this->db->transaction(function () use ($nueva, $auditoria, $funcion): void {
            $guardadas = self::leer($this->tabla()->lockForUpdate());
            foreach ($guardadas as $guardada) {
                if ($nueva->seCruza($guardada)) {
                    throw new InvalidVigenciaRegalias("La vigencia {$nueva->nombre()} se cruza con la {$guardada->nombre()}, que ya existe.");
                }
            }

            $this->tabla()->update(['tipo' => 'N']);
            $this->db->table('dominios')->insert([
                'valor_inicial' => $nueva->inicial,
                'valor_final' => $nueva->final,
                'descripcion_valor' => 'VIGENCIAS',
                'nombre_dominio' => self::DOMINIO,
                'tipo' => 'S',
                'descripcion_dominio' => 'VIGENCIAS REGALIAS',
            ]);
            $this->auditar($auditoria, AuditAction::Create, $funcion, $nueva, new AuditDetail([
                'Vigencia de regalías' => $nueva->nombre(),
                'Estado' => 'Activa',
                'Vigencia activa anterior' => self::activas($guardadas),
            ]));
        });
    }

    /**
     * @return bool false si ya era la única activa: no escribe nada
     *
     * @throws InvalidVigenciaRegalias
     */
    public function activar(string $inicial, string $final, AuditContext $auditoria, string $funcion): bool
    {
        return $this->db->transaction(function () use ($inicial, $final, $auditoria, $funcion): bool {
            $guardadas = self::leer($this->tabla()->lockForUpdate());
            $elegida = new VigenciaRegalias($inicial, $final, true);
            if (! in_array($elegida->nombre(), array_map(static fn (VigenciaRegalias $v): string => $v->nombre(), $guardadas), true)) {
                throw new InvalidVigenciaRegalias('La vigencia no existe.');
            }
            $antes = self::activas($guardadas);
            if ($antes === $elegida->nombre()) {
                return false;
            }

            $this->tabla()->update(['tipo' => 'N']);
            $this->tabla()->where('valor_inicial', $inicial)->where('valor_final', $final)->update(['tipo' => 'S']);
            $this->auditar($auditoria, AuditAction::Edit, $funcion, $elegida, AuditDetail::changes(
                [],
                ['Vigencia de regalías activa' => $antes],
                ['Vigencia de regalías activa' => $elegida->nombre()],
            ));

            return true;
        });
    }

    private function tabla(): Builder
    {
        return $this->db->table('dominios')->where('nombre_dominio', self::DOMINIO);
    }

    /**
     * @return list<VigenciaRegalias>
     */
    private static function leer(Builder $consulta): array
    {
        return array_values(array_map(VigenciaRegalias::fromRow(...), $consulta->orderBy('valor_inicial')->get()->all()));
    }

    /**
     * @param  list<VigenciaRegalias>  $vigencias
     */
    private static function activas(array $vigencias): string
    {
        $activas = array_filter($vigencias, static fn (VigenciaRegalias $v): bool => $v->activa);

        return $activas === [] ? 'Ninguna' : implode(', ', array_map(static fn (VigenciaRegalias $v): string => $v->nombre(), $activas));
    }

    private function auditar(AuditContext $auditoria, AuditAction $accion, string $funcion, VigenciaRegalias $vigencia, AuditDetail $detalle): void
    {
        $this->db->table('auditoria')->insert([
            'modulo_id' => $auditoria->moduleId, 'opcion_id' => $auditoria->optionId, 'usuario_id' => $auditoria->userId,
            'accion' => $accion->value, 'ip' => $auditoria->ipAddress, 'nombre_funcion' => $funcion, 'fecha' => $auditoria->recordedAt,
            'consecutivo' => $vigencia->nombre(),
            'detalle' => $detalle->toJson(),
        ]);
    }
}
