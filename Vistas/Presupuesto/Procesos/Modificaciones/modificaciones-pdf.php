<?php

use App\Budget\Modifications\BudgetModification;
use App\Budget\Modifications\BudgetModificationPdf;
use App\Budget\Signatory;
use App\Pdf\Issuer;
use App\Storage\Branding;

$arrData = $data['data'];

if (!empty($arrData)) {
    $signature = ['firma' => 4, 'consecutivo' => $arrData['id'], 'fecha' => $arrData['fecha']];
    setFirmaPdf($signature);
    $signatories = array_map(
        fn (array $signer): Signatory => new Signatory((string) $signer['nombre'], (string) $signer['cargo']),
        getFirmaPdf($signature),
    );

    $modification = BudgetModification::fromActDetail($arrData, (int) $data['modificacion'], $data['titulo_pagina'], $signatories);
    $issuer = Issuer::current(conectar_v7())->withEmail((string) (getEntidadModulo(9)['correo'] ?? ''));

    $pdf = new BudgetModificationPdf(
        $issuer,
        $modification,
        Branding::logoPath(),
        (string) ($_SESSION['nickusu'] ?? ''),
        (string) ($_SERVER['REMOTE_ADDR'] ?? ''),
    );
    $pdf->render()->Output($data['nombre_archivo'].'.pdf', 'I');
}
