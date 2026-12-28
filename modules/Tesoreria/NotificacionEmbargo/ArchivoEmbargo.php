<?php

declare(strict_types=1);

namespace Modules\Tesoreria\NotificacionEmbargo;

use App\Storage\Disk;
use App\Storage\LogicalPath;
use App\Storage\StorageException;

/**
 * El PDF del oficio de un embargo. Los nuevos van a los archivos privados: solo
 * los abre esta pantalla, a quien tiene permiso de verla. Los anteriores siguen
 * en la carpeta de siempre.
 *
 * Reemplazarlo no borra el anterior: es el soporte de lo que se registró antes.
 */
final readonly class ArchivoEmbargo
{
    public const int MAX_BYTES = 20 * 1024 * 1024;

    public const string TOO_BIG = 'El PDF no puede pasar de 20 MB.';

    public const string NOT_PDF = 'El archivo del oficio debe ser un PDF.';

    public const string NOT_STORED = 'No se pudo cargar el PDF del oficio. Intente de nuevo.';

    private const string DIRECTORY = 'embargos/';

    private const string OLD_DIRECTORY = 'informacion/proyectos/temp/'; // @storage-path

    /** El tamaño de `teso_notificacion_embargo.ruta`. */
    private const int NAME_LENGTH = 100;

    public function __construct(private Disk $private, private Disk $uploads)
    {
    }

    /**
     * @param  mixed  $file  la entrada de $_FILES
     * @return string|null el nombre para la base; null si no se envió ninguno
     *
     * @throws InvalidNotificacionEmbargo
     */
    public function store(mixed $file): ?string
    {
        if (! is_array($file) || is_array($file['error'] ?? null) || ($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
            return null;
        }
        if (in_array($file['error'], [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true) || (int) ($file['size'] ?? 0) > self::MAX_BYTES) {
            throw new InvalidNotificacionEmbargo(self::TOO_BIG);
        }
        if ($file['error'] !== UPLOAD_ERR_OK || ! is_file((string) ($file['tmp_name'] ?? ''))) {
            throw new InvalidNotificacionEmbargo(self::NOT_STORED);
        }
        // Se mira el contenido: el nombre y el tipo los pone el navegador.
        if (! str_contains((string) file_get_contents($file['tmp_name'], length: 1024), '%PDF-')) {
            throw new InvalidNotificacionEmbargo(self::NOT_PDF);
        }
        try {
            $prefix = bin2hex(random_bytes(6)).'-';
            $stem = pathinfo(LogicalPath::safeFileName((string) ($file['name'] ?? '')), PATHINFO_FILENAME);
            $name = $prefix.mb_substr($stem, 0, self::NAME_LENGTH - strlen($prefix) - strlen('.pdf')).'.pdf';
            $this->private->storeUpload($file, self::DIRECTORY, $name);

            return $name;
        } catch (StorageException) {
            throw new InvalidNotificacionEmbargo(self::NOT_STORED);
        }
    }

    /**
     * Borra uno recién subido cuya notificación no se pudo guardar.
     */
    public function discard(?string $name): void
    {
        if ($name === null || $name === '') {
            return;
        }
        try {
            $this->private->delete(self::DIRECTORY.basename($name));
        } catch (StorageException) {
            // El disco ya lo registró.
        }
    }

    /**
     * Dónde está el PDF de un embargo, o null si no se encuentra.
     *
     * La pantalla anterior, al editar sin subir otro PDF, guardaba un nombre nuevo
     * que no existía. El original sigue en la carpeta con el número y el tercero
     * en su nombre: se usa si es el único.
     *
     * @return array{disk: Disk, path: string}|null
     */
    public function locate(Embargo $embargo): ?array
    {
        if ($embargo->file === '') {
            return null;
        }
        $name = basename($embargo->file);
        try {
            foreach ([[$this->private, self::DIRECTORY], [$this->uploads, self::OLD_DIRECTORY]] as [$disk, $directory]) {
                if ($disk->exists($directory.$name)) {
                    return ['disk' => $disk, 'path' => $directory.$name];
                }
            }
            if (preg_match('/^[\w-]+$/', $embargo->thirdParty) !== 1) {
                return null;
            }
            $originals = $this->uploads->files(self::OLD_DIRECTORY, "notificacion_{$embargo->number}_{$embargo->thirdParty}_*.pdf");

            return count($originals) === 1 ? ['disk' => $this->uploads, 'path' => $originals[0]] : null;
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
}
