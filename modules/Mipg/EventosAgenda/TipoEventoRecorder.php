<?php

declare(strict_types=1);

namespace Modules\Mipg\EventosAgenda;

use App\Audit\AuditAction;
use App\Audit\AuditContext;
use App\Audit\AuditDetail;
use App\Query;
use Modules\Mipg\EscrituraParametro;
use Modules\Mipg\InvalidParametroMipg;
use Modules\Planeacion\Agenda\AgendaCatalog;
use mysqli;

/**
 * Writes the types of agenda event (`dominios`, TIPO_EVENTO_AG). `dominios`
 * holds every catalog, so each statement names this one.
 */
final readonly class TipoEventoRecorder
{
    /** `agenda.evento` keeps two characters. */
    private const int LAST_CODE = 99;

    private EscrituraParametro $writer;

    public function __construct(private mysqli $connection)
    {
        $this->writer = new EscrituraParametro($connection, 'dominios', 'valor_inicial', 'Eventos Agenda', 'El tipo de evento');
    }

    /**
     * @return string the new code
     *
     * @throws InvalidParametroMipg
     */
    public function create(TipoEventoForm $form, AuditContext $audit): string
    {
        return $this->writer->transaction(function () use ($form, $audit): string {
            $code = (string) ($this->writer->one('SELECT COALESCE(MAX(valor_inicial + 0), 0) + 1 AS siguiente FROM dominios WHERE nombre_dominio = ? FOR UPDATE', [AgendaCatalog::EVENT_TYPES])['siguiente'] ?? 1);
            if ((int) $code > self::LAST_CODE) {
                throw new InvalidParametroMipg('No se pueden crear más tipos de evento. Cambie uno que ya no use.');
            }
            Query::execute(
                $this->connection,
                'INSERT INTO dominios (nombre_dominio, valor_inicial, descripcion_valor, descripcion_dominio, tipo) VALUES (?, ?, ?, ?, ?)',
                [AgendaCatalog::EVENT_TYPES, (string) (int) $code, $form->name, $form->description, EscrituraParametro::status($form->active)],
            );
            $code = (string) (int) $code;
            $this->writer->audit($audit, AuditAction::Create, $code, new AuditDetail(['Código' => $code, ...$this->fields($code)]));

            return $code;
        });
    }

    /**
     * @throws InvalidParametroMipg
     */
    public function update(string $code, TipoEventoForm $form, AuditContext $audit): void
    {
        $this->change($code, 'descripcion_valor = ?, descripcion_dominio = ?, tipo = ?', [$form->name, $form->description, EscrituraParametro::status($form->active)], $audit);
    }

    /**
     * @throws InvalidParametroMipg
     */
    public function changeStatus(string $code, bool $active, AuditContext $audit): void
    {
        $this->change($code, 'tipo = ?', [EscrituraParametro::status($active)], $audit);
    }

    /**
     * @param  string  $set  a constant of this class
     * @param  list<string>  $values
     */
    private function change(string $code, string $set, array $values, AuditContext $audit): void
    {
        $this->writer->transaction(function () use ($code, $set, $values, $audit): void {
            $before = $this->fields($code);
            Query::execute($this->connection, "UPDATE dominios SET {$set} WHERE nombre_dominio = ? AND valor_inicial = ?", [...$values, AgendaCatalog::EVENT_TYPES, $code]);
            $this->writer->audit($audit, AuditAction::Edit, $code, AuditDetail::changes(['Código' => $code, 'Tipo de evento' => $before['Nombre']], $before, $this->fields($code)));
        });
    }

    /**
     * @return array<string, string>
     *
     * @throws InvalidParametroMipg
     */
    private function fields(string $code): array
    {
        $row = $this->writer->one('SELECT * FROM dominios WHERE nombre_dominio = ? AND valor_inicial = ? FOR UPDATE', [AgendaCatalog::EVENT_TYPES, $code])
            ?? throw new InvalidParametroMipg("El tipo de evento {$code} no existe.");

        return [
            'Nombre' => (string) $row['descripcion_valor'],
            'Descripción' => (string) $row['descripcion_dominio'],
            'Estado' => (string) $row['tipo'] === 'N' ? 'Inactivo' : 'Activo',
        ];
    }
}
