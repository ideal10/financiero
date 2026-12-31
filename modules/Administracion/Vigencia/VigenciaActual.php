<?php

declare(strict_types=1);

namespace Modules\Administracion\Vigencia;

use App\Audit\AuditAction;
use App\Audit\AuditContext;
use App\Audit\AuditDetail;
use App\Audit\AuditEntry;
use App\Audit\ConnectionAuditLog;
use Illuminate\Database\Connection;
use Modules\Administracion\InvalidFormulario;

/**
 * El año de trabajo de la entidad (`parametros`) y el paso al siguiente, de
 * Administración > Recursos > Iniciar año.
 */
final readonly class VigenciaActual
{
    public const string AUDIT_FUNCTION = 'Iniciar año';

    public const string CHANGED = 'La vigencia actual cambió. Recargue la página.';

    public const string NOT_CURRENT = 'No se inició el año: hay otra vigencia activa que seguiría siendo la actual. No se guardó nada.';

    /** El módulo Tesorería, en `tesoingresos_det`. */
    private const int TREASURY = 4;

    public function __construct(private Connection $db)
    {
    }

    /**
     * La activa; si hay varias, la última, que es la que toma todo el sistema.
     */
    public function year(): int
    {
        return (int) $this->db->table('parametros')->where('estado', 'S')->orderByDesc('id_para')->value('vigencia');
    }

    /**
     * Deja como actual el año que sigue al que se muestra. Si ya existía solo
     * lo activa. Si el nuevo no tiene parametrizados los ingresos de Tesorería,
     * le copia los del anterior.
     *
     * Se conserva: solo se desactiva la vigencia actual, no otras que
     * hubieran quedado activas.
     *
     * @param  int  $shown  la actual que vio quien confirma
     * @return int el año nuevo
     *
     * @throws InvalidFormulario
     */
    public function startNext(int $shown, AuditContext $audit): int
    {
        return $this->db->transaction(function () use ($shown, $audit): int {
            $this->db->table('parametros')->lockForUpdate()->get(['id_para']);
            $current = $this->year();
            if ($current === 0 || $current !== $shown) {
                throw new InvalidFormulario(self::CHANGED);
            }
            $new = $current + 1;
            $this->db->table('parametros')->where('vigencia', (string) $current)->update(['estado' => 'N']);
            $exists = $this->db->table('parametros')->where('vigencia', (string) $new)->exists();
            if ($exists) {
                $this->db->table('parametros')->where('vigencia', (string) $new)->update(['estado' => 'S']);
            } else {
                $this->db->table('parametros')->insert(['vigencia' => (string) $new, 'libre' => '', 'libre2' => '', 'estado' => 'S']);
            }
            $copied = $this->copyIncomeParameters((string) $current, (string) $new);
            if ($this->year() !== $new) {
                throw new InvalidFormulario(self::NOT_CURRENT);
            }
            $others = $this->db->table('parametros')->where('estado', 'S')->where('vigencia', '<>', (string) $new)->orderBy('vigencia')->pluck('vigencia')->all();
            ConnectionAuditLog::forModuleZero($this->db)->record(new AuditEntry($audit, $exists ? AuditAction::Edit : AuditAction::Create, self::AUDIT_FUNCTION, (string) $new, new AuditDetail([
                'Vigencia iniciada' => (string) $new,
                'Vigencia actual' => "{$current} → {$new}",
                'Resultado' => "Completado: {$new} quedó como la vigencia actual",
                "Vigencia {$new}" => $exists ? 'Ya existía: se activó' : 'Se creó',
                "Vigencia {$current}" => 'Se desactivó',
                'Parámetros de ingresos de Tesorería' => match ($copied) {
                    null => "{$new} ya los tenía: no se copiaron",
                    0 => "{$current} no tenía: no se copió ninguno",
                    default => "Se copiaron {$copied} de {$current}",
                },
                ...($others === [] ? [] : ['Otras vigencias que siguen activas' => implode(', ', $others)]),
            ])));

            return $new;
        });
    }

    /**
     * @return int|null cuántas líneas copió; null si el nuevo ya las tenía
     */
    private function copyIncomeParameters(string $from, string $to): ?int
    {
        $isConfigured = $this->db->table('tesoingresos')->join('tesoingresos_det', 'tesoingresos.codigo', '=', 'tesoingresos_det.codigo')
            ->where('tesoingresos_det.modulo', self::TREASURY)->where('tesoingresos_det.vigencia', $to)->exists();
        if ($isConfigured) {
            return null;
        }
        $rows = $this->db->table('tesoingresos_det')->where('vigencia', $from)->distinct()->get(['codigo', 'concepto', 'modulo', 'tipoconce', 'porcentaje', 'estado']);
        foreach ($rows->chunk(500) as $chunk) {
            $this->db->table('tesoingresos_det')->insert($chunk->map(static fn (object $row): array => [
                ...(array) $row, 'vigencia' => $to, 'cuentapres' => '', 'cuenta_clasificadora' => '', 'fuente' => '', 'seccion' => '',
            ])->values()->all());
        }

        return $rows->count();
    }
}
