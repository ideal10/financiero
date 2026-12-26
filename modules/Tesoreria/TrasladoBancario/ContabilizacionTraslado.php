<?php

declare(strict_types=1);

namespace Modules\Tesoreria\TrasladoBancario;

use Modules\Contabilidad\Comprobante\ComprobanteLine;
use Modules\Contabilidad\Reflejo\TrasladoBancario\ContabilizacionTrasladoBancario;
use Modules\Contabilidad\Reflejo\TrasladoBancario\TrasladoBancario;
use Modules\Contabilidad\Reflejo\TrasladoBancario\TrasladoBancarioLine;

/**
 * Las líneas del comprobante de un traslado por guardar, con la misma clase que
 * usa Contabilidad para reflejarlo: los dos dan el mismo comprobante.
 *
 * Se conserva de la pantalla anterior: en el comprobante de la entidad de
 * destino, el tercero, el centro de costo y el detalle son los del origen.
 */
final class ContabilizacionTraslado
{
    public const string NO_TRANSFER_ACCOUNT = 'Falta la cuenta de traslados en los parámetros de Tesorería: sin ella no se puede armar el comprobante.';

    public const string NO_DESTINATION_TRANSFER_ACCOUNT = 'La entidad de destino no tiene cuenta de traslados en sus parámetros de Tesorería: sin ella no se puede armar su comprobante.';

    public function __construct(private readonly TrasladoCatalog $catalog)
    {
    }

    /**
     * El comprobante de la entidad propia.
     *
     * @return list<ComprobanteLine>
     *
     * @throws InvalidTraslado si falta una cuenta de patrimonio o la de traslados
     */
    public function lines(Traslado $transfer): array
    {
        if ($transfer->isInternal()) {
            $this->assertEquityAccounts($transfer);

            return self::book($transfer, 'INT', 'local', 'local', '', $this->catalog);
        }
        $account = $this->catalog->transferAccount();
        if ($account === '') {
            throw new InvalidTraslado(self::NO_TRANSFER_ACCOUNT);
        }

        return self::book($transfer, 'EXT', 'local', 'local', $account, null);
    }

    /**
     * El comprobante de la entidad de destino.
     *
     * @return list<ComprobanteLine>
     *
     * @throws InvalidTraslado si esa entidad no tiene cuenta de traslados
     */
    public static function destinationLines(Traslado $transfer, TrasladoCatalog $destination): array
    {
        $account = $destination->transferAccount();
        if ($account === '') {
            throw new InvalidTraslado(self::NO_DESTINATION_TRANSFER_ACCOUNT);
        }

        return self::book($transfer, 'EXT', 'origen', 'local', $account, null);
    }

    /**
     * @param  TrasladoCatalog|null  $equity  de dónde salen las cuentas de patrimonio, si hacen falta
     * @return list<ComprobanteLine>
     */
    private static function book(Traslado $transfer, string $type, string $originCode, string $localCode, string $transferAccount, ?TrasladoCatalog $equity): array
    {
        $lines = array_map(static fn (TrasladoLine $line): TrasladoBancarioLine => new TrasladoBancarioLine(
            type: $type,
            destinationCode: $transfer->destinationCode,
            destinationName: '',
            transaction: $line->transaction,
            originCostCenter: $line->originCostCenter,
            originCostCenterName: '',
            originBankNumber: $line->origin['number'],
            originAccount: $line->origin['account'],
            originThirdParty: $line->origin['holder'],
            originThirdPartyName: $line->origin['holder_name'],
            destinationCostCenter: $line->destinationCostCenter,
            destinationCostCenterName: '',
            destinationBankNumber: $line->destination['number'],
            destinationAccount: $line->destination['account'],
            destinationThirdParty: $line->destination['holder'],
            destinationThirdPartyName: $line->destination['holder_name'],
            value: $line->value,
            localDestinationAccount: $line->destination['account'],
            originEquityAccount: $equity?->equityAccount($line->originCostCenter) ?? '',
            destinationEquityAccount: $equity?->equityAccount($line->destinationCostCenter) ?? '',
        ), $transfer->lines);

        return ContabilizacionTrasladoBancario::lines(new TrasladoBancario(0, $transfer->date, $transfer->concept, 'S', $originCode, '', $localCode, $transferAccount, $lines));
    }

    /**
     * @throws InvalidTraslado
     */
    private function assertEquityAccounts(Traslado $transfer): void
    {
        foreach ($transfer->lines as $line) {
            if ($line->originCostCenter === $line->destinationCostCenter) {
                continue;
            }
            foreach ([$line->originCostCenter, $line->destinationCostCenter] as $costCenter) {
                if ($this->catalog->equityAccount($costCenter) === '') {
                    throw new InvalidTraslado("Falta la cuenta de patrimonio del centro de costo {$costCenter}: hace falta para trasladar entre centros de costo distintos.");
                }
            }
        }
    }
}
