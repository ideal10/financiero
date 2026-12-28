<?php

declare(strict_types=1);

namespace App\Storage;

/**
 * The separate roots of a tenant's storage (storage/<tenant>/<zone>/). Each
 * keeps the legacy relative path tree under it, and only accepts the
 * top-level prefixes it lists, so a path built for one zone can never reach
 * another: an upload can't overwrite a logo, and a backup is never served.
 */
enum Zone: string
{
    /** Tenant branding and templates: logos, signatures, formatos, plantillas. */
    case Assets = 'assets';

    /** Files users upload and the exports the app generates for them. */
    case Uploads = 'uploads';

    /**
     * DB dumps, logs, the files of the document archive and the court orders of
     * garnishments: never served by file.php. A controller that checks who may
     * read them sends the last two.
     */
    case Private = 'private';

    /**
     * The path prefixes this zone accepts. A prefix ending in "/" is a
     * directory (it also matches the directory itself); any other is a
     * file-name prefix, such as the profile photos sharing assets/img/ with
     * static images.
     *
     * @return list<string>
     */
    public function prefixes(): array
    {
        return match ($this) {
            self::Assets => [
                'assets/img/logos/',
                'assets/img/firmas/',
                'imagenes/',
                'formatos/',
                'plantillas/',
            ],
            self::Uploads => [
                'informacion/',
                'archivos/',
                'files/',
                'anexos/',
                'fotos/',
                'assets/files/',
                'assets/img/tinymce/',
                'assets/img/perfil_',
                'assets/img/modulo_',
                'almacen/archivos/',
                'archivosfacsp/',
            ],
            self::Private => [
                'backups/',
                'logs/',
                'expedientes/',
                'embargos/',
            ],
        };
    }

    /**
     * The directories Disk::deleteDirectory() refuses: every top-level
     * folder of the zone, plus the folders legacy cleanup code wiped although
     * they hold permanent documents (informacion/proyectos/temp is the
     * default folder of uploadFile() for contract PDFs, despite its name).
     *
     * @return list<string>
     */
    public function protectedDirectories(): array
    {
        $topLevel = array_map(
            fn (string $prefix): string => rtrim($prefix, '/'),
            array_filter($this->prefixes(), fn (string $prefix): bool => str_ends_with($prefix, '/')),
        );

        $permanent = match ($this) {
            self::Uploads => [
                'informacion/proyectos',
                'informacion/proyectos/temp',
                'informacion/documentosradicados',
                'informacion/documentosradicados/RA',
                'informacion/documentosradicados/RP',
                'informacion/extractos',
                'informacion/gestion_contratos',
                'informacion/plantillas_contratacion',
                'informacion/calidad_documental',
                'informacion/formatos_unicos',
                'informacion/marco_legal',
                'informacion/protocolos_eticos',
                'informacion/resolucion_no_presupuestal',
                'informacion/ayudas',
                'anexos/legalizaciones',
            ],
            default => [],
        };

        return array_values(array_unique([...$topLevel, ...$permanent]));
    }

    /**
     * Whether file.php may stream this zone's files to the browser.
     */
    public function isServable(): bool
    {
        return $this !== self::Private;
    }

    public function allows(string $path): bool
    {
        foreach ($this->prefixes() as $prefix) {
            if (str_starts_with($path, $prefix) || (str_ends_with($prefix, '/') && $path === rtrim($prefix, '/'))) {
                return true;
            }
        }

        return false;
    }
}
