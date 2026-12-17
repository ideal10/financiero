<?php

use App\Pdf\Signatory;
use App\Database;
use App\Pdf\Issuer;
use App\Storage\Branding;
use Modules\Tesoreria\Nomina\PayrollDisbursement;
use Modules\Tesoreria\Nomina\PayrollDisbursementPdf;
use App\Users\UserRepository;

$arrData = $data['data'];
$intTipoEgreso = (int) $data['tipo_egreso'];

if (! empty($arrData)) {
    $linkbd = Database::mysqli();
    $amount = (float) ($intTipoEgreso != 1 ? $arrData['valortotal'] : $arrData['valorpago']);

    $lines = [];
    foreach ($arrData['detalle'] ?? [] as $line) {
        $lines[] = [
            'type' => (string) ($line['nombre_tipo'] ?? ''),
            'document' => (string) $line['tercero'],
            'name' => (string) $line['nombre_tercero'],
            'costCenter' => (string) $line['cc'],
            'budgetAccount' => (string) $line['cuentap'],
            'source' => (string) $line['fuente'],
            'value' => (float) $line['valor'],
        ];
    }

    /* Signers of payroll vouchers (firmaspdf 2), one per position. The
       employee voucher adds the beneficiary's card unless the mayor of
       Cubarral (1124191526) is among the signers, as the legacy voucher did. */
    $signers = firmasPdf('2', '');
    $signatories = [];
    foreach ($signers as $signer) {
        if ($signer['nombre'] != 'BENEFICIARIO' && ! isset($signatories[$signer['cargo']])) {
            $signatories[$signer['cargo']] = new Signatory(
                (string) $signer['nombre'],
                (string) $signer['cargo'],
                str_contains(strtolower((string) $signer['cargo']), 'alcalde') ? Branding::signaturePath('firma_alcalde.png') : null,
            );
        }
    }
    $mayorSigns = array_filter($signers, fn (array $signer): bool => str_contains((string) $signer['documento'], '1124191526'));
    if ($intTipoEgreso == PayrollDisbursement::EMPLOYEES && $mayorSigns === []) {
        $signatories[] = new Signatory((string) $arrData['nombre_tercero'], 'CC/NIT: '.$arrData['tercero']);
    }

    $disbursement = new PayrollDisbursement(
        kind: $intTipoEgreso,
        number: (string) $arrData['id_egreso'],
        date: implode('/', array_reverse(explode('-', (string) $arrData['fecha']))),
        fiscalYear: (string) $arrData['vigencia'],
        amount: $amount,
        amountInWords: getValorLetras($amount),
        paymentOrder: (string) $arrData['id_orden'],
        beneficiaryName: (string) $arrData['nombre_tercero'],
        beneficiaryDocument: (string) $arrData['tercero'],
        detail: (string) $arrData['concepto'],
        paymentMethod: (string) $arrData['medio_pago'],
        paymentForm: (string) $arrData['pago'],
        bankName: (string) $arrData['nombre_banco'],
        bankAccount: (string) $arrData['cuentabanco'],
        checkNumber: (string) $arrData['cheque'],
        lines: $lines,
        signatories: array_values($signatories),
        madeBy: (new UserRepository($linkbd))->nameByDocument((string) ($_SESSION['cedulausu'] ?? '')),
        status: (string) $arrData['estado'],
    );

    $pdf = new PayrollDisbursementPdf(
        Issuer::current($linkbd),
        $disbursement,
        Branding::logoPath(),
        (string) ($_SESSION['nickusu'] ?? ''),
        (string) ($_SERVER['REMOTE_ADDR'] ?? ''),
        ['N' => 'assets/img/anulado.png', 'R' => 'assets/img/reversado.png'],
    );
    $pdf->render()->Output($data['nombre_archivo'].'.pdf', 'I');
}
