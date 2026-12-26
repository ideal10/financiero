<?php

declare(strict_types=1);

namespace Modules\Tesoreria\LegalizacionComision;

use App\Storage\Disk;
use App\Storage\LogicalPath;
use App\Storage\StorageException;

/**
 * Los soportes en PDF de una legalización, en la carpeta de siempre: los viejos se
 * siguen abriendo. `teso_legalizacion_anexos.anexo` guarda la ruta completa.
 *
 * Se guardan todos o ninguno, y antes que la legalización. La pantalla anterior los
 * subía después, sin revisar que fueran PDF, y si uno fallaba no lo decía.
 */
final readonly class AnexosLegalizacion
{
    public const int MAX_BYTES = 20 * 1024 * 1024;

    public const int NAME_LENGTH = 200;

    private const string DIRECTORY = 'anexos/legalizaciones'; // @storage-path

    public function __construct(private Disk $disk)
    {
    }

    /**
     * @param  mixed  $files  $_FILES['archivos'], varios bajo el mismo nombre
     * @param  mixed  $names  el nombre de cada documento, con los mismos índices
     * @return list<array{name: string, path: string}>
     *
     * @throws InvalidLegalizacionComision si uno no sirve o no se pudo guardar
     */
    public function store(mixed $files, mixed $names): array
    {
        $uploads = [];
        foreach (is_array($files) && is_array($files['name'] ?? null) ? $files['name'] : [] as $index => $clientName) {
            $file = [
                'name' => is_scalar($clientName) ? (string) $clientName : '',
                'tmp_name' => (string) ($files['tmp_name'][$index] ?? ''),
                'error' => (int) ($files['error'][$index] ?? UPLOAD_ERR_NO_FILE),
                'size' => (int) ($files['size'][$index] ?? 0),
            ];
            $name = is_array($names) && is_scalar($names[$index] ?? null) ? trim((string) $names[$index]) : '';
            self::assertValid($file, $name);
            $uploads[] = [$file, $name];
        }

        $stored = [];
        foreach ($uploads as [$file, $name]) {
            try {
                $stem = mb_substr(pathinfo(LogicalPath::safeFileName($file['name']), PATHINFO_FILENAME), 0, 80);
                $stored[] = ['name' => $name, 'path' => $this->disk->storeUpload($file, self::DIRECTORY, bin2hex(random_bytes(6))."-{$stem}.pdf")];
            } catch (StorageException) {
                $this->discard($stored);

                throw new InvalidLegalizacionComision("No se pudo guardar el anexo \"{$name}\". Intente de nuevo.");
            }
        }

        return $stored;
    }

    /**
     * Borra los recién subidos de una legalización que no se pudo guardar.
     *
     * @param  list<array{name: string, path: string}>  $stored  lo que devolvió store()
     */
    public function discard(array $stored): void
    {
        foreach ($stored as $attachment) {
            try {
                $this->disk->delete($attachment['path']);
            } catch (StorageException) {
                // El disco ya lo registró.
            }
        }
    }

    /**
     * La dirección para abrirlo; null si ya no está o la ruta no sirve.
     */
    public function url(string $path): ?string
    {
        try {
            return $this->disk->urlIfExists($path);
        } catch (StorageException) {
            return null;
        }
    }

    /**
     * @param  array{name: string, tmp_name: string, error: int, size: int}  $file
     *
     * @throws InvalidLegalizacionComision
     */
    private static function assertValid(array $file, string $name): void
    {
        if ($name === '' || mb_strlen($name) > self::NAME_LENGTH) {
            throw new InvalidLegalizacionComision('Escriba el nombre de cada anexo, de hasta '.self::NAME_LENGTH.' caracteres.');
        }
        if (in_array($file['error'], [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true) || $file['size'] > self::MAX_BYTES) {
            throw new InvalidLegalizacionComision("El anexo \"{$name}\" no puede pasar de 20 MB.");
        }
        if ($file['error'] !== UPLOAD_ERR_OK || ! is_file($file['tmp_name'])) {
            throw new InvalidLegalizacionComision("No se pudo cargar el anexo \"{$name}\". Intente de nuevo.");
        }
        // Se mira el contenido: el nombre y el tipo los pone el navegador.
        if (! str_contains((string) file_get_contents($file['tmp_name'], length: 1024), '%PDF-')) {
            throw new InvalidLegalizacionComision("El anexo \"{$name}\" no es un PDF.");
        }
    }
}
