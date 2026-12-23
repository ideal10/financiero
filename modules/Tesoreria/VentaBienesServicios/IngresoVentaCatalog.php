<?php

declare(strict_types=1);

namespace Modules\Tesoreria\VentaBienesServicios;

use Illuminate\Database\Connection;
use Modules\Tesoreria\OtrosTributos\IngresoCatalog;
use Modules\Tesoreria\RetencionPago\RetencionPagoCatalog;

/**
 * Las listas del formulario: los conceptos contables, cuentas, clasificadores
 * y fuentes son los mismos de Recaudo de impuestos (IngresoCatalog); propio
 * de esta pantalla solo es el concepto de IVA (`conceptoscontables`, módulo
 * 4, tipo IV).
 */
final readonly class IngresoVentaCatalog
{
    public IngresoCatalog $shared;

    public function __construct(private Connection $db)
    {
        $this->shared = new IngresoCatalog($db);
    }

    /**
     * @return list<array{code: string, name: string}>
     */
    public function vatConcepts(): array
    {
        return array_map(
            static fn (object $row): array => ['code' => (string) $row->codigo, 'name' => (string) $row->nombre],
            $this->db->table('conceptoscontables')->select('codigo', 'nombre')->where('modulo', '4')->where('tipo', 'IV')->orderBy('codigo')->get()->all(),
        );
    }

    /**
     * El ingreso con los nombres de sus códigos, como lo recibe la pantalla.
     *
     * @return array{code: string, name: string, active: bool, price: string, vat: string, accounted: string, concept: string, account: array{code: string, name: string}, classifier: string, classifier_account: array{code: string, name: string}, line_count: int, sources: list<array{code: string, name: string}>}
     */
    public function describe(IngresoVentaDetalle $income): array
    {
        $classifier = $this->shared->classifierOf($income->budgetAccount);

        return [
            'code' => $income->code,
            'name' => $income->name,
            'active' => $income->status === 'S',
            'price' => $income->price,
            'vat' => $income->vatConcept,
            'accounted' => $income->accounted,
            'concept' => $income->concept,
            'account' => ['code' => $income->budgetAccount, 'name' => $this->shared->incomeAccount($income->budgetAccount)['name'] ?? ''],
            'classifier' => $classifier ?? '',
            'classifier_account' => ['code' => $income->classifierAccount, 'name' => $this->shared->classifierAccount($classifier, $income->classifierAccount)['name'] ?? ''],
            'line_count' => $income->lineCount,
            'sources' => array_map(fn (string $source): array => ['code' => $source, 'name' => $this->shared->source($source)['name'] ?? ''], $income->sources),
        ];
    }

    /**
     * Revisa cada código contra su catálogo antes de escribir; la página
     * legacy guardaba lo que llegara.
     *
     * @throws InvalidIngresoVenta con el primer valor que falla
     */
    public function validate(IngresoVentaForm $form): void
    {
        if ($this->shared->conceptName($form->concept) === null) {
            throw new InvalidIngresoVenta("El concepto {$form->concept} no es un concepto contable de ingresos de tesorería.");
        }
        if ($form->vatConcept !== '' && ! in_array($form->vatConcept, array_column($this->vatConcepts(), 'code'), true)) {
            throw new InvalidIngresoVenta("El concepto de IVA {$form->vatConcept} no existe.");
        }
        if ($form->budgetAccount !== '') {
            if (! ($this->shared->incomeAccount($form->budgetAccount)['selectable'] ?? false)) {
                throw new InvalidIngresoVenta("La cuenta presupuestal {$form->budgetAccount} no es una cuenta de ingresos seleccionada de detalle.");
            }
            $classifier = $this->shared->classifierOf($form->budgetAccount);
            if ($classifier !== null && $form->classifierAccount === '') {
                throw new InvalidIngresoVenta('Seleccione la cuenta de '.RetencionPagoCatalog::CLASSIFIERS[$classifier].' de la cuenta presupuestal.');
            }
            if ($form->classifierAccount !== '' && $this->shared->classifierAccount($classifier, $form->classifierAccount) === null) {
                throw new InvalidIngresoVenta("La cuenta clasificadora {$form->classifierAccount} no corresponde al clasificador de la cuenta presupuestal.");
            }
        }
        foreach ($form->sources as $source) {
            if ($this->shared->source($source) === null) {
                throw new InvalidIngresoVenta("La fuente {$source} no existe.");
            }
        }
    }
}
