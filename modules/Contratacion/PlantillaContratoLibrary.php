<?php

declare(strict_types=1);

namespace Modules\Contratacion;

use App\Storage;
use App\Storage\Disk;
use App\Storage\StorageException;
use ZipArchive;

/**
 * The contract templates of one tenant, in its assets zone: which ones it
 * has, replacing one with an uploaded .docx, and removing one. A tenant
 * without a template cannot generate that document; templates are never
 * shared between tenants.
 */
final readonly class PlantillaContratoLibrary
{
    /** The largest template accepted, in bytes. */
    public const int MAX_BYTES = 10 * 1024 * 1024;

    public function __construct(private Disk $disk)
    {
    }

    /**
     * The library of the current request's tenant.
     */
    public static function current(): self
    {
        return new self(Storage::assets());
    }

    /**
     * Every template, with whether this tenant has it.
     *
     * @return list<array{key: string, label: string, stored: bool, size: int|null, updated_at: int|null, download_url: string|null}>
     */
    public function all(): array
    {
        return array_map(function (PlantillaContrato $template): array {
            $stored = $this->disk->exists($template->path());

            return [
                'key' => $template->value,
                'label' => $template->label(),
                'stored' => $stored,
                'size' => $stored ? $this->disk->size($template->path()) : null,
                'updated_at' => $stored ? $this->disk->lastModified($template->path()) : null,
                'download_url' => $stored ? $this->disk->url($template->path(), download: true) : null,
            ];
        }, PlantillaContrato::cases());
    }

    /**
     * A local file name of the tenant's $template, for PhpWord's
     * TemplateProcessor, or null when the tenant has none.
     */
    public function localPath(PlantillaContrato $template): ?string
    {
        return $this->disk->firstLocalPath([$template->path()]);
    }

    /**
     * Stores the uploaded $file as the tenant's $template, replacing the one
     * it had.
     *
     * @param  array{name?: string, tmp_name?: string, error?: int, size?: int}  $file  one $_FILES entry
     *
     * @throws InvalidPlantillaContrato when the file is missing, too large or not a Word document
     */
    public function store(PlantillaContrato $template, array $file): void
    {
        if (($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
            throw new InvalidPlantillaContrato('Seleccione el archivo de la plantilla.');
        }

        if (in_array($file['error'] ?? UPLOAD_ERR_OK, [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true)
            || (int) ($file['size'] ?? 0) > self::MAX_BYTES) {
            throw new InvalidPlantillaContrato('La plantilla no puede superar los 10 MB.');
        }

        if (strtolower(pathinfo((string) ($file['name'] ?? ''), PATHINFO_EXTENSION)) !== 'docx'
            || ! self::isWordDocument((string) ($file['tmp_name'] ?? ''))) {
            throw new InvalidPlantillaContrato('La plantilla debe ser un documento de Word (.docx).');
        }

        try {
            $this->disk->storeUpload($file, dirname($template->path()), basename($template->path()), overwrite: true);
        } catch (StorageException) {
            throw new InvalidPlantillaContrato('No se pudo guardar la plantilla, intente de nuevo.');
        }
    }

    /**
     * Removes the tenant's $template; removing one it does not have is not
     * an error.
     */
    public function remove(PlantillaContrato $template): void
    {
        $this->disk->delete($template->path());
    }

    /**
     * Whether $file is a .docx package: a ZIP holding word/document.xml.
     */
    private static function isWordDocument(string $file): bool
    {
        if ($file === '' || ! is_file($file)) {
            return false;
        }

        $zip = new ZipArchive();
        if ($zip->open($file, ZipArchive::RDONLY) !== true) {
            return false;
        }

        try {
            return $zip->locateName('word/document.xml') !== false;
        } finally {
            $zip->close();
        }
    }
}
