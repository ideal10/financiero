<?php
/**
 * RETIRED: Tesorería > Cambio de banco > Modificar banco egreso nómina
 * (buscar) now lives at tesoreria/cambio-banco/egresos-nomina/buscar
 * (app/Http/Controllers/Tesoreria/Pagos/CambioBancoEgresoNominaController.php,
 * Modules\Tesoreria\CambioBanco). This page only forwards old links and bookmarks
 * there; ?idcta= (the payroll disbursement to mark) becomes ?egreso=. Its
 * "Anular" was not carried over: it also annulled the regular disbursement
 * with the same number; payroll disbursements are annulled in Pagos > Nómina.
 * See docs/es/cambio-banco-egresos.md.
 */
$disbursement = (int) ($_GET['idcta'] ?? 0);
header('Location: tesoreria/cambio-banco/egresos-nomina/buscar'.($disbursement > 0 ? '?egreso='.$disbursement : ''));
exit;
