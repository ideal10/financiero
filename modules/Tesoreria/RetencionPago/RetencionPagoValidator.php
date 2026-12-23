<?php

declare(strict_types=1);

namespace Modules\Tesoreria\RetencionPago;

/**
 * Revisa contra los catálogos los códigos que trae el formulario de una
 * retención, para que no se guarde una que los procesos no puedan usar. Lo que
 * se revisa sin catálogos (obligatorios, porcentajes) está en
 * RetencionPago::fromInput().
 */
final readonly class RetencionPagoValidator
{
    public function __construct(private RetencionPagoCatalog $catalog)
    {
    }

    /**
     * @throws InvalidRetencionPago con el número del detalle y lo que está mal
     */
    public function assertValid(RetencionPago $withholding): void
    {
        $concepts = [];
        foreach ($this->catalog->concepts() as $concept) {
            $concepts[$concept['type'].'|'.$concept['code']] = true;
        }

        foreach ($withholding->lines as $index => $line) {
            $error = $this->conceptError($line, $concepts) ?? ($withholding->forThirdParties ? null : $this->budgetError($line));
            if ($error !== null) {
                throw new InvalidRetencionPago('Detalle '.($index + 1).': '.$error);
            }
        }
    }

    /**
     * @param  array<string, true>  $concepts  "TIPO|código"
     */
    private function conceptError(RetencionPagoLinea $line, array $concepts): ?string
    {
        foreach ([CuentasConcepto::CAUSATION => $line->causationConcept, CuentasConcepto::INCOME => $line->incomeConcept, CuentasConcepto::SGR => $line->sgrConcept] as $type => $code) {
            if ($code !== '' && ! isset($concepts[$type.'|'.$code])) {
                return sprintf('el concepto %s %s no existe.', CuentasConcepto::NAMES[$type], $code);
            }
        }

        return null;
    }

    private function budgetError(RetencionPagoLinea $line): ?string
    {
        $account = $this->catalog->incomeAccount($line->account);
        if ($account === null) {
            return "la cuenta presupuestal {$line->account} no existe o no está seleccionada.";
        }
        if ($account['type'] === 'A') {
            return "la cuenta presupuestal {$line->account} es de título; elija una de detalle.";
        }

        $classifier = $this->catalog->classifierOf($account['code']);
        if ($classifier === null) {
            if ($line->classifierAccount !== '') {
                return "la cuenta presupuestal {$line->account} no lleva cuenta clasificadora.";
            }
        } elseif ($this->catalog->classifierAccount($classifier, $line->classifierAccount) === null) {
            return $line->classifierAccount === ''
                ? "la cuenta presupuestal {$line->account} requiere cuenta de ".RetencionPagoCatalog::CLASSIFIERS[$classifier].'.'
                : "la cuenta clasificadora {$line->classifierAccount} no existe en ".RetencionPagoCatalog::CLASSIFIERS[$classifier].'.';
        }

        if ($this->catalog->source($line->source) === null) {
            return "la fuente {$line->source} no existe.";
        }
        if ($line->section !== '' && $this->catalog->section($line->section) === null) {
            return "la sección presupuestal {$line->section} no existe o no está activa.";
        }

        return null;
    }
}
