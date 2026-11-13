<?php

declare(strict_types=1);

namespace App\Storage;

use App\Storage;
use App\Tenancy;

/**
 * The entity's branding images in the assets zone: the logo (escudo),
 * the header image (eng.jpg) and the signatures that reports print.
 *
 * Clones hosting several entities keep one logo per legacy domain code
 * (assets/img/logos/escudo<code>.jpg, assets/img/firmas/<code>/); the rest
 * keep a single imagenes/escudo.jpg. Each lookup tries the domain-code file
 * first, then the plain one:
 *
 *     $this->Image(Branding::logoPath(), 13, 13, 20, 20, 'JPG', ...);
 *     $this->Image(Branding::path('imagenes/eng.jpg'), 23, 10, 25, 25);
 *     <img src="<?= htmlspecialchars(Branding::logoUrl()) ?>">
 */
final class Branding
{
    private const string LOGO = 'imagenes/escudo.jpg';

    /**
     * A local file name of the entity logo, for TCPDF/FPDF Image().
     */
    public static function logoPath(): string
    {
        return self::firstPath(self::logoCandidates());
    }

    /**
     * The URL of the entity logo, for HTML. Served without login.
     */
    public static function logoUrl(): string
    {
        foreach (self::logoCandidates() as $candidate) {
            if (($url = Storage::assets()->urlIfExists($candidate)) !== null) {
                return $url;
            }
        }

        return Storage::assets()->url(self::LOGO);
    }

    /**
     * A local file name of the branding image $path (e.g. imagenes/eng.jpg,
     * imagenes/firma.png), for TCPDF/FPDF Image().
     */
    public static function path(string $path): string
    {
        return self::firstPath([$path]);
    }

    /**
     * A local file name of the signature image $file, from the domain
     * code's signature folder or else imagenes/.
     */
    public static function signaturePath(string $file): string
    {
        $file = basename($file);
        $code = self::domainCode();

        return self::firstPath($code === null
            ? ["imagenes/{$file}"]
            : ["assets/img/firmas/{$code}/{$file}", "imagenes/{$file}"]);
    }

    /**
     * @return list<string>
     */
    private static function logoCandidates(): array
    {
        $code = self::domainCode();

        return $code === null ? [self::LOGO] : ["assets/img/logos/escudo{$code}.jpg", self::LOGO];
    }

    /**
     * localPath() of the first of $paths the tenant has; else the last one
     * under the app root, which is where the legacy clones keep it (so a
     * missing image fails in Image() as it always did).
     *
     * @param  non-empty-list<string>  $paths
     */
    private static function firstPath(array $paths): string
    {
        return Storage::assets()->firstLocalPath($paths) ?? Storage::repoPath($paths[array_key_last($paths)]);
    }

    /**
     * The legacy domain code (codigo_dominio) of the session, or of the
     * current tenant, reduced to a safe path segment.
     */
    private static function domainCode(): ?string
    {
        $code = $_SESSION['codigo_dominio'] ?? null;

        if (($code === null || $code === '') && Tenancy::isEnabled()) {
            $code = Tenancy::current()['legacy_domain_code'];
        }

        $code = preg_replace('/[^A-Za-z0-9_-]/', '', (string) $code);

        return $code === '' ? null : $code;
    }
}
