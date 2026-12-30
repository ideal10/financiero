<?php

declare(strict_types=1);

namespace Modules\GestionHumana\Descuento;

use App\Audit\AuditDetail;
use Illuminate\Database\Connection;
use Modules\GestionHumana\VariableDescuento\ClaseDescuento;
use Modules\GestionHumana\VariableDescuento\VariableDescuentoRepository;

/**
 * Compara las cuotas de un descuento con el cupo de cada mes
 * (docs/es/gestion-humana/descuentos.md). Solo detiene las libranzas: un
 * embargo lo ordena el juez, y los demás descuentos solo gastan cupo.
 */
final readonly class LimiteLibranza
{
    private CupoRepository $cupos;

    public function __construct(private Connection $db)
    {
        $this->cupos = new CupoRepository($db);
    }

    /** La de la variable; los descuentos sin situación de fondos (SSF) no tienen. */
    public function clase(string $modoPago, string $variable): ClaseDescuento
    {
        $clase = $modoPago !== 'CSF' ? '' : (string) $this->db->table(VariableDescuentoRepository::TABLA)->where('codigo', $variable)->value('clase');

        return ClaseDescuento::tryFrom($clase) ?? ClaseDescuento::SinDefinir;
    }

    /**
     * Los meses con cuotas por pagar del sueldo, con su cupo.
     *
     * @param  list<array<string, mixed>>  $cuotas  mes (AAAA-MM), valor, tipo_pago y estado
     * @param  int  $id  el descuento que se edita, o 0
     * @return list<array<string, mixed>>  mes, valor y CupoDescuento::toArray(); sin meses si el contrato no tiene salario
     */
    public function meses(int $contrato, array $cuotas, int $id = 0): array
    {
        $meses = [];
        foreach ($this->porMes($cuotas) as $mes => $valor) {
            $cupo = $this->cupos->de($contrato, $mes, $id);
            if ($cupo !== null) {
                $meses[] = ['mes' => $mes, 'valor' => $valor, ...$cupo->toArray()];
            }
        }

        return $meses;
    }

    /**
     * Al editar no revisa los meses en que la cuota no sube: una libranza que ya
     * pasaba el límite se puede corregir o bajar.
     *
     * @param  list<array<string, mixed>>  $cuotas
     *
     * @throws InvalidDescuento con el primer mes que no cabe
     */
    public function exigir(int $contrato, ClaseDescuento $clase, array $cuotas, int $id = 0): void
    {
        if ($clase !== ClaseDescuento::Libranza) {
            return;
        }
        $antes = $this->guardadas($id);
        foreach ($this->meses($contrato, $cuotas, $id) as $mes) {
            if ($mes['valor'] > $mes['disponible'] && $mes['valor'] > ($antes[$mes['mes']] ?? 0)) {
                throw new InvalidDescuento(sprintf(
                    'La cuota de %s es de $%s y en ese mes solo hay cupo para $%s: el empleado debe recibir al menos la mitad de su neto.',
                    implode('/', array_reverse(explode('-', $mes['mes']))),
                    AuditDetail::amount($mes['valor']),
                    AuditDetail::amount($mes['disponible']),
                ));
            }
        }
    }

    /**
     * Antes de activar un descuento que estaba inactivo: sus cuotas no contaban.
     *
     * @throws InvalidDescuento si no cabe
     */
    public function exigirReactivacion(int $id): void
    {
        $fila = $this->db->table('humretenempleados')->where('id', $id)->first(['idfuncionario', 'modo_pago', 'id_retencion', 'estado']);
        if ($fila !== null && $fila->estado === 'N') {
            $this->exigir((int) $fila->idfuncionario, $this->clase((string) $fila->modo_pago, (string) $fila->id_retencion), $this->cuotas($id), $id);
        }
    }

    /**
     * Lo que ya se descontaba cada mes, si es una libranza activa.
     *
     * @return array<string, float>
     */
    private function guardadas(int $id): array
    {
        $fila = $id === 0 ? null : $this->db->table('humretenempleados')->where('id', $id)->first(['modo_pago', 'id_retencion', 'estado']);

        return $fila?->estado === 'S' && $this->clase((string) $fila->modo_pago, (string) $fila->id_retencion) === ClaseDescuento::Libranza
            ? $this->porMes($this->cuotas($id))
            : [];
    }

    /** @return list<array<string, mixed>> */
    private function cuotas(int $id): array
    {
        return $this->db->table('humretenempleados_det')->where('cab_id', $id)->orderBy('cuota')->get(['mes', 'valor', 'tipo_pago', 'estado'])
            ->map(static fn (object $cuota): array => (array) $cuota)->all();
    }

    /**
     * @param  list<array<string, mixed>>  $cuotas
     * @return array<string, float>
     */
    private function porMes(array $cuotas): array
    {
        $meses = [];
        foreach ($cuotas as $cuota) {
            $mes = (string) ($cuota['mes'] ?? '');
            if (($cuota['estado'] ?? 'S') === 'P' || ($cuota['tipo_pago'] ?? '') !== CupoRepository::SUELDO || preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $mes) !== 1) {
                continue;
            }
            $meses[$mes] = ($meses[$mes] ?? 0.0) + (float) $cuota['valor'];
        }
        ksort($meses);

        return $meses;
    }
}
