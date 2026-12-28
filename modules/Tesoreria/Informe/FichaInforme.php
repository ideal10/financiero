<?php

declare(strict_types=1);

namespace Modules\Tesoreria\Informe;

/**
 * Cómo se presenta un informe y cuáles filtros usa.
 */
final readonly class FichaInforme
{
    /**
     * @param  string  $group  el panel del menú donde sale
     * @param  string  $help  qué responde
     * @param  string  $datesHelp  qué deciden las fechas
     * @param  bool  $isAtDate  si es a una fecha de corte, sin fecha inicial
     * @param  bool  $isYearly  si se abre con todo el año y no con el mes
     * @param  array<string, string>  $types  las clases de documento; vacío, sin ese filtro
     * @param  array<string, string>  $statuses  el primero es el que viene puesto; vacío, sin ese filtro
     * @param  string  $only  la casilla que deja menos filas ("Solo con saldo"); '' sin ella
     * @param  bool  $isOnlyDefault  si la casilla viene marcada
     * @param  bool  $hasAccount  si filtra por cuenta bancaria
     * @param  bool  $hasThirdParty  si filtra por tercero
     * @param  string  $conceptLabel  el nombre del filtro de conceptos (ver InformeTesoreria::concepts()); '' sin él
     * @param  string  $typeLabel  el nombre del filtro de clases
     * @param  string  $textLabel  en qué busca el texto
     */
    public function __construct(
        public string $group,
        public string $label,
        public string $title,
        public string $help,
        public string $datesHelp,
        public string $textLabel,
        public bool $isAtDate = false,
        public bool $isYearly = false,
        public array $types = [],
        public array $statuses = [],
        public string $only = '',
        public bool $isOnlyDefault = false,
        public bool $hasAccount = false,
        public bool $hasThirdParty = false,
        public string $conceptLabel = '',
        public string $typeLabel = 'Clase',
    ) {
    }
}
