<?php
require_once __DIR__.'/vendor/autoload.php';
App\Http\LoginRequired::check();

use App\Database;
use App\Pdf\Issuer;
use App\Storage\Branding;
use Modules\Tesoreria\OrdenPago\OrdenPago;
use Modules\Tesoreria\OrdenPago\OrdenPagoPdf;
use Modules\Tesoreria\OrdenPago\OrdenPagoRepository;

require_once 'comun.inc';
date_default_timezone_set('America/Bogota');
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$linkbd = conectar_v7();
$linkbd->set_charset('utf8');

$number = (string) ($_POST['idcomp'] ?? '');
$fiscalYear = (string) ($_POST['vigencia'] ?? '');
$budgetRegistration = (string) ($_POST['rp'] ?? '');
$beneficiaryDocument = (string) ($_POST['tercero'] ?? '');

$withholdings = [];
foreach ((array) ($_POST['dndescuentos'] ?? []) as $index => $withholdingName) {
    $withholdings[] = [
        'name' => ($_POST['ddescuentos'][$index] ?? '').' - '.$withholdingName,
        'base' => (float) ($_POST['dbase'][$index] ?? 0),
        'percentage' => (string) ($_POST['dporcentajes'][$index] ?? ''),
        'value' => (float) ($_POST['ddesvalores'][$index] ?? 0),
    ];
}

$lineSegments = [];
foreach ((array) ($_POST['dseccion'] ?? []) as $index => $section) {
    $lineSegments[$index] = [
        'section' => (string) $section,
        'validity' => (string) ($_POST['dvigasto'][$index] ?? ''),
        'paymentMethod' => (string) ($_POST['dmediopago'][$index] ?? ''),
    ];
}

$repository = new OrdenPagoRepository(Database::connection());
$procurement = $repository->procurement($budgetRegistration, $fiscalYear);
$budget = $repository->budget($number, $fiscalYear, $lineSegments);

$order = new OrdenPago(
    number: $number,
    date: (string) ($_POST['fecha'] ?? ''),
    fiscalYear: $fiscalYear,
    budgetRegistration: $budgetRegistration,
    amount: (float) ($_POST['valor'] ?? 0),
    amountToPay: (float) ($_POST['valorcheque'] ?? 0),
    withholdingsAmount: (float) ($_POST['valorretencion'] ?? 0),
    withholdingBase: (float) ($_POST['base'] ?? 0),
    vat: (float) ($_POST['iva'] ?? 0),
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
    beneficiaryName: (string) ($_POST['ntercero'] ?? ''),
    beneficiaryDocument: $beneficiaryDocument,
    detail: (string) ($_POST['detallegreso'] ?? ''),
    withholdings: $withholdings,
    operatingLines: $budget['operatingLines'],
    investmentLines: $budget['investmentLines'],
    items: $budget['items'],
    accountingEntries: $repository->accountingEntries($number),
    signatories: $repository->signatories($fiscalYear, $beneficiaryDocument, Branding::signaturePath('firma_alcalde.png')),
    madeBy: $repository->userName((string) ($_POST['user'] ?? '')),
    status: (string) ($_POST['estado'] ?? ''),
);

$pdf = new OrdenPagoPdf(
    Issuer::current($linkbd),
    $order,
    Branding::logoPath(),
    (string) ($_SESSION['nickusu'] ?? ''),
    (string) ($_SERVER['REMOTE_ADDR'] ?? ''),
    ['N' => 'assets/img/anulado.png', 'R' => 'assets/img/reversado.png'],
);
$pdf->render()->Output('obligacion.pdf', 'I');
