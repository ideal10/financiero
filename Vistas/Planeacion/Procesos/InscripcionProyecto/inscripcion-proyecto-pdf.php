<?php

use App\Pdf\Issuer;
use App\Storage\Branding;
use App\Users\UserRepository;
use Modules\Planeacion\InscripcionProyecto\InscripcionProyecto;
use Modules\Planeacion\InscripcionProyecto\InscripcionProyectoPdf;

$linkbd = App\Database::mysqli();

$pdf = new InscripcionProyectoPdf(
    Issuer::current($linkbd),
    InscripcionProyecto::fromRow($data['data']),
    new DateTimeImmutable('now', new DateTimeZone('America/Bogota')),
    Branding::logoPath(),
    (string) ($_SESSION['nickusu'] ?? ''),
    (string) ($_SERVER['REMOTE_ADDR'] ?? ''),
    (new UserRepository($linkbd))->nameByDocument((string) ($_SESSION['cedulausu'] ?? '')),
    'assets/img/anulado.png',
);
$pdf->render()->Output($data['nombre_archivo'].'.pdf', 'I');
