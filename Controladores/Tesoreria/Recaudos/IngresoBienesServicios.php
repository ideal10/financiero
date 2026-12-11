<?php

use App\Database;
use App\Treasury\GoodsAndServices\InvalidReceipt;
use App\Treasury\GoodsAndServices\Receipt;
use App\Treasury\GoodsAndServices\ReceiptCatalog;
use App\Treasury\GoodsAndServices\ReceiptLine;
use App\Treasury\GoodsAndServices\ReceiptRecorder;
use App\Treasury\GoodsAndServices\ReceiptWithholding;
use App\Treasury\GoodsAndServices\SettlementCatalog;

/**
 * Tesorería > Ingresos bienes y servicios: crear. Replaces
 * teso-ingresoBienesServicios.php; the logic lives in
 * App\Treasury\GoodsAndServices (Receipt*), which reproduces the legacy page.
 * This controller only reads the request and answers.
 */
class IngresoBienesServicios extends Controllers
{
    /** The menu option the screen hangs from, which carries its permissions. */
    private const string OPTION = 'teso-ingresoBienesServicios';

    private const string CREATE_URL = '/tesoreria/recaudos/bienes-servicios/crear';

    /** The search is still the legacy page. */
    private const string SEARCH_URL = '/teso-buscarIngresosBienesServicios.php';

    private const string TITLE = 'Ingresos bienes y servicios';

    private const string SCRIPT = 'Tesoreria/Recaudos/ingreso_bienes_servicios.js';

    public function __construct()
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        parent::__construct();
        if (empty($_SESSION)) {
            header('location: '.URL);
            die();
        }
    }

    public function crear(): void
    {
        $this->requirePermission('w');

        $data['botones'] = [
            'nuevo' => ['mostrar' => true, 'url' => URL.self::CREATE_URL],
            'guardar' => ['mostrar' => true, 'funcion' => 'save()'],
            'buscar' => ['mostrar' => checkPermiso('r', self::OPTION), 'url' => URL.self::SEARCH_URL],
            'duplicar_ventana' => ['mostrar' => true, 'url' => URL.self::CREATE_URL],
        ];
        $data['titulo_pagina'] = self::TITLE;
        $data['nombre_tipo_pagina'] = 'Crear';
        $data['tipo_pagina'] = 1;
        $data['vue'] = true;
        $data['js'] = self::SCRIPT;
        $this->view->getView($this, 'Tesoreria/Recaudos/IngresoBienesServicios/crear', $data, true);
    }

    /**
     * The new receipt's number and the options of its selects.
     */
    public function getDatosIniciales(): void
    {
        $this->requirePermission('w', json: true);

        $connection = Database::mysqli();
        $catalog = new ReceiptCatalog($connection);
        $this->respond([
            'status' => true,
            'consecutivo' => $catalog->nextNumber(),
            'liquidaciones' => $catalog->pendingSettlements(),
            'retenciones' => (new SettlementCatalog($connection))->withholdings(),
            'letras' => $this->inWords(0),
        ]);
    }

    /**
     * POST liquidacion and iva (JSON, the VAT of the lines on the screen):
     * what choosing the settlement in No Liquid fills.
     */
    public function getLiquidacion(): void
    {
        $this->requirePermission('w', json: true);

        $previousVat = json_decode($this->input('iva'), true);
        $previousVat = is_array($previousVat) ? array_map(fn (mixed $vat): float => is_numeric($vat) ? (float) $vat : 0.0, array_values($previousVat)) : [];
        $catalog = $this->catalog();
        $settlement = $catalog->settlement($this->input('liquidacion'), $previousVat);
        $vat = $catalog->vat($settlement['lines']);

        $this->respond([
            'status' => true,
            'data' => [
                ...$settlement,
                'lines' => array_map(fn (ReceiptLine $line): array => $line->toArray(), $settlement['lines']),
                'withholdings' => array_map(fn (ReceiptWithholding $withholding): array => $withholding->toArray(), $settlement['withholdings']),
                'vat' => $vat,
                'in_words' => $this->inWords(array_sum(array_map(fn (ReceiptLine $line): float => $line->total, $settlement['lines']))),
            ],
        ]);
    }

    /**
     * POST buscar: the bank accounts of the picker.
     */
    public function getCuentasBancarias(): void
    {
        $this->requirePermission('w', json: true);

        $this->respond(['status' => true, 'data' => $this->catalog()->bankAccounts($this->input('buscar'))]);
    }

    /**
     * POST the receipt (see App\Treasury\GoodsAndServices\Receipt).
     */
    public function guardar(): void
    {
        $this->requirePermission('w', json: true);

        $connection = Database::mysqli();
        try {
            $number = (new ReceiptRecorder($connection, new ReceiptCatalog($connection)))->record(Receipt::fromInput($_POST));
        } catch (InvalidReceipt $e) {
            $this->respond(['status' => false, 'msg' => $e->getMessage()]);
        }

        $this->respond(['status' => true, 'msg' => 'Se ha guardo con Exito', 'consecutivo' => $number]);
    }

    /**
     * The legacy convertir() (conversor.php) followed by "PESOS M/CTE".
     */
    private function inWords(float $amount): string
    {
        return convertir($amount).' PESOS M/CTE';
    }

    private function input(string $key): string
    {
        return is_scalar($_POST[$key] ?? null) ? trim((string) $_POST[$key]) : '';
    }

    private function catalog(): ReceiptCatalog
    {
        return new ReceiptCatalog(Database::mysqli());
    }

    private function requirePermission(string $permission, bool $json = false): void
    {
        if (checkPermiso($permission, self::OPTION)) {
            return;
        }

        if ($json) {
            $this->respond(['status' => false, 'msg' => 'No tiene permiso para esta acción.']);
        }

        header('location: '.URL);
        die();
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
