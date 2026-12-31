<?php

declare(strict_types=1);

namespace Modules\Contratacion\CertificadoContratos;

use App\Audit\AuditAction;
use App\Audit\AuditDetail;
use App\Pdf\LineList;
use Illuminate\Database\Connection;
use Modules\Contratacion\RegistroContrato\RegistroContratoRecorder;
use Modules\Presupuesto\Cdp\AuditoriaCdp;
use Modules\Presupuesto\Cdp\AuditoriaCdpLog;

/**
 * Las funciones de un contrato. El registro de contrato no las tiene, así que se
 * escriben en el certificado y quedan para los siguientes.
 */
final readonly class FuncionesContrato
{
    public const int MAXIMO = 6000;

    private const string TABLA = 'ccp_registro_contrato_funciones';

    public function __construct(private Connection $db)
    {
    }

    /**
     * @param  list<int>  $contratos  los id de `ccp_registro_contrato`
     * @return array<int, list<string>>  por id, solo los que tienen
     */
    public function de(array $contratos): array
    {
        return $this->db->table(self::TABLA)->whereIn('registro_id', $contratos)->pluck('funciones', 'registro_id')
            ->map(static fn (string $funciones): array => LineList::from($funciones))->all();
    }

    /**
     * Las reemplaza; sin ninguna, se borran.
     *
     * @param  string  $texto  una por renglón
     * @return list<string>  las que quedaron
     *
     * @throws InvalidCertificadoContratos
     */
    public function guardar(int $contrato, string $texto, AuditoriaCdp $auditoria): array
    {
        // El formulario envía cada salto de línea como dos letras; la pantalla cuenta una.
        if (mb_strlen(str_replace("\r\n", "\n", $texto)) > self::MAXIMO) {
            throw new InvalidCertificadoContratos('Las funciones admiten hasta '.number_format(self::MAXIMO).' letras.');
        }
        $funciones = LineList::from($texto);

        $this->db->transaction(function () use ($contrato, $funciones, $auditoria): void {
            $registro = $this->db->table('ccp_registro_contrato')->where('id', $contrato)->where('estado', 'A')->lockForUpdate()->first(['codigo', 'vigencia']);
            if ($registro === null) {
                throw new InvalidCertificadoContratos('El contrato ya no está aprobado. Pulse Generar de nuevo.');
            }
            $antes = $this->de([$contrato])[$contrato] ?? [];
            if ($antes === $funciones) {
                return;
            }
            if ($funciones === []) {
                $this->db->table(self::TABLA)->where('registro_id', $contrato)->delete();
            } else {
                $this->db->table(self::TABLA)->updateOrInsert(['registro_id' => $contrato], ['funciones' => implode("\n", $funciones)]);
            }
            $lineas = static fn (array $lista): array => array_map(static fn (string $funcion): array => [$funcion], $lista);
            (new AuditoriaCdpLog($this->db, RegistroContratoRecorder::AUDIT_FUNCTION))->record(
                $auditoria,
                AuditAction::Edit,
                'Editar',
                (int) $registro->codigo,
                AuditDetail::changes(['Registro' => "{$registro->codigo} de {$registro->vigencia}"], [], [], ['Función'], $lineas($antes), $lineas($funciones)),
            );
        });

        return $funciones;
    }
}
