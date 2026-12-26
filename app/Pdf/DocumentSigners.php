<?php

declare(strict_types=1);

namespace App\Pdf;

use BackedEnum;
use Illuminate\Database\Connection;

/**
 * Quiénes firman un PDF según "Firmas pdf" (Administración > Recursos), por la
 * llave del documento (`adm_firma.llave`) y no por su id, que cambia de una
 * entidad a otra.
 *
 * Usa setFirmaPdf() y getFirmaPdf(), que guardan quién firmó cada documento:
 * una página fuera del enrutador carga antes Librerias/core/Helpers.php.
 */
final class DocumentSigners
{
    public function __construct(private readonly Connection $db)
    {
    }

    /**
     * Los firmantes en su orden. Sin nadie registrado para esa fecha, una lista
     * vacía: DocumentPdf::signatures() deja el espacio para firmar a mano.
     *
     * @param  BackedEnum  $document  su valor es la llave del catálogo
     * @param  string  $date  la fecha del documento (Y-m-d), no la de hoy
     * @return list<Signatory>
     */
    public function of(BackedEnum $document, int|string $number, string $date): array
    {
        $id = $this->idOf($document);
        // setFirmaPdf() pone la fecha y el número dentro del SQL: solo pasan si lo son.
        if ($id === null || (int) $number <= 0 || preg_match('/^\d{4}-\d{2}-\d{2}$/D', $date) !== 1) {
            return [];
        }

        $signed = ['firma' => $id, 'consecutivo' => (int) $number, 'fecha' => $date];
        setFirmaPdf($signed);

        return array_values(array_map(Signatory::fromSignedDocumentRow(...), getFirmaPdf($signed)));
    }

    /** El id del documento en el catálogo de esta entidad. */
    public function idOf(BackedEnum $document): ?int
    {
        $id = $this->db->table('adm_firma')->where('llave', $document->value)->orderBy('id')->value('id');

        return $id === null ? null : (int) $id;
    }
}
