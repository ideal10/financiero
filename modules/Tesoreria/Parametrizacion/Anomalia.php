<?php

declare(strict_types=1);

namespace Modules\Tesoreria\Parametrizacion;

/**
 * Algo mal en la parametrización de un ingreso o una retención. El tipo es
 * una etiqueta corta, igual para todos los que tienen lo mismo, con la que
 * Buscar los agrupa; el mensaje explica el caso.
 */
final readonly class Anomalia
{
    /**
     * @param  bool  $isError  si impide usarlo o lo deja incompleto; si no, es solo un aviso
     */
    public function __construct(public string $tipo, public string $mensaje, public bool $isError)
    {
    }

    /**
     * Primero los errores y después los avisos.
     *
     * @param  list<string>  $errors
     * @param  list<string>  $warnings
     * @param  array<string, string>  $types  el tipo de cada mensaje; el que no esté usa el mensaje
     * @return list<self>
     */
    public static function lista(array $errors, array $warnings, array $types): array
    {
        $anomalia = static fn (bool $isError): callable => static fn (string $mensaje): self => new self($types[$mensaje] ?? $mensaje, $mensaje, $isError);

        return [...array_map($anomalia(true), $errors), ...array_map($anomalia(false), $warnings)];
    }

    /**
     * @return array{type: string, message: string, error: bool}
     */
    public function toArray(): array
    {
        return ['type' => $this->tipo, 'message' => $this->mensaje, 'error' => $this->isError];
    }
}
