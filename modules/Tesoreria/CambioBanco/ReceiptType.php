<?php

declare(strict_types=1);

namespace Modules\Tesoreria\CambioBanco;

/**
 * What a cash receipt (`tesoreciboscaja.tipo`) collects, which says where
 * its settlement, third party and income lines are kept.
 */
enum ReceiptType: string
{
    /** Property tax: the settlement is a `tesoliquidapredial`. */
    case PropertyTax = '1';

    /** Industry and commerce tax: the settlement is a `tesoindustria`. */
    case IndustryAndCommerce = '2';

    /** Other collections: the settlement is a `tesorecaudos`. */
    case Other = '3';

    public function label(): string
    {
        return match ($this) {
            self::PropertyTax => 'Predial',
            self::IndustryAndCommerce => 'Industria y Comercio',
            self::Other => 'Otros Recaudos',
        };
    }

    public static function labelOf(string $type): string
    {
        return self::tryFrom($type)?->label() ?? $type;
    }
}
