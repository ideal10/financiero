<?php

declare(strict_types=1);

namespace App\Http\Controllers\Planeacion\Reportes;

use App\Database;
use App\Http\Controllers\Controller;
use App\Pdf\Issuer;
use DateTimeImmutable;
use DateTimeZone;

/** Lo común de los reportes de Planeación: la sesión, el permiso, la entidad y las respuestas. */
abstract class ReporteController extends Controller
{
    /** La opción del menú del reporte, que da su permiso. */
    protected const string OPCION = '';

    public function __construct()
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        parent::__construct();
        $this->middleware('menu:'.static::OPCION);
        if (! isset($_SESSION['login'])) {
            header('location: '.URL);
            die();
        }
    }

    /** La entidad, con el correo del módulo de Planeación. */
    protected function entidad(): Issuer
    {
        return Issuer::current(Database::mysqli())->withEmail((string) (getEntidadModulo(9)['correo'] ?? ''));
    }

    protected function ahora(string $formato): string
    {
        return (new DateTimeImmutable('now', new DateTimeZone('America/Bogota')))->format($formato);
    }

    protected function exigir(bool $json = false): void
    {
        if (checkPermiso('r', static::OPCION)) {
            return;
        }
        if ($json) {
            $this->responder(['status' => false, 'msg' => 'No tiene permiso para esta acción.']);
        }
        header('location: '.URL);
        die();
    }

    /**
     * @param  array<string, mixed>  $respuesta
     */
    protected function responder(array $respuesta): never
    {
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($respuesta, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
        die();
    }
}
