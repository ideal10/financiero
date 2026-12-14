<?php

declare(strict_types=1);

namespace Tests\Unit\Home\Publications;

use App\Home\Publications\EntityPublication;
use App\Home\Publications\Importance;
use App\Home\Publications\Publication;
use App\Home\Publications\PublicationSource;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;
use PHPUnit\Framework\TestCase;

/**
 * Renders the publications' views with stand-ins for the layout helpers, in
 * a process of their own since those are global functions.
 */
#[RunTestsInSeparateProcesses]
final class PublicationViewsTest extends TestCase
{
    public function test_the_list_shows_every_active_publication_with_its_marks(): void
    {
        $html = $this->render('Vistas/General/publicaciones.php', ['publication' => null, 'notice' => null, 'publications' => [
            new Publication(PublicationSource::General, 4, 'Cierre <vigencia>', '2026-12-15', null, Importance::Urgent, 'https://ideal-10.com/c.jpg', '', null),
            new Publication(PublicationSource::Entity, 7, 'Vacunación', '2026-12-10', null, Importance::Normal, null, '', null),
        ]]);

        $this->assertStringContainsString('<li class="publication-card is-urgent">', $html);
        $this->assertStringContainsString('href="http://app/principal/publicaciones/general/4"', $html);
        $this->assertStringContainsString('Cierre &lt;vigencia&gt;', $html);
        $this->assertStringContainsString('<span class="publication-importance is-urgent">Urgente</span>', $html);
        $this->assertSame(1, substr_count($html, '<span class="publication-source">General</span>'));
        $this->assertStringContainsString('href="http://app/principal/publicaciones/entidad/7" data-publication-dialog="publication-entidad-7"', $html);
        $this->assertStringContainsString('<dialog class="publication-dialog is-urgent" id="publication-general-4"', $html);
        $this->assertStringContainsString('<dialog class="publication-dialog is-normal" id="publication-entidad-7"', $html);
    }

    public function test_the_reader_page_shows_the_content_and_the_link(): void
    {
        $html = $this->render('Vistas/General/publicaciones.php', ['notice' => null, 'publications' => [],
            'publication' => new Publication(PublicationSource::Entity, 7, 'Vacunación', '2026-12-10', null, Importance::Important, '/file.php?z=uploads&p=x.png', '<p>Asista el <strong>lunes</strong></p>', 'https://cubarral.gov.co/"x'),
        ]);

        $this->assertStringContainsString('<p>Asista el <strong>lunes</strong></p>', $html);
        $this->assertStringContainsString('› De la entidad', $html);
        $this->assertStringContainsString('<img class="publication-cover-image" src="/file.php?z=uploads&amp;p=x.png" alt="">', $html);
        $this->assertStringContainsString('href="https://cubarral.gov.co/&quot;x"', $html);
    }

    public function test_a_missing_publication_shows_the_notice(): void
    {
        $html = $this->render('Vistas/General/publicaciones.php', ['publication' => null, 'publications' => [], 'notice' => 'La publicación no existe o ya no está vigente.']);

        $this->assertStringContainsString('<p class="help-alert" role="alert">La publicación no existe o ya no está vigente.</p>', $html);
    }

    public function test_the_management_list_shows_where_each_publication_stands(): void
    {
        $row = static fn (int $id, string $title, string $status): array => [
            'publication' => new EntityPublication($id, $title, '', null, null, '2026-12-10', null, Importance::Urgent, true, '1'),
            'status' => $status,
        ];

        $html = $this->render('Vistas/Mipg/Procesos/publicaciones-buscar.php', [
            'viewUrl' => 'http://app/mipg/procesos/publicaciones/ver/',
            'publications' => [$row(3, 'Aviso <a>', 'scheduled'), $row(2, 'Viejo', 'expired')],
        ]);

        $this->assertStringContainsString('Aviso &lt;a&gt;', $html);
        $this->assertStringContainsString('<span class="badge badge-primary">Programada</span>', $html);
        $this->assertStringContainsString('<span class="badge badge-danger">Vencida</span>', $html);
        $this->assertStringContainsString('href="http://app/mipg/procesos/publicaciones/ver/3"', $html);
        $this->assertStringContainsString('Sin fin', $html);
    }

    public function test_the_form_passes_its_values_as_json_not_as_template(): void
    {
        $html = $this->render('Vistas/Mipg/Procesos/publicaciones-formulario.php', ['form' => [
            'publication' => ['id' => 3, 'title' => '{{ alert(1) }} </script><b>'],
        ]]);

        // Vue drops <script> tags from the template it compiles, so the values only live in the JSON.
        $this->assertStringNotContainsString('alert(1)', substr($html, (int) strpos($html, '<div class="publication-form">')));
        $this->assertStringNotContainsString('</script><b>', $html);
        $json = json_decode((string) preg_replace('#^.*?<script type="application/json" id="publication-form-data">(.*?)</script>.*$#s', '$1', $html), true);
        $this->assertSame('{{ alert(1) }} </script><b>', $json['publication']['title']);
    }

    private function render(string $view, array $data): string
    {
        if (! defined('URL')) {
            define('URL', 'http://app');
        }
        if (! function_exists('headerAdmin')) {
            eval('function headerAdmin($data) {} function footerAdmin($data) {}');
        }
        $data += ['listUrl' => 'http://app/principal/publicaciones', 'appUrl' => 'http://app'];

        ob_start();
        require dirname(__DIR__, 4).'/'.$view;

        return (string) ob_get_clean();
    }
}
