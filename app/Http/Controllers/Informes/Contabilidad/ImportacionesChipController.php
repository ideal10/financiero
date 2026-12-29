<?php

namespace App\Http\Controllers\Informes\Contabilidad;

use App\Database;
use App\Http\Controllers\Controller;
use App\Storage;
use Modules\Contabilidad\Chip\ArchivoLeido;
use Modules\Contabilidad\Chip\EntidadesReciprocas\CodigosUnicos;
use Modules\Contabilidad\Chip\ImportarCuentas\CuentasCgn;
use Modules\Contabilidad\Chip\ImportarSaldos\SaldosTrimestre;
use Modules\Contabilidad\Chip\InvalidChip;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Throwable;

/**
 * The CHIP screens that replace a table with a file. Each one lists what is
 * stored, reads the whole file first (revisar, which writes nothing) and, once
 * confirmed, replaces (cargar). Replaces cont-importacuentas.php,
 * cont-importarchip.php and cont-codigoscun.php; the logic is in
 * Modules\Contabilidad\Chip, see docs/es/contabilidad/chip-parametros.md.
 */
class ImportacionesChipController extends Controller
{
    use PantallaChip;

    public function cuentas(): void
    {
        $this->page('importar-cuentas', 'importar-cuentas', 'Importar cuentas CGN', ['protocolo' => $this->template('FMT_PLAN_DE_CUENTAS_CGR.csv')]);
    }

    public function getCuentas(): void
    {
        $this->requirePermission('r', json: true);

        $this->respond(['status' => true, 'data' => $this->cuentasCgn()->all()]);
    }

    public function revisarCuentas(): void
    {
        $this->review(fn (): array => [CuentasCgn::read($this->csv()), $this->cuentasCgn()->count()]);
    }

    public function cargarCuentas(): void
    {
        $this->requirePermission('w', json: true);

        $this->save(function (): array {
            $contents = $this->csv();

            return $this->loaded($this->cuentasCgn()->replace(CuentasCgn::read($contents), $this->fileName(), $this->audit()), 'cuenta', 'nombre');
        });
    }

    public function entidades(): void
    {
        $this->page('entidades-reciprocas', 'entidades-reciprocas', 'Código único de entidades recíprocas', ['protocolo' => $this->template('FMT_CODIGO_UNICO_INST_CUIN.csv')]);
    }

    public function getEntidades(): void
    {
        $this->requirePermission('r', json: true);

        $this->respond(['status' => true, 'data' => $this->codigosUnicos()->all()]);
    }

    public function revisarEntidades(): void
    {
        $this->review(fn (): array => [CodigosUnicos::read($this->csv()), $this->codigosUnicos()->count()]);
    }

    public function cargarEntidades(): void
    {
        $this->requirePermission('w', json: true);

        $this->save(function (): array {
            $contents = $this->csv();

            return $this->loaded($this->codigosUnicos()->replace(CodigosUnicos::read($contents), $this->fileName(), $this->audit()), 'id_entidad', 'nombre');
        });
    }

    public function saldos(): void
    {
        $this->page('importar-saldos', 'importar-saldos', 'Importar saldos del trimestre anterior', [
            'anio' => (int) self::now()->format('Y'),
            'trimestres' => SaldosTrimestre::QUARTERS,
            'protocolo' => $this->template('FMT_PLAN_DE_CUENTAS_CGR.csv'),
        ]);
    }

    /**
     * POST vigencia, trimestre.
     */
    public function getSaldos(): void
    {
        $this->requirePermission('r', json: true);

        $this->save(fn (): array => ['data' => $this->saldosTrimestre()->of(...$this->quarter())]);
    }

    public function revisarSaldos(): void
    {
        $this->review(function (): array {
            $quarter = $this->quarter();

            return [$this->saldosFile(), $this->saldosTrimestre()->count(...$quarter)];
        });
    }

