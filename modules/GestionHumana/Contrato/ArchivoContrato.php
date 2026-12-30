<?php

declare(strict_types=1);

namespace Modules\GestionHumana\Contrato;

use App\Storage\Disk;

/** El contrato firmado que se adjunta, en PDF. En `hum_contratos_anexos` va solo su nombre. */
final readonly class ArchivoContrato
{
    /** En megas. */
    public const int MAXIMO = 10;

    private const string CARPETA = 'informacion/proyectos/temp'; // @storage-path

    public function __construct(private Disk $disco)
    {
    }

    /**
     * @param  array{name?: string, tmp_name?: string, error?: int, size?: int}|null  $archivo  el de $_FILES
     * @return string  con qué nombre quedó; vacío si no se adjuntó
     *
     * @throws InvalidContrato
     */
    public function guardar(?array $archivo): string
    {
        if ($archivo === null || ($archivo['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
            return '';
        }
        if (($archivo['error'] ?? 0) !== UPLOAD_ERR_OK || ($archivo['size'] ?? 0) > self::MAXIMO * 1024 * 1024) {
            throw new InvalidContrato('No se pudo subir el contrato firmado. El máximo es '.self::MAXIMO.' MB.', 'pdf');
        }
        if (file_get_contents((string) $archivo['tmp_name'], false, null, 0, 5) !== '%PDF-') {
            throw new InvalidContrato('El contrato firmado debe ser un PDF.', 'pdf');
        }
        $nombre = 'contrato_'.bin2hex(random_bytes(12)).'.pdf';
        $this->disco->storeUpload($archivo, self::CARPETA, $nombre);

        return $nombre;
    }

    /** El que se subió, si al final no se guardó el contrato. */
    public function descartar(string $nombre): void
    {
        if ($nombre !== '') {
            $this->disco->delete(self::CARPETA.'/'.$nombre);
        }
    }

    /** @return string|null  null si no hay o el archivo ya no está */
    public function url(string $nombre): ?string
    {
        return $nombre === '' ? null : $this->disco->urlIfExists(self::CARPETA.'/'.$nombre);
    }
}
