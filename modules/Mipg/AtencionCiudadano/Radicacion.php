<?php

declare(strict_types=1);

namespace Modules\Mipg\AtencionCiudadano;

/**
 * A filing with its responsibles and files, as Ver and its PDFs show it.
 */
final readonly class Radicacion
{
    /**
     * `planacresponsables.estado` => [what the responsible has to do, how it
     * is going], the titles of the icons of the legacy history.
     */
    public const array RESPONSIBLE_STATUSES = [
        'AN' => ['Tarea', 'Sin responder'],
        'AC' => ['Tarea', 'Contestada'],
        'LN' => ['Solo lectura', 'Sin revisar'],
        'LS' => ['Solo lectura', 'Revisada'],
        'AR' => ['Redirigida', 'Sin contestar'],
        'CN' => ['Consulta', 'Sin contestar'],
        'CS' => ['Consulta', 'Contestada'],
    ];

    /**
     * @param  array{code: int, name: string, classification: string}  $type
     * @param  string  $limit  Y-m-d, or PlazoRespuesta::NO_LIMIT
     * @param  list<array{id: int, document: string, name: string, position: int, position_name: string, status: string, kind: string, status_label: string, assigned_date: string, assigned_time: string, assigned_by: string, assigned_by_document: string, answered_date: string, answered_time: string, answer: string, query: string, process: string, history: int, files: list<string>}>  $responsibles  in the order they were added
     * @param  list<array{id: int, name: string}>  $files
     */
    public function __construct(
        public int $number,
        public string $date,
        public string $time,
        public string $filedBy,
        public array $type,
        public string $limit,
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
        public string $original,
        public EstadoRadicado $status,
        public array $responsibles,
        public array $files,
    ) {
    }

    public function answerLabel(): string
    {
        $answers = array_keys(array_filter([
            'Escrita' => $this->answerWritten,
            'Telefónica' => $this->answerPhone,
            'Correo electrónico' => $this->answerEmail,
        ]));

        return $answers === [] ? 'No requiere' : implode(', ', $answers);
    }

    public function receptionLabel(): string
    {
        return RadicacionCatalog::RECEPTIONS[$this->reception] ?? 'Ninguno';
    }

    /** "Solicitud (Petición)": the type and its PQRSDF class. */
    public function typeLabel(): string
    {
        $class = RadicacionCatalog::CLASSIFICATIONS[$this->type['classification']] ?? '';

        return $this->type['name'].($class === '' || $this->type['classification'] === 'N' ? '' : " ({$class})");
    }

    /**
     * Newest movement first, as the legacy history listed them.
     *
     * @return list<array<string, mixed>>
     */
    public function history(): array
    {
        $rows = $this->responsibles;
        usort($rows, fn (array $a, array $b): int => [$b['history'], $a['id']] <=> [$a['history'], $b['id']]);

        return $rows;
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'number' => $this->number,
            'date' => $this->date,
            'time' => $this->time,
            'filed_by' => $this->filedBy,
            'type' => $this->type['code'],
            'type_label' => $this->typeLabel(),
            'limit_label' => $this->status->limitLabel,
            'answered_label' => $this->status->answeredLabel,
            'description' => $this->description,
            'answer_written' => $this->answerWritten,
            'answer_phone' => $this->answerPhone,
            'answer_email' => $this->answerEmail,
            'answer_label' => $this->answerLabel(),
            'folios' => $this->folios,
            'reception' => $this->reception,
            'reception_label' => $this->receptionLabel(),
            'document' => $this->document,
            'name' => $this->name,
            'address' => $this->address,
            'email' => $this->email,
            'phone' => $this->phone,
            'mobile' => $this->mobile,
            'original' => $this->original,
            'status_label' => $this->status->label,
            'light' => $this->status->light,
            'concluded_label' => $this->status->concludedLabel(),
            'responsibles' => $this->responsibles,
            'history' => $this->history(),
            'files' => $this->files,
        ];
    }
}
