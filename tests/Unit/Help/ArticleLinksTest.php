<?php

declare(strict_types=1);

namespace Tests\Unit\Help;

use App\Help\ArticleLinks;
use PHPUnit\Framework\TestCase;

require_once __DIR__ . '/../../../vendor/autoload.php';

final class ArticleLinksTest extends TestCase
{
    public function test_paths_point_at_the_clients_financiero(): void
    {
        $html = '<a href="/inve-buscabodegas">Bodegas</a> <a href="/parametrizacion/almacen/grupo-inventario/buscar?x=1">Grupos</a>';

        $this->assertSame(
            '<a href="https://castillo.ideal-10.com/financiero/inve-buscabodegas">Bodegas</a> '
            . '<a href="https://castillo.ideal-10.com/financiero/parametrizacion/almacen/grupo-inventario/buscar?x=1">Grupos</a>',
            ArticleLinks::absolute($html, 'https://castillo.ideal-10.com/financiero/')
        );
    }

    public function test_absolute_and_protocol_relative_links_and_images_are_kept(): void
    {
        $html = '<a href="https://www.dian.gov.co">DIAN</a> <a href="//cdn.test/x">CDN</a> <img src="https://ideal-10.com/storage/ayuda/x.jpg">';

        $this->assertSame($html, ArticleLinks::absolute($html, 'https://castillo.ideal-10.com'));
    }
}
