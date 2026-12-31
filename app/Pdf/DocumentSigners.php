<?php

declare(strict_types=1);

namespace App\Pdf;

use App\Identity\UserDirectory;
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

    /**
     * Los que firman en una fecha un documento sin número, como un certificado que
     * no se guarda: no queda registrado quién firmó. Quien ya no es usuario no firma.
     *
     * @param  string  $date  Y-m-d
     * @return list<Signatory>
     */
    public function onDate(BackedEnum $document, string $date, UserDirectory $users): array
    {
        $rows = $this->db->table('adm_firma as cab')->join('adm_firma_det as det', 'det.firma_id', '=', 'cab.id')
            ->where('cab.llave', $document->value)->where('cab.estado', 1)
            ->where('det.fecha_inicial', '<=', $date)->where('det.fecha_final', '>=', $date)
            ->orderBy('det.orden')->orderBy('det.id')->get(['det.usuario', 'det.cargo']);
        $named = $users->manyByLocalIds($rows->map(static fn (object $row): int => (int) $row->usuario)->all());

        return $rows->filter(static fn (object $row): bool => isset($named[(int) $row->usuario]))
            ->map(static fn (object $row): Signatory => new Signatory(trim($named[(int) $row->usuario]->displayName), trim((string) $row->cargo)))
            ->values()->all();
    }

    /** El id del documento en el catálogo de esta entidad. */
    public function idOf(BackedEnum $document): ?int
    {
        $id = $this->db->table('adm_firma')->where('llave', $document->value)->orderBy('id')->value('id');

        return $id === null ? null : (int) $id;
    }
}
