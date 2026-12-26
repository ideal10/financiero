<?php

declare(strict_types=1);

namespace Modules\Tesoreria\IngresosInternos;

use Modules\Tesoreria\DocumentoFirmado;
use Modules\Tesoreria\OrdenCronologico;
use Modules\Tesoreria\RecaudoTransferencia\CuentaRecaudo;
use mysqli;

/**
 * De dónde viene lo que se liquida y se recauda: ingresos internos o
 * transferencias. Los dos procesos son iguales (se liquida, se causa, se
 * recauda y se afecta el presupuesto) y solo cambian las tablas, el tipo de
 * comprobante y los nombres, que están aquí.
 */
enum OrigenIngreso: string
{
    case Internos = 'ingresos-internos';
    case Transferencia = 'transferencia';

    // ---------- La liquidación ----------

    public function settlementTable(): string
    {
        return $this === self::Internos ? 'tesosinrecaudos' : 'tesorecaudotransferencialiquidar';
    }

    /** La columna con el id de la cabecera del comprobante. */
    public function settlementVoucherColumn(): string
    {
        return $this === self::Internos ? 'id_comp' : 'idcomp';
    }

    public function settlementVoucherType(): int
    {
        return $this === self::Internos ? 26 : 28;
    }

    /**
     * Las columnas que la tabla exige y la pantalla no usa.
     *
     * @return array<string, string>
     */
    public function settlementBlankColumns(): array
    {
        return $this === self::Internos ? ['cc' => ''] : ['cc' => '', 'banco' => '', 'ncuentaban' => ''];
    }

    /**
     * Lo mismo en cada ingreso de la liquidación.
     *
     * @return array<string, string>
     */
    public function settlementLineBlankColumns(): array
    {
        return $this === self::Internos ? ['seccion' => '', 'cuentapres' => '', 'cuenta_clasificadora' => ''] : [];
    }

    /**
     * Lo que cabe en el concepto, sin el aviso de "no requiere causación", que
     * se guarda en la misma columna.
     */
    public function settlementConceptLength(bool $accounted): int
    {
        return $this === self::Internos || $accounted ? 200 : 200 - strlen(Liquidacion::NO_ACCOUNTING_PREFIX);
    }

    public function settlementAudit(): string
    {
        return $this === self::Internos ? 'Liquidación ingresos internos' : 'Liquidación recaudo transferencia';
    }

    public function settlementReflectAudit(): string
    {
        return $this === self::Internos ? 'Liquidacion de ingresos' : 'Liquidacion transferencia';
    }

    /** Con qué documento de "Firmas pdf" se firma la liquidación. */
    public function settlementSigners(): DocumentoFirmado
    {
        return $this === self::Internos ? DocumentoFirmado::LiquidacionIngresosInternos : DocumentoFirmado::LiquidacionTransferencia;
    }

    public function settlementTitle(): string
    {
        return $this === self::Internos ? 'Liquidación de ingresos internos' : 'Liquidación recaudo transferencia';
    }

    public function settlementOrder(mysqli $connection): OrdenCronologico
    {
        return $this === self::Internos ? OrdenCronologico::liquidacionesIngresosInternos($connection) : OrdenCronologico::liquidacionesTransferencia($connection);
    }

    // ---------- El recaudo ----------

    public function collectionTable(): string
    {
        return $this === self::Internos ? 'tesosinreciboscaja' : 'tesorecaudotransferencia';
    }

    /** La columna con el número del recaudo, también en sus ingresos. */
    public function collectionKey(): string
    {
        return $this === self::Internos ? 'id_recibos' : 'id_recaudo';
    }

    /** La columna con el número de la liquidación que cobró. */
    public function collectedSettlementColumn(): string
    {
        return $this === self::Internos ? 'id_recaudo' : 'idcomp';
    }

    public function collectionValueColumn(): string
    {
        return $this === self::Internos ? 'valor' : 'valortotal';
    }

    /**
     * La cuenta del recaudo `r`: la contable en ingresos internos; el número
     * de la bancaria, o el tercero del medio de pago, en transferencias.
     */
    public function collectionAccount(): string
    {
        return $this === self::Internos ? "IF(r.recaudado = 'caja', r.cuentacaja, r.cuentabanco)" : 'r.ncuentaban';
    }