    /**
     * POST vigencia, trimestre, archivo.
     */
    public function cargarSaldos(): void
    {
        $this->requirePermission('w', json: true);

        $this->save(function (): array {
            [$year, $quarter] = $this->quarter();
            $file = $this->saldosFile();

            return $this->loaded($this->saldosTrimestre()->replace($year, $quarter, $file, $this->fileName(), $this->audit()), 'cuenta', 'nommbre');
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function page(string $view, string $path, string $title, array $data): void
    {
        $this->requirePermission('r');

        $url = URL.self::BASE_URL.'/'.$path;
        $this->render($view, $title, 'Cargar', 1, $data + [
            'js' => 'Informes/Contabilidad/chip_'.str_replace('-', '_', $view).'.js',
            'puede_cargar' => $this->can('w'),
            'botones' => [
                'nuevo' => ['mostrar' => true, 'url' => $url],
                'duplicar_ventana' => ['mostrar' => true, 'url' => $url],
                'atras' => ['mostrar' => true, 'url' => URL.self::BASE_URL],
            ],
        ]);
    }

    /**
     * What the confirmation needs to say; nothing is written.
     *
     * @param  callable(): array{ArchivoLeido, int}  $read  the file and how many records it replaces
     */
    private function review(callable $read): void
    {
        $this->requirePermission('w', json: true);

        $this->save(function () use ($read): array {
            [$file, $current] = $read();

            return ['registros' => count($file->rows), 'omitidas' => $file->skipped, 'actuales' => $current];
        });
    }

    /**
     * @param  array{previous: int, inserted: int, rejected: list<array<string, string|int|float>>}  $result
     * @return array<string, mixed>
     */
    private function loaded(array $result, string $code, string $name): array
    {
        return [
            'msg' => 'Archivo cargado.',
            'anteriores' => $result['previous'],
            'cargados' => $result['inserted'],
            'rechazados' => array_map(static fn (array $row): array => ['code' => (string) $row[$code], 'name' => (string) $row[$name]], $result['rejected']),
        ];
    }

    /**
     * The path of the uploaded file.
     *
     * @param  list<string>  $extensions
     *
     * @throws InvalidChip
     */
    private function upload(array $extensions, string $message): string
    {
        $file = $_FILES['archivo'] ?? null;
        if (! is_array($file) || ($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK
            || ! in_array(strtolower(pathinfo((string) $file['name'], PATHINFO_EXTENSION)), $extensions, true)) {
            throw new InvalidChip($message);
        }

        return (string) $file['tmp_name'];
    }

    private function fileName(): string
    {
        return mb_substr((string) ($_FILES['archivo']['name'] ?? ''), 0, 150);
    }

    /**
     * @throws InvalidChip
     */
    private function csv(): string
    {
        return (string) file_get_contents($this->upload(['csv', 'txt'], 'Suba un archivo CSV.'));
    }

    /**
     * @throws InvalidChip
     */
    private function saldosFile(): ArchivoLeido
    {
        $path = $this->upload(['xls', 'xlsx', 'ods', 'csv'], 'Suba la plantilla en un archivo de Excel (.xls o .xlsx).');
        try {
            $type = strtolower(pathinfo($this->fileName(), PATHINFO_EXTENSION));
            $spreadsheet = IOFactory::load($path, 0, [['xls' => IOFactory::READER_XLS, 'xlsx' => IOFactory::READER_XLSX, 'ods' => IOFactory::READER_ODS, 'csv' => IOFactory::READER_CSV][$type], IOFactory::READER_XLS, IOFactory::READER_XLSX]);
        } catch (Throwable) {
            throw new InvalidChip('No fue posible leer el archivo. Verifique que sea un libro de Excel y que no tenga contraseña.');
        }

        return SaldosTrimestre::read($spreadsheet);
    }

    /**
     * POST vigencia, trimestre.
     *
     * @return array{int, int}
     *
     * @throws InvalidChip
     */
    private function quarter(): array
    {
        if (preg_match('/^(19|20)\d{2}$/', self::text('vigencia')) !== 1 || ! isset(SaldosTrimestre::QUARTERS[self::text('trimestre')])) {
            throw new InvalidChip('Seleccione la vigencia y el trimestre.');
        }

        return [(int) self::text('vigencia'), (int) self::text('trimestre')];
    }

    private function template(string $name): string
    {
        return Storage::assets()->urlIfExists('formatos/'.$name, download: true) ?? URL.'/formatos/'.$name;
    }

    private function cuentasCgn(): CuentasCgn
    {
        return new CuentasCgn(Database::connection());
    }

    private function codigosUnicos(): CodigosUnicos
    {
        return new CodigosUnicos(Database::connection());
    }

    private function saldosTrimestre(): SaldosTrimestre
    {
        return new SaldosTrimestre(Database::connection());
    }
}
