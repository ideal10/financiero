<?php

namespace App\Http\Controllers\Informes\Contabilidad;

use App\Http\Controllers\Controller;

/**
 * Informes > Contabilidad > Formatos Exógena Tesorería: the indexes of its
 * screens. Replaces teso-gestionexogena.php and teso-formatoexogena.php.
 */
class ExogenaTesoreriaController extends Controller
{
    use PantallaExogenaTesoreria;

    private const string TITLE = 'Formatos exógena Tesorería';

    public function menu(): void
    {
        $this->index(self::TITLE, '', ['documento-origen' => 'Documento origen']);
    }

    public function documentoOrigen(): void
    {
        $this->index('Documento origen', '/documento-origen', [
            'columnas-2276/buscar' => 'Columnas 2276',
            'formato-1001-2276/crear' => 'Formato Exógena 1001 - Parafiscales',
            'formato-1001/crear' => 'Formato Exógena 1001',
            'formato-1009/crear' => 'Formato Exógena 1009',
            'formato-2276/crear' => 'Formato Exógena 2276',
            'formato-1476' => 'Formato Exógena Predial 1476',
            'formato-1481' => 'Formato Exógena Industria y Comercio 1481',
            'certificado-220' => 'Certificado de ingresos y retenciones por rentas de trabajo y pensiones exógena 2276',
            'certificado-220-1001' => 'Certificado de ingresos y retenciones por rentas de trabajo y pensiones exógena 1001',
        ]);
    }

    /**
     * @param  array<string, string>  $options  path under BASE_URL => label
     */
    private function index(string $title, string $path, array $options): void
    {
        $this->requirePermission('r');

        $buttons = ['duplicar_ventana' => ['mostrar' => true, 'url' => URL.self::BASE_URL.$path]];
        if ($path !== '') {
            $buttons['atras'] = ['mostrar' => true, 'url' => URL.self::BASE_URL];
        }
        $this->render('menu', $title, 'Menú', 1, ['js' => 'menu.js', 'vue' => false, 'cargando' => false, 'opciones' => $options, 'botones' => $buttons]);
    }
}
