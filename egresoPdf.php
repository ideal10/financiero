<?php
require_once __DIR__.'/vendor/autoload.php';
App\Http\LoginRequired::check();

use App\Database;
use App\Pdf\Issuer;
use App\Storage\Branding;
use Modules\Tesoreria\Egreso\Egreso;
use Modules\Tesoreria\Egreso\EgresoPdf;
use Modules\Tesoreria\Egreso\EgresoRepository;

require_once 'comun.inc';
date_default_timezone_set('America/Bogota');
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$linkbd = conectar_v7();
$linkbd->set_charset('utf8');
$repository = new EgresoRepository(Database::connection());

$number = (string) ($_POST['egreso'] ?? '');
$fiscalYear = (string) ($_POST['vigencia'] ?? '');
$paymentOrder = (string) ($_POST['orden'] ?? '');
$beneficiaryDocument = (string) ($_POST['tercero'] ?? '');
$paymentType = strtoupper((string) ($_POST['tipop'] ?? ''));
$madeBy = $repository->userName((string) ($_POST['user'] ?? ''));
$procurement = $repository->procurement($paymentOrder, $fiscalYear);

$withholdings = [];
foreach ((array) ($_POST['dndescuentos'] ?? []) as $index => $name) {
    $withholdings[] = [
        'name' => (string) $name,
        'code' => (string) ($_POST['ddescuentos'][$index] ?? ''),
        'percentage' => (string) ($_POST['dporcentajes'][$index] ?? ''),
        'value' => (float) ($_POST['ddesvalores'][$index] ?? 0),
    ];
}

$disbursement = new Egreso(
    number: $number,
    date: (string) ($_POST['fecha'] ?? ''),
    fiscalYear: $fiscalYear,
    paymentOrder: $paymentOrder,
    orderAmount: (float) ($_POST['valororden'] ?? 0),
    withholdingsAmount: (float) ($_POST['retenciones'] ?? 0),
    amountToPay: (float) ($_POST['valorpagar'] ?? 0),
    procurementPlan: $procurement['procurementPlan'],
    procurementMethod: $procurement['procurementMethod'],
    budgetType: $procurement['budgetType'],
    expenseType: $procurement['expenseType'],
    sectorCode: $procurement['sectorCode'],
    sectorName: $procurement['sectorName'],
    isContract: $procurement['isContract'],
    contractNumber: (string) ($_POST['contrato'] ?? ''),
    contractType: $procurement['contractType'],
    actNumber: $procurement['actNumber'],
    actDate: $procurement['actDate'],
    entityBankAccount: ($_POST['nbanco'] ?? '').' - '.($_POST['tcta'] ?? '').' - '.($_POST['cb'] ?? ''),
    paymentMethod: $paymentType === 'CHEQUE' ? 'CHEQUE: '.($_POST['ncheque'] ?? '') : $paymentType,
    beneficiaryName: (string) ($_POST['ntercero'] ?? ''),
    beneficiaryDocument: $beneficiaryDocument,
    beneficiaryBankAccount: (string) ($_POST['tercerocta'] ?? ''),
    detail: (string) ($_POST['concepto'] ?? ''),
    withholdings: $withholdings,
    items: $repository->items($paymentOrder, $fiscalYear),
    accountingEntries: $repository->accountingEntries($number),
    thirdPartyAccounts: $repository->thirdPartyAccounts($number),
    signatories: $repository->signatories($fiscalYear, $beneficiaryDocument, $madeBy, Branding::signaturePath('firma_alcalde.png')),
    madeBy: $madeBy,
    isActive: ($_POST['estado'] ?? '') === 'ACTIVO',
);

$pdf = new EgresoPdf(
    Issuer::current($linkbd),
    $disbursement,
    Branding::logoPath(),
    (string) ($_SESSION['nickusu'] ?? ''),
    (string) ($_SERVER['REMOTE_ADDR'] ?? ''),
    'assets/img/reversado.png',
);
$pdf->render()->Output('egreso.pdf', 'I');
