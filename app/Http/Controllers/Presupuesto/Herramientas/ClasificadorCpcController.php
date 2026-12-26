<?php

declare(strict_types=1);

namespace App\Http\Controllers\Presupuesto\Herramientas;

use App\Database;
use App\Http\Controllers\Controller;
use App\Search\SearchInput;
use Modules\Presupuesto\ClasificadorCpc\CatalogoCpc;
use Modules\Presupuesto\ClasificadorCpc\ClasificadorCpcQuery;
use Modules\Presupuesto\ClasificadorCpc\RenglonCpc;

/**
 * Presupuesto > Herramientas > Clasificadores presupuestales > Bienes
 * transportables y Servicios: consulta de los catálogos del CPC; la dirección
 * dice cuál (CatalogoCpc). Reemplaza ccp-bienestransportables.php y
 * ccp-servicios.php (ver docs/es/presupuesto/clasificador-cpc.md).
 */
class ClasificadorCpcController extends Controller
{
    /** La opción del menú (Clasificadores presupuestales), que lleva los permisos. */
    private const string OPTION = 'presupuesto/herramientas/clasificadores/menu';

    public function __construct()
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        parent::__construct();
        $this->middleware('menu:'.self::OPTION);
        if (empty($_SESSION)) {
            header('location: '.URL);
            die();
        }
    }

    public function buscar(string $catalogo): void
    {
        $catalog = CatalogoCpc::from($catalogo);
        if (! checkPermiso('r', self::OPTION)) {
            header('location: '.URL);
            die();
        }

        $data['botones'] = [
            'ventana' => ['mostrar' => true, 'url' => URL.'/ccp-principal.php'],
            'duplicar_ventana' => ['mostrar' => true, 'url' => URL.'/presupuesto/herramientas/'.$catalog->value.'/buscar'],
            'atras' => ['mostrar' => true, 'url' => URL.'/'.self::OPTION],
        ];
        $data['titulo_pagina'] = $catalog->label();
        $data['nombre_tipo_pagina'] = 'Buscar';
        $data['tipo_pagina'] = 3;
        $data['modulo'] = 'presu';
        $data['vue'] = true;
        $data['catalogo'] = $catalog;
        $data['js'] = 'Presupuesto/Herramientas/clasificador_cpc.js';
        $this->view->getView($this, 'Presupuesto/Herramientas/ClasificadorCpc/buscar', $data, true);
    }

    /**
     * POST codigo (el nivel abierto; vacío, las secciones), texto, pagina, por_pagina.
     */
    public function getBusqueda(string $catalogo): void
    {
        if (! checkPermiso('r', self::OPTION)) {
            $this->respond(['status' => false, 'msg' => 'No tiene permiso para esta acción.']);
        }

        $input = new SearchInput($_POST);
        $code = ctype_digit($input->text('codigo')) ? $input->text('codigo') : '';
        $query = new ClasificadorCpcQuery(Database::connection(), CatalogoCpc::from($catalogo));
        $result = $query->search($code, $input->text('texto'), $input->page(), $input->perPage());

        $this->respond([
            'status' => true,
            'data' => $result['rows'],
            'total' => $result['total'],
            'paginas' => $result['pages'],
            'estados' => [],
            'ruta' => array_map(fn (RenglonCpc $item): array => $item->toArray(), $query->path($code)),
        ]);
    }

    /**
     * @param  array<string, mixed>  $response
     */
    private function respond(array $response): never
    {
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($response, JSON_UNESCAPED_UNICODE);
        die();
    }
}
