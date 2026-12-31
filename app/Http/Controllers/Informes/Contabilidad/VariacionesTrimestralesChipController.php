<?php

namespace App\Http\Controllers\Informes\Contabilidad;

use App\Database;
use App\Http\Controllers\Controller;
use InvalidArgumentException;
use Modules\Contabilidad\Chip\EntidadChip;
use Modules\Contabilidad\Chip\InvalidChip;
use Modules\Contabilidad\Chip\RangoChip;
use Modules\Contabilidad\Chip\RedContable;
use Modules\Contabilidad\Chip\VariacionesTrimestrales\ArchivoVariaciones;
use Modules\Contabilidad\Chip\VariacionesTrimestrales\Notas;
use Modules\Contabilidad\Chip\VariacionesTrimestrales\VariacionesCalculator;
use Modules\Contabilidad\Chip\VariacionesTrimestrales\VariacionesResult;
use Modules\Contabilidad\Chip\VariacionesTrimestrales\VariacionesSpreadsheet;
use Modules\Contabilidad\VariacionesRelativas\VariacionesRelativasRequest;

/**
 * Informes > Contabilidad > CHIP > CGN2016_01 Variaciones trimestrales
 * significativas. Replaces cont-var_trimestral.php. Only saving or clearing a
 * note writes.
 */
class VariacionesTrimestralesChipController extends Controller
{
    use PeriodoReporteChip;

    public function index(): void
    {
        $this->reportScreen('CGN2016_01 Variaciones trimestrales significativas', 'variaciones-trimestrales', 'variaciones_trimestrales.js', ['excel', 'csv', ['key' => 'txt', 'label' => 'Exportar TXT', 'icon' => 'document']]);
    }

    /**
     * POST vigencia, periodo.
     */
    public function getReporte(): void
    {
        $this->requirePermission('r', json: true);

        $this->save(function (): array {
            $range = $this->range();
            $result = $this->calculate($range);

            return [
                'lines' => self::forScreen($result->lines),
                'totalPrevious' => self::cents($result->totalPrevious),
                'totalCurrent' => self::cents($result->totalCurrent),
                'notes' => array_map(strval(...), array_keys((new Notas(Database::connection()))->accountsWithNotes($range))),
                'canSave' => $this->can('w'),
            ];
        });
    }

    /**
     * POST vigencia, periodo, cuenta.
     */
    public function nota(): void
    {
        $this->requirePermission('r', json: true);

        $this->save(fn (): array => ['nota' => (string) (new Notas(Database::connection()))->find($this->range(), self::text('cuenta'))]);
    }

    /**
     * POST vigencia, periodo, cuenta, nota, saldo (the variation on screen).
     */
    public function guardarNota(): void
    {
        $this->requirePermission('w', json: true);

        $this->save(function (): array {
            ['account' => $account, 'text' => $text, 'balance' => $balance] = $this->note($_POST);
            $notas = new Notas(Database::connection());
            $notas->save($this->range(), $account, $text, $balance, (string) ($_SESSION['usuario'] ?? ''), self::now(), $this->audit());

            return ['msg' => 'Nota guardada.', 'hasNote' => $notas->find($this->range(), $account) !== null];
        });
    }

    /**
     * POST vigencia, periodo, cuenta.
     */
    public function borrarNota(): void
    {
        $this->requirePermission('w', json: true);

        $this->save(function (): array {
            $account = $this->note(['nota' => '', 'saldo' => '0'] + $_POST)['account'];
            $notas = new Notas(Database::connection());
            $notas->clear($this->range(), $account, $this->audit());

            return ['msg' => 'Nota borrada.', 'hasNote' => $notas->find($this->range(), $account) !== null];
        });
    }

    public function excel(): void
    {
        $range = $this->rangeOrStop();
        $result = $this->orStop(fn () => $this->calculate($range));

        $this->download((new VariacionesSpreadsheet($result))->build(), VariacionesSpreadsheet::FILE_NAME);
    }

    public function csv(): void
    {
        $archivo = $this->archivo();

        $this->downloadText($archivo->csv(), $archivo->csvName((string) ($_SESSION['usuario'] ?? '')));
    }

    public function txt(): void
    {
        $this->downloadText($this->archivo()->txt(), ArchivoVariaciones::TXT_NAME);
    }

    private function archivo(): ArchivoVariaciones
    {
        $db = Database::connection();
        $range = $this->rangeOrStop();

        return new ArchivoVariaciones($range, EntidadChip::current($db), (new Notas($db))->ofPeriod($range));
    }

    /**
     * @param  array<string, mixed>  $input
     * @return array{account: string, text: string, balance: float}
     */
    private function note(array $input): array
    {
        try {
            return VariacionesRelativasRequest::note($input);
        } catch (InvalidArgumentException $e) {
            throw new InvalidChip($e->getMessage());
        }
    }

    private function calculate(RangoChip $range): VariacionesResult
    {
        return (new VariacionesCalculator(Database::connection(), RedContable::consolidation()))->calculate($range);
    }
}
