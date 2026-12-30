<?php

declare(strict_types=1);

namespace Modules\Administracion\Auditoria;

use App\Audit\AuditAction;
use App\Search\FilterLabel;
use App\Search\SearchInput;

/**
 * Los filtros del reporte de Auditoría. Todos se combinan entre sí: el
 * consecutivo no busca solo, porque se repite entre funciones.
 */
final readonly class AuditoriaSearch
{
    /** El valor del filtro de acción para los registros que quedaron sin ella (ver RegistroAuditoria). */
    public const string SIN_CLASIFICAR = 'sin_clasificar';

    /**
     * @param  int|null  $moduleId  null es todos; Administración es el 0
     * @param  string  $action  un valor de AuditAction, SIN_CLASIFICAR o ''
     * @param  string  $user  parte del nombre, del documento o del rol
     * @param  int|null  $perPage  null trae todas las filas
     * @param  int|null  $weekday  de 1, lunes, a 7, domingo; null es todos
     * @param  int|null  $hour  de 0 a 23; null es todas
     * @param  int|null  $userId  el usuario exacto de un caso de los indicadores; null es todos
     * @param  list<int>  $hours  las horas de un caso de los indicadores; vacía es todas
     */
    public function __construct(
        public string $dateFrom = '',
        public string $dateTo = '',
        public ?int $moduleId = null,
        public string $function = '',
        public string $action = '',
        public string $user = '',
        public string $reference = '',
        public int $page = 1,
        public ?int $perPage = SearchInput::PER_PAGE,
        public ?int $weekday = null,
        public ?int $hour = null,
        public ?int $userId = null,
        public array $hours = [],
    ) {
    }

    /**
     * @param  array<array-key, mixed>  $input  fecha_inicial, fecha_final, modulo, funcion, accion, usuario, consecutivo, pagina, por_pagina (vacío para todas) y, desde el mapa por horario, dia_semana y hora; desde los indicadores, usuario_id (también desde la ficha de un usuario) y horas ("20,21")
     */
    public static function fromInput(array $input): self
    {
        $filters = new SearchInput($input);

        return new self(
            dateFrom: $filters->date('fecha_inicial'),
            dateTo: $filters->date('fecha_final'),
            moduleId: $filters->number('modulo'),
            function: $filters->text('funcion'),
            action: $filters->choice('accion', self::actions()),
            user: $filters->text('usuario'),
            reference: $filters->text('consecutivo'),
            page: $filters->page(),
            perPage: $filters->perPage(),
            weekday: $filters->number('dia_semana'),
            hour: $filters->number('hora'),
            userId: $filters->number('usuario_id'),
            hours: array_values(array_map(intval(...), array_filter(explode(',', $filters->text('horas')), ctype_digit(...)))),
        );
    }

    /**
     * Los mismos filtros con otros valores en los indicados.
     */
    public function with(mixed ...$changes): self
    {
        return new self(...[...get_object_vars($this), ...$changes]);
    }

    /**
     * Las opciones del filtro de acción.
     *
     * @return array<string, string> valor => nombre
     */
    public static function actions(): array
    {
        $actions = [];
        foreach (AuditAction::cases() as $action) {
            $actions[$action->value] = RegistroAuditoria::actionLabel($action->value);
        }

        return [...$actions, self::SIN_CLASIFICAR => RegistroAuditoria::actionLabel('')];
    }

    /**
     * Los filtros en palabras, para el encabezado del PDF y del Excel.
     */
    public function label(string $moduleName = ''): string
    {
        return FilterLabel::of([
            'Módulo' => $moduleName,
            'Función' => $this->function,
            'Acción' => self::actions()[$this->action] ?? '',
            'Usuario' => $this->user,
            'Consecutivo' => $this->reference,
        ], $this->dateFrom, $this->dateTo);
    }
}
