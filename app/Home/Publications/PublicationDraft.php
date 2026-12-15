<?php

declare(strict_types=1);

namespace App\Home\Publications;

/**
 * What the management screen sends to create or update an entity
 * publication, validated. The field names are the form's; the messages are
 * the ones financiero's staff read.
 */
final readonly class PublicationDraft
{
    public const int TITLE_MAX = 200;

    public const int LINK_MAX = 500;

    private function __construct(
        public string $title,
        public string $content,
        public ?string $link,
        public string $startsOn,
        public ?string $endsOn,
        public Importance $importance,
        public bool $published,
    ) {
    }

    /**
     * @param  array<string, mixed>  $fields  the form (`$_POST`): title, content, link, startsOn, endsOn, importance, published ('1'/'0')
     *
     * @throws InvalidPublication with a message per wrong field
     */
    public static function fromForm(array $fields): self
    {
        $text = static fn (string $name): string => trim(self::withoutAstralCharacters((string) ($fields[$name] ?? '')));
        $title = $text('title');
        $link = $text('link');
        $startsOn = $text('startsOn');
        $endsOn = $text('endsOn');
        $importance = Importance::tryFrom($text('importance'));
        $errors = [];

        if ($title === '') {
            $errors['title'] = 'Escriba el título.';
        } elseif (mb_strlen($title) > self::TITLE_MAX) {
            $errors['title'] = 'El título no puede tener más de '.self::TITLE_MAX.' caracteres.';
        }
        if (! self::isDate($startsOn)) {
            $errors['startsOn'] = 'Elija la fecha de publicación.';
        }
        if ($endsOn !== '' && ! self::isDate($endsOn)) {
            $errors['endsOn'] = 'La fecha de fin no es válida.';
        } elseif ($endsOn !== '' && self::isDate($startsOn) && $endsOn < $startsOn) {
            $errors['endsOn'] = 'La fecha de fin no puede ser anterior a la de publicación.';
        }
        if ($link !== '' && (mb_strlen($link) > self::LINK_MAX || ! self::isWebAddress($link))) {
            $errors['link'] = 'El enlace debe ser una dirección web completa (https://…).';
        }
        if ($importance === null) {
            $errors['importance'] = 'Elija la importancia.';
        }

        if ($errors !== []) {
            throw new InvalidPublication($errors);
        }

        return new self(
            $title,
            $text('content'),
            $link === '' ? null : $link,
            $startsOn,
            $endsOn === '' ? null : $endsOn,
            $importance,
            ($fields['published'] ?? '') === '1',
        );
    }

    private static function isDate(string $value): bool
    {
        $date = \DateTimeImmutable::createFromFormat('!Y-m-d', $value);

        return $date !== false && $date->format('Y-m-d') === $value;
    }

    private static function isWebAddress(string $value): bool
    {
        $scheme = strtolower((string) parse_url($value, PHP_URL_SCHEME));

        return in_array($scheme, ['http', 'https'], true) && filter_var($value, FILTER_VALIDATE_URL) !== false;
    }

    /**
     * Drops characters beyond the Basic Multilingual Plane (emoji): the
     * connection is utf8 (three bytes), which can't store them.
     */
    private static function withoutAstralCharacters(string $value): string
    {
        return (string) preg_replace('/[\x{10000}-\x{10FFFF}]/u', '', $value);
    }
}
