<?php

declare(strict_types=1);

namespace Modules\Presupuesto\Modificaciones;

use App\Pdf\Signatory;

/**
 * A budget modification certificate (adición, reducción or traslado
 * presupuestal): the administrative act, its budget items, their totals per
 * funding source and who signs it.
 */
final readonly class ModificacionPresupuestal
{
    public const string ADDITION = 'Adición';

    public const string REDUCTION = 'Reducción';

    public const string TRANSFER = 'Traslado';

    /**
     * @param  list<ModificacionPresupuestalLine>  $lines
     * @param  list<Signatory>  $signatories
     */
    public function __construct(
        public string $title,
        public string $number,
        public string $date,
        public string $fiscalYear,
        public string $kind,
        public string $administrativeAct,
        public float $amount,
        public array $lines,
        public array $signatories = [],
        public string $sourcesJustification = '',
    ) {
    }

    /**
     * The act as ModificacionesModel::selectActoDetalle() returns it (its
     * keys are the legacy contract and keep their names), for the
     * modification the screen asked for: 1 addition, 2 reduction, any other
     * a transfer, as in Modificaciones::pdf(). An act can carry amounts of
     * several kinds, so the kind is not read from them.
     *
     * @param  array<string, mixed>  $act
     * @param  list<Signatory>  $signatories
     */
    public static function fromActDetail(array $act, int $modification, string $title, array $signatories = []): self
    {
        $text = fn (mixed $value): string => trim(is_scalar($value) ? (string) $value : '');
        $number = fn (mixed $value): float => is_numeric($value) ? (float) $value : 0.0;

        [$kind, $amountKey] = match ($modification) {
            1 => [self::ADDITION, 'adicion'],
            2 => [self::REDUCTION, 'reduccion'],
            default => [self::TRANSFER, 'traslado'],
        };

        $lines = [];
        foreach (is_array($act['detalle'] ?? null) ? $act['detalle'] : [] as $detail) {
            $lines[] = new ModificacionPresupuestalLine(
                $text($detail['rubro'] ?? ''),
                $text($detail['nombre_rubro'] ?? ''),
                $text($detail['fuente']['codigo'] ?? ''),
                $text($detail['fuente']['nombre'] ?? ''),
                $number($detail['ingreso']['valor'] ?? 0),
                $number($detail['gasto']['valor'] ?? 0),
            );
        }

        $date = $text($act['fecha'] ?? '');

        return new self(
            $title,
            $text($act['consecutivo'] ?? ''),
            $text($act['fecha_formato'] ?? ''),
            preg_match('/^\d{4}/', $date, $year) === 1 ? $year[0] : '',
            $kind,
            $text($act['descripcion'] ?? ''),
            $number($act[$amountKey] ?? 0),
            $lines,
            $signatories,
        );
    }

    /**
     * El certificado de la modificación de un acto con sus rubros como los
     * lee ModificacionDetalleQuery y, si se guardó con fuentes descuadradas,
     * el motivo (JustificacionFuentesRepository).
     *
     * @param  list<LineaModificacion>  $lineas
     * @param  list<Signatory>  $signatories
     */
    public static function fromLineas(ActoModificable $acto, TipoModificacion $tipo, array $lineas, array $signatories = [], string $justificacionFuentes = ''): self
    {
        return new self(
            $tipo->tituloCertificado(),
            $acto->consecutivo,
            $acto->fechaFormato(),
            preg_match('/^\d{4}/', $acto->fecha, $year) === 1 ? $year[0] : '',
            match ($tipo) {
                TipoModificacion::Adicion => self::ADDITION,
                TipoModificacion::Reduccion => self::REDUCTION,
                TipoModificacion::Traslado => self::TRANSFER,
            },
            $acto->descripcion,
            $acto->valor($tipo),
            array_map(fn (LineaModificacion $linea): ModificacionPresupuestalLine => new ModificacionPresupuestalLine(
                $linea->nombre('rubro'),
                $linea->nombre('nombre_rubro'),
                $linea->fuente,
                $linea->nombre('nombre_fuente'),
                $linea->credito(),
                $linea->contracredito(),
            ), $lineas),
            $signatories,
            $justificacionFuentes,
        );
    }

    /**
     * Whether any funding source's income and expense differ (by more than
     * half a cent), which is when the saved justification is shown.
     */
    public function hasUnbalancedSources(): bool
    {
        foreach ($this->fundingSources() as $source) {
            if (abs($source['income'] - $source['expense']) >= 0.005) {
                return true;
            }
        }

        return false;
    }

    public function isTransfer(): bool
    {
        return $this->kind === self::TRANSFER;
    }

    public function totalIncome(): float
    {
        return array_sum(array_map(fn (ModificacionPresupuestalLine $line): float => $line->income, $this->lines));
    }

    public function totalExpense(): float
    {
        return array_sum(array_map(fn (ModificacionPresupuestalLine $line): float => $line->expense, $this->lines));
    }

    /**
     * The lines added up per funding source, in the order the sources first
     * appear.
     *
     * @return list<array{code: string, name: string, income: float, expense: float}>
     */
    public function fundingSources(): array
    {
        $sources = [];
        foreach ($this->lines as $line) {
            $sources[$line->sourceCode] ??= ['code' => $line->sourceCode, 'name' => $line->sourceName, 'income' => 0.0, 'expense' => 0.0];
            $sources[$line->sourceCode]['income'] += $line->income;
            $sources[$line->sourceCode]['expense'] += $line->expense;
        }

        return array_values($sources);
    }
}