    /** El nombre de esa cuenta. */
    public function collectionAccountName(): string
    {
        return $this === self::Internos
            ? '(SELECT n.nombre FROM cuentasnicsp n WHERE n.cuenta = '.$this->collectionAccount().' LIMIT 1)'
            : "COALESCE((SELECT t.razonsocial FROM tesobancosctas b JOIN terceros t ON t.cedulanit = b.tercero WHERE b.ncuentaban = r.ncuentaban ORDER BY b.estado = 'S' DESC LIMIT 1), (SELECT m.nombre FROM tesomediodepago m WHERE m.tercero = r.ncuentaban ORDER BY m.estado = 'S' DESC LIMIT 1))";
    }

    /** `banco` o `caja` (CuentaRecaudoCatalog); las transferencias no entran por caja. */
    public function collectionForm(): string
    {
        return $this === self::Internos ? 'r.recaudado' : "'".CuentaRecaudoCatalog::BANK."'";
    }

    /**
     * Las columnas de la cuenta en que entró el dinero.
     *
     * @return array<string, string>
     */
    public function collectionAccountColumns(CuentaRecaudo $account): array
    {
        if ($this === self::Transferencia) {
            return ['banco' => $account->isBank() ? $account->holder : $account->number, 'ncuentaban' => $account->number];
        }

        return $account->kind === CuentaRecaudoCatalog::CASH
            ? ['recaudado' => CuentaRecaudoCatalog::CASH, 'cuentacaja' => $account->account, 'cuentabanco' => '']
            : ['recaudado' => CuentaRecaudoCatalog::BANK, 'cuentacaja' => '', 'cuentabanco' => $account->account];
    }

    /**
     * El concepto: ingresos internos solo guarda el que se le cambió al
     * recaudo; transferencias guarda siempre el que lleva.
     */
    public function collectionConcept(Liquidacion $settlement, string $ownConcept): string
    {
        return $this === self::Transferencia && $ownConcept === '' ? $settlement->concept : $ownConcept;
    }

    /**
     * Las demás columnas de un recaudo nuevo.
     *
     * @return array<string, string>
     */
    public function newCollectionColumns(Liquidacion $settlement): array
    {
        return $this === self::Internos ? ['id_comp' => '0', 'tipo' => '3'] : ['tercero' => $settlement->thirdParty, 'cc' => '', 'presupuesto' => '3'];
    }

    /** Lo que cabe en el concepto del recaudo. */
    public function collectionConceptLength(): int
    {
        return $this === self::Internos ? 250 : 200;
    }

    public function collectionVoucherType(): int
    {
        return $this === self::Internos ? 25 : 14;
    }

    /** Las filas que ponen el recaudo en la ejecución de ingresos. */
    public function budgetTable(): string
    {
        return $this === self::Internos ? 'pptosinrecibocajappto' : 'pptoingtranppto';
    }

    public function collectionAudit(): string
    {
        return $this === self::Internos ? 'Recaudo ingresos internos' : 'Recaudo transferencia';
    }

    public function collectionReflectAudit(): string
    {
        return $this === self::Internos ? 'Comprobante de ingresos' : 'Comprobante de transferencia';
    }

    public function collectionTitle(): string
    {
        return $this === self::Internos ? 'Recaudo de ingresos internos' : 'Recaudo de transferencia';
    }

    /** El título del PDF, como el de la página vieja. */
    /** Con qué documento de "Firmas pdf" se firma el recaudo. */
    public function collectionSigners(): DocumentoFirmado
    {
        return $this === self::Internos ? DocumentoFirmado::RecaudoIngresosInternos : DocumentoFirmado::RecaudoTransferencia;
    }

    public function collectionPdfTitle(): string
    {
        return $this === self::Internos ? 'Comprobante de ingresos internos' : 'Comprobante de transferencia';
    }

    public function collectionOrder(mysqli $connection): OrdenCronologico
    {
        return $this === self::Internos ? OrdenCronologico::recaudosIngresosInternos($connection) : OrdenCronologico::recaudosTransferencia($connection);
    }

    /** El nombre de los archivos (PDF y Excel) de cada proceso. */
    public function fileSuffix(): string
    {
        return $this === self::Internos ? 'ingresos_internos' : 'transferencia';
    }
}
