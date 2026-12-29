<?php

declare(strict_types=1);

namespace Modules\Contabilidad\ExogenaTesoreria\Certificado;

/**
 * The certificate of income and withholdings (DIAN form 220) of a third party
 * in a saved exogenous run: what the screen shows and the PDF prints.
 */
final class Certificado
{
    public function __construct(private readonly CertificadoRepository $repository)
    {
    }

    /**
     * The third parties of a run, in the run's order.
     *
     * @return list<array{documento: string, nombre: string}>
     */
    public function terceros(OrigenCertificado $origin, string $id): array
    {
        $this->repository->exogena($origin, $id);
        $people = [];
        foreach ($this->repository->sumas($origin, $id) as $row) {
            foreach ($people as $person) {
                if (self::same($person['documento'], $row['documento'])) {
                    continue 2;
                }
            }
            $people[] = ['documento' => $row['documento'], 'nombre' => $row['nombre']];
        }

        return $people;
    }

    /**
     * The legacy screen compared documents with ==: numbers written with
     * spaces or leading zeros are one third party.
     */
    private static function same(string $a, string $b): bool
    {
        return $a == $b;
    }

    /**
     * @return array{vigencia: string, retenedor: array<string, string>, tercero: array<string, mixed>, empleado: list<array{nombre: string, renglon1: int|string, renglon2: int}>}
     *
     * @throws InvalidCertificado
     */
    public function of(OrigenCertificado $origin, string $id, string $documento): array
    {
        $run = $this->repository->exogena($origin, $id);
        $rows = $this->repository->sumas($origin, $id);
        $own = array_values(array_filter($rows, static fn (array $row): bool => self::same($row['documento'], $documento)));
        if ($own === []) {
            throw new InvalidCertificado('El tercero no está en esta exógena.');
        }

        // Of a concept that came twice, the first one counts, as legacy.
        $values = [];
        foreach ($own as $row) {
            $values[$row['concepto']] ??= $row['valor'];
        }
        $calculated = CertificadoCalculator::calculate(
            $this->repository->columnas($origin, array_column($rows, 'concepto')),
            $values,
            $this->repository->aportes($run['vigencia'], $own[0]['documento']),
        );
        $person = $own[0];
        unset($person['concepto'], $person['valor']);

        return [
            'vigencia' => $run['vigencia'],
            'retenedor' => $this->repository->retenedor(),
            'tercero' => $person + $calculated,
            'empleado' => CertificadoCalculator::empleado($calculated['renglon_aporte'], $run['vigencia']),
        ];
    }
}
