<?php

declare(strict_types=1);

namespace Modules\GestionHumana\Norma;

use App\Ideal10\Ideal10Api;
use App\Ideal10\Ideal10ApiUnavailable;
use Closure;
use Illuminate\Database\Connection;

/**
 * Mantiene hum_normas igual a las normas de ideal-10.com, para que el botón
 * Norma siga funcionando cuando ese sitio no responde: entonces queda la última
 * copia. Cada sesión pregunta como mucho cada cinco minutos; si falló, al minuto,
 * para que un sitio caído no demore cada pantalla.
 */
final readonly class CopiaNormas
{
    public const string SESION = 'normasNomina';

    public const int SEGUNDOS = 300;

    public const int SEGUNDOS_TRAS_FALLA = 60;

    /**
     * @param  Closure(): list<Cita>  $leer  las trae de ideal-10.com
     */
    public function __construct(private Connection $db, private Closure $leer)
    {
    }

    public static function fromEnv(Connection $db): self
    {
        return new self($db, static fn (): array => (new NormasIdeal10(Ideal10Api::fromEnv()))->todas());
    }

    /**
     * @param  array<string, mixed>  $sesion  `$_SESSION`
     * @param  int  $ahora  hora Unix
     * @return bool false si no se pudo consultar ideal-10.com y queda la última copia
     */
    public function actualizar(array &$sesion, int $ahora): bool
    {
        $anterior = $sesion[self::SESION] ?? null;
        if (is_array($anterior) && ($anterior['vence'] ?? 0) > $ahora) {
            return (bool) ($anterior['al_dia'] ?? false);
        }

        try {
            $this->reemplazar(($this->leer)());
            $alDia = true;
        } catch (Ideal10ApiUnavailable $error) {
            error_log('Normas de nómina sin actualizar: '.$error->getMessage());
            $alDia = false;
        }
        $sesion[self::SESION] = ['al_dia' => $alDia, 'vence' => $ahora + ($alDia ? self::SEGUNDOS : self::SEGUNDOS_TRAS_FALLA)];

        return $alDia;
    }

    /**
     * Escribe solo si algo cambió: casi siempre son las mismas.
     *
     * @param  list<Cita>  $citas
     */
    private function reemplazar(array $citas): void
    {
        $nuevas = array_column(array_map(static fn (Cita $cita): array => $cita->toRow(), $citas), null, 'id');
        ksort($nuevas);

        $this->db->transaction(function () use ($nuevas): void {
            $actuales = $this->db->table(NormaRepository::TABLA)->orderBy('id')->lockForUpdate()->get()
                ->mapWithKeys(static fn (object $fila): array => [(int) $fila->id => Cita::fromRow($fila)?->toRow()])->all();
            if ($actuales === $nuevas) {
                return;
            }
            $this->db->table(NormaRepository::TABLA)->delete();
            $this->db->table(NormaRepository::TABLA)->insert(array_values($nuevas));
        }, 3);
    }
}
