<?php

declare(strict_types=1);

namespace Modules\Tesoreria\CodigoNotaBancaria;

use Illuminate\Database\Connection;
use Illuminate\Database\Query\Builder;
use Modules\Tesoreria\NotaBancaria\NotaBancariaCatalog;
use Modules\Tesoreria\OtrosTributos\IngresoCatalog;
use Modules\Tesoreria\RetencionPago\RetencionPagoCatalog;

/**
 * Las listas del formulario. Las cuentas, clasificadores y fuentes son las de
 * Recaudo Impuestos (IngresoCatalog); la cuenta contable de cada centro de
 * costo, la que tomaría la nota (NotaBancariaCatalog).
 */
final class CodigoNotaCatalog
{
    public readonly IngresoCatalog $shared;

    public readonly NotaBancariaCatalog $notes;

    /** @var array<string, array<string, string>>  concepto|fecha => centro de costo => cuenta */
    private array $accounts = [];

    /** @var list<array{code: string, name: string}>|null */
    private ?array $costCenters = null;

    public function __construct(private readonly Connection $db)
    {
        $this->shared = new IngresoCatalog($db);
        $this->notes = new NotaBancariaCatalog($db);
    }

    /**
     * Los conceptos contables de notas bancarias (GB, módulo 4).
     *
     * @return list<array{code: string, name: string}>
     */
    public function concepts(): array
    {
        return array_map(
            static fn (object $row): array => ['code' => (string) $row->codigo, 'name' => (string) $row->nombre],
            $this->conceptQuery()->select('codigo', 'nombre')->orderBy('codigo')->get()->all(),
        );
    }

    public function conceptName(string $code): ?string
    {
        $name = $code === '' ? null : $this->conceptQuery()->where('codigo', $code)->value('nombre');

        return $name === null ? null : (string) $name;
    }

    /**
     * La cuenta del concepto en cada centro de costo activo de la entidad,
     * vacía donde no tiene: ahí no se puede hacer la nota.
     *
     * @param  string  $date  Y-m-d
     * @return array<string, string>  centro de costo => cuenta
     */
    public function accountsOf(string $concept, string $date): array
    {
        return $this->accounts[$concept.'|'.$date] ??= array_map(
            fn (string $center): string => $concept === '' ? '' : $this->notes->conceptAccount($concept, $date, $center),
            array_column($this->costCenters(), 'code', 'code'),
        );
    }

    /**
     * @return list<array{code: string, name: string}>
     */
    public function costCenters(): array
    {
        return $this->costCenters ??= $this->notes->costCenters();
    }

    /**
     * Lo que está mal en la configuración del código, en esa fecha.
     *
     * @return list<\Modules\Tesoreria\Parametrizacion\Anomalia>
     */
    public function diagnose(CodigoNota $code, string $date): array
    {
        $settings = $code->settings;
        $account = $settings->account ?? '';

        return CodigoNotaParametrizacion::diagnose(
            $code->type,
            $settings,
            $this->conceptName($settings->concept ?? '') !== null,
            $this->accountsOf($settings->concept ?? '', $date),
            (bool) ($this->shared->incomeAccount($account)['selectable'] ?? false),
            $this->shared->classifierOf($account) !== null,
            $this->shared->source($settings->source ?? '') !== null,
        );
    }

    /**
     * La configuración con los nombres de sus códigos, como la recibe la pantalla.
     *
     * @return array{year: string, concept: string, concept_name: string, account: array{code: string, name: string}, source: array{code: string, name: string}, classifier: string, classifier_account: array{code: string, name: string}}
     */
    public function describe(ConfiguracionNota $settings): array
    {
        $classifier = $this->shared->classifierOf($settings->account);

        return [
            'year' => $settings->year,
            'concept' => $settings->concept,
            'concept_name' => $this->conceptName($settings->concept) ?? '',
            'account' => ['code' => $settings->account, 'name' => $this->shared->incomeAccount($settings->account)['name'] ?? ''],
            'source' => ['code' => $settings->source, 'name' => $this->shared->source($settings->source)['name'] ?? ''],
            'classifier' => $classifier ?? '',
            'classifier_account' => ['code' => $settings->classifierAccount, 'name' => $this->shared->classifierAccount($classifier, $settings->classifierAccount)['name'] ?? ''],
        ];
    }

    /**
     * Revisa cada código contra su catálogo antes de escribir; la página
     * legacy guardaba lo que llegara.
     *
     * @throws InvalidCodigoNota con el primer valor que falla
     */
    public function validate(ConfiguracionNota $settings): void
    {
        if ($this->conceptName($settings->concept) === null) {
            throw new InvalidCodigoNota("El concepto {$settings->concept} no es un concepto contable de notas bancarias.");
        }
        if ($settings->account === '') {
            return;
        }
        if (! ($this->shared->incomeAccount($settings->account)['selectable'] ?? false)) {
            throw new InvalidCodigoNota("La cuenta presupuestal {$settings->account} no es una cuenta de ingresos seleccionada de detalle.");
        }
        if ($this->shared->source($settings->source) === null) {
            throw new InvalidCodigoNota("La fuente {$settings->source} no existe.");
        }
        $classifier = $this->shared->classifierOf($settings->account);
        if ($classifier !== null && $settings->classifierAccount === '') {
            throw new InvalidCodigoNota('Seleccione la cuenta de '.RetencionPagoCatalog::CLASSIFIERS[$classifier].' de la cuenta presupuestal.');
        }
        if ($settings->classifierAccount !== '' && $this->shared->classifierAccount($classifier, $settings->classifierAccount) === null) {
            throw new InvalidCodigoNota("La cuenta clasificadora {$settings->classifierAccount} no corresponde al clasificador de la cuenta presupuestal.");
        }
    }

    private function conceptQuery(): Builder
    {
        return $this->db->table('conceptoscontables')->where('modulo', '4')->where('tipo', 'GB');
    }
}
