<?php

namespace App\Http\Controllers\Informes\Contabilidad;

use App\Database;
use DomainException;
use Modules\Contabilidad\Chip\EntidadChip;
use Modules\Contabilidad\Chip\InvalidChip;
use Modules\Contabilidad\Chip\RangoChip;
use Modules\Contabilidad\VariacionesRelativas\PeriodoChip;
use Modules\Contabilidad\VigenciaUsuario;

/**
 * What the CHIP reports share: a fiscal year and a CHIP period, their toolbar
 * and their downloads.
 */
trait PeriodoReporteChip
{
    use PantallaChip;

    /**
     * @param  array<string, string>  $exports  toolbar button => label
     * @param  int  $later  how many years after the user's one the screen offers
     */
    private function renderReport(string $view, string $title, string $path, array $exports = [], int $later = 0): void
    {
        $this->requirePermission('r');

        $db = Database::connection();
        $year = (int) ((new VigenciaUsuario(Database::mysqli()))->of((string) ($_SESSION['cedulausu'] ?? '')) ?: self::now()->format('Y'));
        $here = ['mostrar' => true, 'url' => URL.self::BASE_URL.'/'.$path];
        $botones = ['nuevo' => $here, 'duplicar_ventana' => $here, 'atras' => ['mostrar' => true, 'url' => URL.self::BASE_URL]];
        foreach ($exports as $button => $label) {
            $botones[$button] = ['mostrar' => true, 'funcion' => "exportar('{$button}')", 'nombre' => $label];
        }

        $this->render($view, $title, 'Reporte', 1, [
            'js' => 'Informes/Contabilidad/chip_'.str_replace('-', '_', $view).'.js',
            'entidad' => EntidadChip::current($db),
            'vigencias' => range($year + $later, $year - 2),
            'vigencia' => $year,
            'periodos' => array_map(static fn (PeriodoChip $period): array => $period->toArray(), PeriodoChip::active($db)),
            'botones' => $botones,
        ]);
    }

    /**
     * The fiscal year and period posted as `vigencia` and `periodo` (the id of chip_periodos).
     *
     * @throws InvalidChip
     */
    private function range(): RangoChip
    {
        $period = PeriodoChip::activeById(Database::connection(), (int) self::text('periodo'));
        if (preg_match('/^(19|20)\d{2}$/', self::text('vigencia')) !== 1 || $period === null || ! $period->hasValidMonths()) {
            throw new InvalidChip('Seleccione la vigencia y el periodo.');
        }

        return new RangoChip((int) self::text('vigencia'), $period);
    }

    /**
     * The range of a download's form; a wrong one ends the request with why.
     */
    private function rangeOrStop(): RangoChip
    {
        $this->requirePermission('r');

        return $this->orStop($this->range(...));
    }

    /**
     * What a download needs; a refusal ends the request with its message.
     *
     * @template T
     *
     * @param  callable(): T  $build
     * @return T
     */
    private function orStop(callable $build): mixed
    {
        try {
            return $build();
        } catch (DomainException $e) {
            $this->stop($e->getMessage());
        }
    }

    private function stop(string $message): never
    {
        header('Content-Type: text/plain; charset=utf-8');
        echo $message;
        die();
    }

    private function downloadText(string $content, string $fileName): never
    {
        header('Content-Type: text/plain; charset=utf-8');
        header('Content-Disposition: attachment;filename="'.str_replace(['"', "\r", "\n"], '', $fileName).'"');
        header('Content-Length: '.strlen($content));
        echo $content;
        die();
    }

    /**
     * An amount as the legacy screens printed it: rounded to cents by PHP,
     * which the browser's formatter does not do the same way, and without "-0".
     */
    private static function cents(mixed $value): mixed
    {
        return is_float($value) ? round($value, 2) + 0.0 : $value;
    }

    /**
     * The rows of a report with their amounts as the screen prints them.
     *
     * @param  list<object>  $lines
     * @return list<array<string, mixed>>
     */
    private static function forScreen(array $lines): array
    {
        return array_map(static fn (object $line): array => array_map(self::cents(...), get_object_vars($line)), $lines);
    }
}
