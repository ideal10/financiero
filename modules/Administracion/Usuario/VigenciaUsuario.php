<?php

declare(strict_types=1);

namespace Modules\Administracion\Usuario;

use Illuminate\Database\Connection;
use Illuminate\Database\Query\Builder;

/**
 * El año de trabajo de un usuario y desde qué fecha puede modificar
 * documentos: la fila de `dominios` con su número de documento, que leen todos
 * los módulos y se edita en Bloqueo de vigencia.
 */
final readonly class VigenciaUsuario
{
    private const string DOMAIN = 'PERMISO_MODIFICA_DOC';

    public function __construct(private Connection $db)
    {
    }

    /**
     * @return array{anio: string, desde: string}|null
     */
    public function of(string $document): ?array
    {
        // La misma que usan los módulos si tiene varias.
        $row = $this->rows($document)->orderByDesc('valor_final')->first();

        return $row === null ? null : ['anio' => trim((string) $row->tipo), 'desde' => trim((string) $row->valor_final)];
    }

    /**
     * La de un usuario nuevo: el año de hoy, desde hoy. Si quedó una de un
     * usuario eliminado con ese documento, la reemplaza.
     */
    public function start(string $document, string $username, string $today): void
    {
        $values = ['valor_final' => $today, 'descripcion_valor' => $username, 'tipo' => substr($today, 0, 4), 'descripcion_dominio' => 'usuarios del sistema'];
        if ($this->rows($document)->exists()) {
            $this->rows($document)->update($values);
        } else {
            $this->db->table('dominios')->insert(['valor_inicial' => $document, 'nombre_dominio' => self::DOMAIN, ...$values]);
        }
    }

    /**
     * Sigue al usuario cuando le cambian el documento o el nombre de usuario.
     */
    public function follow(string $oldDocument, string $document, string $username): void
    {
        if ($document !== $oldDocument && $this->rows($oldDocument)->exists()) {
            // La de un usuario eliminado que tuvo ese documento: nadie la usa y se confundiría con la suya.
            $this->rows($document)->delete();
        }
        $this->rows($oldDocument)->update(['valor_inicial' => $document, 'descripcion_valor' => $username]);
    }

    private function rows(string $document): Builder
    {
        return $this->db->table('dominios')->where('nombre_dominio', self::DOMAIN)->where('valor_inicial', $document);
    }
}
