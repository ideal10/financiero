<?php

declare(strict_types=1);

namespace Tests\Unit\Home\Publications;

use App\Home\Publications\Importance;
use App\Home\Publications\InvalidPublication;
use App\Home\Publications\PublicationDraft;
use PHPUnit\Framework\TestCase;

final class PublicationDraftTest extends TestCase
{
    /** @return array<string, string> */
    private static function form(array $overrides = []): array
    {
        return [
            'title' => '  Jornada de vacunación  ',
            'content' => "Asista el **lunes**.",
            'link' => 'https://cubarral-meta.gov.co/vacunacion',
            'startsOn' => '2026-12-15',
            'endsOn' => '2026-12-31',
            'importance' => 'important',
            'published' => '1',
            ...$overrides,
        ];
    }

    /** @return array<string, string> */
    private static function errors(array $form): array
    {
        try {
            PublicationDraft::fromForm($form);
        } catch (InvalidPublication $e) {
            return $e->errors;
        }

        return [];
    }

    public function test_a_valid_form_becomes_a_draft(): void
    {
        $draft = PublicationDraft::fromForm(self::form());

        $this->assertSame('Jornada de vacunación', $draft->title);
        $this->assertSame('Asista el **lunes**.', $draft->content);
        $this->assertSame('https://cubarral-meta.gov.co/vacunacion', $draft->link);
        $this->assertSame('2026-12-31', $draft->endsOn);
        $this->assertSame(Importance::Important, $draft->importance);
        $this->assertTrue($draft->published);
    }

    public function test_optional_fields_can_be_left_empty(): void
    {
        $draft = PublicationDraft::fromForm(self::form(['link' => '', 'endsOn' => '', 'content' => '', 'published' => '0']));

        $this->assertNull($draft->link);
        $this->assertNull($draft->endsOn);
        $this->assertSame('', $draft->content);
        $this->assertFalse($draft->published);
    }

    public function test_each_wrong_field_gets_its_message(): void
    {
        $this->assertSame([
            'title' => 'Escriba el título.',
            'startsOn' => 'Elija la fecha de publicación.',
            'link' => 'El enlace debe ser una dirección web completa (https://…).',
            'importance' => 'Elija la importancia.',
        ], self::errors(self::form(['title' => ' ', 'startsOn' => '2026-02-30', 'link' => 'javascript:alert(1)', 'importance' => 'critica'])));

        $this->assertSame(['endsOn' => 'La fecha de fin no puede ser anterior a la de publicación.'], self::errors(self::form(['endsOn' => '2026-12-14'])));
        $this->assertSame(['title' => 'El título no puede tener más de 200 caracteres.'], self::errors(self::form(['title' => str_repeat('á', 201)])));
    }

    public function test_emoji_are_dropped_since_the_connection_cannot_store_them(): void
    {
        $draft = PublicationDraft::fromForm(self::form(['title' => 'Feliz navidad 🎄', 'content' => 'Saludos 🎉 → ✓']));

        $this->assertSame('Feliz navidad', $draft->title);
        $this->assertSame('Saludos  → ✓', $draft->content);
    }
}
