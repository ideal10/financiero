<?php

declare(strict_types=1);

namespace Tests\Home\Publications;

use App\Home\Publications\Importance;
use App\Home\Publications\Publication;
use App\Home\Publications\PublicationDialog;
use App\Home\Publications\PublicationSource;
use PHPUnit\Framework\TestCase;

final class PublicationDialogTest extends TestCase
{
    private function publication(int $id = 4, Importance $importance = Importance::Normal, ?string $link = null, ?string $image = null, PublicationSource $source = PublicationSource::General): Publication
    {
        return new Publication($source, $id, 'Cierre <hoy>', '2026-12-15', null, $importance, $image, '<p><strong>Atención</strong></p>', $link);
    }

    public function test_a_link_names_the_modal_of_its_publication(): void
    {
        $publication = $this->publication(source: PublicationSource::Entity, id: 9);

        $this->assertSame('publication-entidad-9', PublicationDialog::id($publication));
        $this->assertSame(' data-publication-dialog="publication-entidad-9"', PublicationDialog::linkAttributes($publication));
    }

    public function test_the_modal_shows_the_publication_escaped_with_its_importance(): void
    {
        $html = PublicationDialog::dialog($this->publication(importance: Importance::Important, link: 'https://ideal-10.com/c?a=1&b=2', image: 'https://ideal-10.com/p.jpg'));

        $this->assertStringStartsWith('<dialog class="publication-dialog is-important" id="publication-general-4" aria-labelledby="publication-general-4-title">', $html);
        $this->assertStringContainsString('<span>Publicación importante</span>', $html);
        $this->assertStringContainsString('<img class="publication-dialog-cover" src="https://ideal-10.com/p.jpg" alt="">', $html);
        $this->assertStringContainsString('<span>15/12/2026</span><span class="publication-source">General · Ideal 10</span><span class="publication-importance is-important">Importante</span>', $html);
        $this->assertStringContainsString('<h2 class="publication-dialog-title" id="publication-general-4-title">Cierre &lt;hoy&gt;</h2>', $html);
        $this->assertStringContainsString('<p><strong>Atención</strong></p>', $html);
        $this->assertStringContainsString('href="https://ideal-10.com/c?a=1&amp;b=2" target="_blank" rel="noopener noreferrer">Abrir enlace</a>', $html);
        $this->assertStringContainsString('<button type="submit" class="btn btn-primary" autofocus>Cerrar</button>', $html);
    }

    public function test_a_plain_entity_publication_has_no_cover_link_or_importance_mark(): void
    {
        $html = PublicationDialog::dialog($this->publication(source: PublicationSource::Entity));

        $this->assertStringContainsString('class="publication-dialog is-normal"', $html);
        $this->assertStringContainsString('<span class="publication-source">De la entidad</span>', $html);
        $this->assertStringNotContainsString('<img', $html);
        $this->assertStringNotContainsString('Abrir enlace', $html);
        $this->assertStringNotContainsString('publication-importance', $html);
    }

    public function test_nothing_is_announced_without_urgent_publications(): void
    {
        $this->assertSame('', PublicationDialog::announcement([]));
    }

    public function test_one_announcement_has_no_pager(): void
    {
        $html = PublicationDialog::announcement([$this->publication(importance: Importance::Urgent)]);

        $this->assertStringContainsString('<dialog class="publication-dialog is-urgent" id="publication-announcement" aria-labelledby="publication-announcement-title-0" data-announcement>', $html);
        $this->assertStringContainsString('<span>Anuncio importante</span>', $html);
        $this->assertSame(1, substr_count($html, 'data-slide data-publication-key='));
        $this->assertStringNotContainsString('data-slide-next', $html);
        $this->assertStringContainsString('<button type="submit" class="btn btn-primary" value="acknowledged" autofocus>Entendido</button>', $html);
        $this->assertStringNotContainsString('data-acknowledge-url', $html);
    }

    public function test_the_announcement_names_its_publications_and_where_to_acknowledge_them(): void
    {
        $html = PublicationDialog::announcement([
            $this->publication(1, Importance::Urgent),
            $this->publication(9, Importance::Urgent, source: PublicationSource::Entity),
        ], 'http://app/General/Inicio/entendido?a=1&b=2');

        $this->assertStringContainsString(' data-announcement data-acknowledge-url="http://app/General/Inicio/entendido?a=1&amp;b=2">', $html);
        $this->assertStringContainsString('data-slide data-publication-key="general:1">', $html);
        $this->assertStringContainsString('data-slide hidden data-publication-key="entidad:9">', $html);
    }

    public function test_several_announcements_show_one_at_a_time(): void
    {
        $html = PublicationDialog::announcement([
            $this->publication(1, Importance::Urgent),
            $this->publication(2, Importance::Urgent, 'https://ideal-10.com'),
            $this->publication(3, Importance::Urgent),
        ]);

        $this->assertStringContainsString('<span>3 anuncios importantes</span>', $html);
        $this->assertSame(1, substr_count($html, 'data-slide data-publication-key='));
        $this->assertSame(2, substr_count($html, 'data-slide hidden data-publication-key='));
        $this->assertStringContainsString('id="publication-announcement-title-2"', $html);
        $this->assertStringContainsString('<button type="button" class="btn btn-secondary" data-slide-previous disabled>Anterior</button>', $html);
        $this->assertStringContainsString('<span class="publication-dialog-pager" data-slide-position>1 de 3</span>', $html);
        $this->assertStringContainsString('<p class="publication-dialog-link"><a class="btn btn-secondary" href="https://ideal-10.com"', $html);
    }
}
