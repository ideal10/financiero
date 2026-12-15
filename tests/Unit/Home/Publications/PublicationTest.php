<?php

declare(strict_types=1);

namespace Tests\Unit\Home\Publications;

use App\Home\Publications\Importance;
use App\Home\Publications\Publication;
use App\Home\Publications\PublicationSource;
use PHPUnit\Framework\TestCase;

final class PublicationTest extends TestCase
{
    public function test_the_excerpt_is_the_content_as_plain_text(): void
    {
        $publication = $this->publication("<h2>Cierre</h2>\n<p>Traiga <strong>los</strong> soportes &amp; actas.</p><ul><li>Uno</li><li>Dos</li></ul>");

        $this->assertSame('Cierre Traiga los soportes & actas. Uno Dos', $publication->excerpt());
    }

    public function test_a_long_excerpt_is_cut_on_a_word_with_an_ellipsis(): void
    {
        $publication = $this->publication('<p>El cierre de la vigencia fiscal será el lunes.</p>');

        $this->assertSame('El cierre de la…', $publication->excerpt(18));
    }

    public function test_an_empty_content_gives_an_empty_excerpt(): void
    {
        $this->assertSame('', $this->publication('')->excerpt());
    }

    private function publication(string $html): Publication
    {
        return new Publication(PublicationSource::Entity, 1, 'Aviso', '2026-12-14', null, Importance::Normal, null, $html, null);
    }
}
