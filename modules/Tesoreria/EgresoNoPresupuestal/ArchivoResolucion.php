<?php

declare(strict_types=1);

namespace Modules\Tesoreria\EgresoNoPresupuestal;

use App\Storage\Disk;
use App\Storage\LogicalPath;
use App\Storage\StorageException;

/**
 * El archivo de la resolución que ordena el pago, en los archivos de la entidad,
 * en la misma carpeta de la pantalla anterior: los viejos se siguen abriendo.
 *
 * Cada uno se guarda con un prefijo único. Antes conservaba su nombre y
 * reemplazaba al de otro egreso que se llamara igual, y se subía a una carpeta
 * temporal que cualquiera vaciaba al abrir la pantalla.
 */
final readonly class ArchivoResolucion
{
    public const array EXTENSIONS = ['pdf', 'jpg', 'jpeg', 'png', 'doc', 'docx', 'xls', 'xlsx'];

    public const int MAX_BYTES = 20 * 1024 * 1024;

    public const string TOO_BIG = 'El archivo no puede pasar de 20 MB.';

    public const string NOT_STORED = 'No se pudo cargar el archivo de la resolución. Intente de nuevo.';

    private const string ROOT = 'informacion/resolucion_no_presupuestal/'; // @storage-path

    /** El tamaño de `tesopagotercerosvigant.archivo`. */
    private const int NAME_LENGTH = 100;

    /**
     * @param  string  $domain  el código de dominio de la entidad, si tiene: su subcarpeta
     */
    public function __construct(private Disk $disk, private string $domain = '')
    {
    }

    /**
     * @param  mixed  $file  la entrada de $_FILES
     * @return string|null el nombre para la base; null si no se envió ninguno
     *
     * @throws InvalidEgresoNoPresupuestal
     */
    public function store(mixed $file): ?string
    {
        if (! is_array($file) || is_array($file['error'] ?? null) || ($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
            return null;
        }
        $clientName = (string) ($file['name'] ?? '');
        $extension = strtolower(pathinfo($clientName, PATHINFO_EXTENSION));
        if (! in_array($extension, self::EXTENSIONS, true)) {
            throw new InvalidEgresoNoPresupuestal('El archivo de la resolución debe ser '.strtoupper(implode(', ', self::EXTENSIONS)).'.');
        }
        if ((int) ($file['size'] ?? 0) > self::MAX_BYTES) {
            throw new InvalidEgresoNoPresupuestal(self::TOO_BIG);
        }
        try {
            $prefix = bin2hex(random_bytes(6)).'-';
            $stem = pathinfo(LogicalPath::safeFileName($clientName), PATHINFO_FILENAME);
            $name = $prefix.mb_substr($stem, 0, self::NAME_LENGTH - strlen($prefix) - strlen($extension) - 1).'.'.$extension;
            $this->disk->storeUpload($file, $this->directory(), $name);

            return $name;
        } catch (StorageException) {
            throw new InvalidEgresoNoPresupuestal(self::NOT_STORED);
        }
    }

    /**
     * Borra uno recién subido cuyo egreso no se pudo guardar.
     */
    public function discard(?string $name): void
    {
        if ($name === null || $name === '') {
            return;
        }
        try {
            $this->disk->delete($this->directory().basename($name));
        } catch (StorageException) {
            // El disco ya lo registró.
        }
    }

    /**
     * La dirección para descargarlo; null si no tiene o ya no está.
     */
    public function url(string $name): ?string
    {
        if ($name === '') {
            return null;
        }
        try {
            return $this->disk->urlIfExists($this->directory().basename($name), download: true);
        } catch (StorageException) {
            return null;
        }
    }

    /**
     * El nombre sin el prefijo, para mostrarlo.
     */
    public static function displayName(string $name): string
    {
        return (string) preg_replace('/^[0-9a-f]{12}-/', '', $name);
    }

    private function directory(): string
    {
        return self::ROOT.($this->domain === '' ? '' : $this->domain.'/');
    }
}
