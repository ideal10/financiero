<?php

declare(strict_types=1);

namespace Modules\Mipg\AtencionCiudadano;

/**
 * What the user typed to file a document or to edit a filing. The number,
 * the date, the deadline and the names the server works out.
 *
 * As the legacy screen: when an answer is asked for (written, by phone or
 * by email) one responsible, and only one, answers; when it is not, every
 * responsible only reads.
 */
final readonly class NuevaRadicacion
{
    public const string ANSWERS = 'E';

    public const string READS = 'LN';

    /** Field => [label, longest value its columns take]. */
    private const array LENGTHS = [
        'descripcion' => ['La descripción', 200],
        'nombre' => ['El nombre del tercero', 300],
        'direccion' => ['La dirección', 100],
        'email' => ['El correo electrónico', 100],
        'telefono' => ['El teléfono', 30],
        'celular' => ['El celular', 20],
        'folios' => ['El número de folios', 100],
    ];

    /**
     * @param  list<array{document: string, position: int, kind: string}>  $responsibles  kind: ANSWERS or READS
     * @param  string  $original  the document of the responsible who keeps the original, or ''
     * @param  list<int>  $removedFiles  ids of the attachments an edit takes away
     */
    public function __construct(
        public int $type,
        public string $description,
        public bool $answerWritten,
        public bool $answerPhone,
        public bool $answerEmail,
        public string $folios,
        public string $reception,
        public string $document,
        public string $name,
        public string $address,
        public string $email,
        public string $phone,
        public string $mobile,
        public array $responsibles,
        public string $original = '',
        public array $removedFiles = [],
    ) {
    }

    /**
     * Reads tipo, descripcion, escrita, telefonica, correo (1 or 0), folios,
     * recepcion, documento, nombre, direccion, email, telefono, celular,
     * responsables (JSON list of {documento, cargo, tipo}), original and
     * archivos_quitados (JSON list of ids).
     *
     * @param  array<array-key, mixed>  $input
     *
     * @throws InvalidRadicacion
     */
    public static function fromInput(array $input): self
    {
        $text = fn (mixed $value): string => is_scalar($value) ? trim((string) $value) : '';
        $field = fn (string $key): string => $text($input[$key] ?? null);

        if (! ctype_digit($field('tipo'))) {
            throw new InvalidRadicacion('Falta seleccionar el tipo de radicación.');
        }
        if ($field('nombre') === '' && $field('documento') === '') {
            throw new InvalidRadicacion('Falta agregar el tercero.');
        }
        if ($field('descripcion') === '') {
            throw new InvalidRadicacion('Falta agregar la descripción.');
        }
        if ($field('folios') === '') {
            throw new InvalidRadicacion('Falta agregar el número de folios.');
        }
        foreach (self::LENGTHS as $key => [$label, $longest]) {
            if (mb_strlen($field($key)) > $longest) {
                throw new InvalidRadicacion("{$label} no puede tener más de {$longest} caracteres.");
            }
        }

        $responsibles = [];
        foreach ((array) json_decode($field('responsables'), true) as $row) {
            $row = is_array($row) ? $row : [];
            $document = $text($row['documento'] ?? null);
            if ($document === '' || isset($responsibles[$document])) {
                throw new InvalidRadicacion($document === '' ? 'Falta información de un responsable.' : "El responsable {$document} está repetido.");
            }
            $responsibles[$document] = [
                'document' => $document,
                'position' => (int) $text($row['cargo'] ?? null),
                'kind' => $text($row['tipo'] ?? null) === self::ANSWERS ? self::ANSWERS : self::READS,
            ];
        }
        $removed = json_decode($field('archivos_quitados'), true);

        $new = new self(
            (int) $field('tipo'),
            $field('descripcion'),
            $field('escrita') === '1',
            $field('telefonica') === '1',
            $field('correo') === '1',
            $field('folios'),
            $field('recepcion'),
            $field('documento'),
            $field('nombre'),
            $field('direccion'),
            $field('email'),
            $field('telefono'),
            $field('celular'),
            array_values($responsibles),
            isset($responsibles[$field('original')]) ? $field('original') : '',
            array_values(array_map(intval(...), is_array($removed) ? array_filter($removed, is_numeric(...)) : [])),
        );
        $new->assertResponsibles();

        return $new;
    }

    public function needsAnswer(): bool
    {
        return $this->answerWritten || $this->answerPhone || $this->answerEmail;
    }

    /** `planacradicacion.estado` of a filing nobody has answered or read yet. */
    public function initialStatus(): string
    {
        return $this->needsAnswer() ? 'AN' : 'LN';
    }

    private function assertResponsibles(): void
    {
        if ($this->responsibles === []) {
            throw new InvalidRadicacion('Falta agregar un responsable.');
        }
        $answering = count(array_filter($this->responsibles, fn (array $responsible): bool => $responsible['kind'] === self::ANSWERS));
        if ($this->needsAnswer() && $answering !== 1) {
            throw new InvalidRadicacion($answering === 0 ? 'Debe asignar un responsable para dar respuesta a la solicitud.' : 'Solo un responsable puede dar respuesta a la solicitud.');
        }
        if (! $this->needsAnswer() && $answering > 0) {
            throw new InvalidRadicacion('Todos los responsables deben ser del tipo "Solo lectura" cuando no se pide respuesta.');
        }
    }
}
