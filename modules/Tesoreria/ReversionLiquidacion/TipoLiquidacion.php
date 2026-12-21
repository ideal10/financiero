<?php

declare(strict_types=1);

namespace Modules\Tesoreria\ReversionLiquidacion;

/**
 * The three liquidations the treasury reverses with the same screen: their
 * tables, the voucher they post (and the reversal voucher, the type plus
 * 2000), their menu option and their URL.
 *
 * Ingresos internos and recaudo transferencia key their rows by number and
 * movement type: the reversals made before this screen (by the deleted
 * legacy pages) left the liquidation's 101 row in R and wrote a 301 row
 * with the reversal's date and concept. Otros tributos has no movement type.
 */
enum TipoLiquidacion: string
{
    case IngresosInternos = 'ingresos-internos';
    case OtrosTributos = 'otros-tributos';
    case RecaudoTransferencia = 'recaudo-transferencia';

    /** The liquidation's header table. */
    public function table(): string
    {
        return match ($this) {
            self::IngresosInternos => 'tesosinrecaudos',
            self::OtrosTributos => 'tesorecaudos',
            self::RecaudoTransferencia => 'tesorecaudotransferencialiquidar',
        };
    }

    /** The liquidation's lines table. */
    public function linesTable(): string
    {
        return $this->table().'_det';
    }

    /** The voucher type the liquidation posts, numbered as the liquidation. */
    public function voucherType(): int
    {
        return match ($this) {
            self::IngresosInternos => 26,
            self::OtrosTributos => 2,
            self::RecaudoTransferencia => 28,
        };
    }

    /** The reversal voucher's type, numbered as the liquidation too. */
    public function reversalVoucherType(): int
    {
        return 2000 + $this->voucherType();
    }

    /** Whether the table has `tipo_mov` (101 the liquidation, 301 a legacy reversal). */
    public function hasMovementType(): bool
    {
        return $this !== self::OtrosTributos;
    }

    /**
     * Whether a liquidation with a collection (`tesorecaudotransferencia.idcomp`)
     * is no longer pending: the legacy list left those out for transfers only.
     */
    public function excludesCollected(): bool
    {
        return $this === self::RecaudoTransferencia;
    }

    /** What the screen calls the liquidation, after "liquidación". */
    public function label(): string
    {
        return match ($this) {
            self::IngresosInternos => 'ingresos internos',
            self::OtrosTributos => 'otros tributos',
            self::RecaudoTransferencia => 'recaudo transferencia',
        };
    }

    /** The screen's title. */
    public function title(): string
    {
        return 'Reversión liquidación '.$this->label();
    }

    /** The menu option the screen hangs from, which carries its permissions. */
    public function menuOption(): string
    {
        return $this->baseUrl().'/crear';
    }

    /** The screen's path, without crear, buscar or ver. */
    public function baseUrl(): string
    {
        return match ($this) {
            self::IngresosInternos => 'tesoreria/liquidaciones/reversion-liquidacion-ingresos-internos',
            self::OtrosTributos => 'tesoreria/recaudos/reversion-otros-tributos',
            self::RecaudoTransferencia => 'tesoreria/liquidaciones/reversion-liquidacion-recaudo-transferencia',
        };
    }
}
