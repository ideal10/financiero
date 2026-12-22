<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Mipg\Tareas;

use App\Query;
use App\Storage;
use Modules\Mipg\AtencionCiudadano\ArchivosRadicacion;
use Modules\Mipg\AtencionCiudadano\RadicacionCatalog;
use Modules\Mipg\Tareas\NuevaTarea;
use Modules\Mipg\Tareas\RespuestaTarea;
use Modules\Mipg\Tareas\TareaRecorder;
use Modules\Mipg\Tareas\TareaRepository;
use mysqli;
use Tests\Unit\Modules\Mipg\AtencionCiudadano\FilingTables;

/**
 * The database of FilingTables with a third employee, 300 EVA RUIZ, and the
 * classes of the tasks.
 */
trait TaskTables
{
    use FilingTables;

    private const string NOW = '2026-03-10 09:30:00';

    private function taskDatabase(): mysqli
    {
        $con = $this->filingDatabase();
        $con->query("INSERT INTO terceros (cedulanit, nombre1, apellido1) VALUES ('300', 'EVA', 'RUIZ')");
        $con->query("INSERT INTO planestructura_terceros (codcargo, cedulanit, estado) VALUES ('20', '300', 'S')");

        return $con;
    }

    private function tasks(string $today = '2026-03-10'): TareaRepository
    {
        return new TareaRepository($this->throwawayConnection(), $today);
    }

    private function taskRecorder(mysqli $con): TareaRecorder
    {
        return new TareaRecorder($con, new RadicacionCatalog($this->throwawayConnection()), fn (string $kind): ArchivosRadicacion => new ArchivosRadicacion(Storage::uploads(), $kind));
    }

    /**
     * @param  array<string, string>  $changes
     */
    private static function task(array $changes = []): NuevaTarea
    {
        return NuevaTarea::fromInput([
            'tipo' => '5', 'descripcion' => "Informe d'el mes", 'fecha_limite' => '2026-03-20',
            'responsables' => '[{"documento":"100","cargo":10,"responde":1,"actividad":"Ingresos"},{"documento":"200","cargo":20,"responde":0,"actividad":""}]',
            ...$changes,
        ]);
    }

    private static function response(string $action, string $text = 'Texto', string ...$people): RespuestaTarea
    {
        $position = ['100' => 10, '200' => 20, '300' => 20, '900' => 20];

        return RespuestaTarea::fromInput(['accion' => $action, 'texto' => $text, 'funcionarios' => (string) json_encode(array_map(fn (string $document): array => ['documento' => $document, 'cargo' => $position[$document]], $people))]);
    }

    /**
     * Each responsible as "document:status", in the order they were added.
     */
    private function statuses(mysqli $con, int $number, string $kind = 'TR'): string
    {
        return implode(' ', array_map(fn (array $row): string => $row['usuariocon'].':'.$row['estado'], Query::select($con, 'SELECT usuariocon, estado FROM planacresponsables WHERE codradicacion = ? AND tipot = ? ORDER BY codigo', [$number, $kind])));
    }

    private function filingStatus(mysqli $con, int $number, string $kind = 'TR'): string
    {
        $row = Query::select($con, 'SELECT estado, estado2 FROM planacradicacion WHERE numeror = ? AND tipot = ?', [$number, $kind])[0];

        return $row['estado'].'/'.$row['estado2'];
    }

    /**
     * @return array{accion: string, nombre_funcion: string, consecutivo: string, detalle: array{cabecera: list<string>, detalle: array{columnas: list<string>, contenido: list<string>}}}
     */
    private function audited(mysqli $con): array
    {
        $row = Query::select($con, 'SELECT accion, nombre_funcion, consecutivo, detalle FROM auditoria ORDER BY id DESC LIMIT 1')[0];

        return [...$row, 'detalle' => json_decode($row['detalle'], true)];
    }
}
