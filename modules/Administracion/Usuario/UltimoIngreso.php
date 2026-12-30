<?php

declare(strict_types=1);

namespace Modules\Administracion\Usuario;

use App\Storage\Disk;
use App\Storage\StorageException;

/**
 * Cuándo inició sesión un usuario por última vez. Cada inicio deja una línea
 * en logs/log<USUARIO><aammdd>.TXT (setLog() en Modelos/Auth/LoginModel.php):
 *
 *     08:07:11  <->PRI<->V<->ANA            <->USUARIO INICIA SESION EN EL SISTEMA    <->10.0.0.1
 *
 * El archivo va por el nombre de usuario, no por su código: si se lo cambian,
 * los ingresos anteriores ya no se encuentran.
 */
final readonly class UltimoIngreso
{
    private const string ACTION = 'USUARIO INICIA SESION';

    public function __construct(private Disk $logs)
    {
    }

    /**
     * @return string 'Y-m-d H:i:s', o '' si no hay ninguno registrado
     */
    public function of(string $username): string
    {
        $name = str_replace(' ', '', strtoupper($username));
        if ($name === '') {
            return '';
        }
        try {
            foreach ($this->filesOf($name) as $day => $path) {
                $time = $this->lastTime($path);
                if ($time !== '') {
                    return sprintf('20%s-%s-%s %s', substr((string) $day, 0, 2), substr((string) $day, 2, 2), substr((string) $day, 4, 2), $time);
                }
            }
        } catch (StorageException) {
            // Ya quedó en el registro de errores; la ficha se abre igual.
        }

        return '';
    }

    /**
     * @return array<array-key, string> aammdd => archivo, primero el más reciente
     */
    private function filesOf(string $name): array
    {
        $files = [];
        foreach ($this->logs->files('logs') as $path) {
            if (preg_match('/^log'.preg_quote($name, '/').'(\d{6})\.TXT$/', basename($path), $match) === 1) {
                $files[$match[1]] = $path;
            }
        }
        krsort($files, SORT_STRING);

        return $files;
    }

    private function lastTime(string $path): string
    {
        foreach (array_reverse(explode("\n", $this->logs->get($path))) as $line) {
            $fields = array_map(trim(...), explode('<->', $line));
            if (str_starts_with($fields[4] ?? '', self::ACTION) && preg_match('/^\d{2}:\d{2}:\d{2}$/', $fields[0]) === 1) {
                return $fields[0];
            }
        }

        return '';
    }
}
