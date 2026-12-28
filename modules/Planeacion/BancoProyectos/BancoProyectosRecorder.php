<?php

declare(strict_types=1);

namespace Modules\Planeacion\BancoProyectos;

use App\Audit\AuditAction;
use App\Audit\AuditContext;
use App\Audit\AuditDetail;
use Illuminate\Database\Connection;
use Modules\Planeacion\Auditoria\RegistrosAuditados;

/**
 * Crea, edita y anula proyectos del banco, cada uno en una transacción con su
 * auditoría (docs/es/planeacion/banco-proyectos.md). Un anulado no se reactiva:
 * se crea otro con el mismo BPIN.
 *
 * Al editar, lo que no cambia no se vuelve a revisar contra los catálogos: un
 * proyecto se puede corregir aunque su dependencia o su meta ya no estén
 * activas.
 */
final readonly class BancoProyectosRecorder
{
    private const string TABLA = 'plan_banco_proyectos';

    private const string RECURSOS = 'plan_banco_proyectos_det';

    private const string ACTIVIDADES = 'plan_banco_proyectos_det_actividades';

    private CatalogoBanco $catalogo;

    public function __construct(private Connection $db)
    {
        $this->catalogo = new CatalogoBanco($db);
    }

    /**
     * @return int  el código del proyecto
     *
     * @throws InvalidProyecto
     */
    public function crear(NuevoProyecto $proyecto, AuditContext $auditoria, string $funcion): int
    {
        return $this->db->transaction(function () use ($proyecto, $auditoria, $funcion): int {
            $programa = $this->programa($proyecto);
            $this->sinRepetir($proyecto);
            $this->revisarDependencia($proyecto, substr($proyecto->fecha, 0, 4));
            $this->revisarResponsable($proyecto);
            $id = (int) $this->db->table(self::TABLA)->insertGetId([
                ...self::cabecera($proyecto), ...$programa,
                'estado' => 'S', 'inscrito' => 0, 'fecha_actualizacion' => substr($auditoria->recordedAt, 0, 10),
            ]);
            $this->guardarDetalle($id, $proyecto, []);
            $registros = new RegistrosAuditados($this->db);
            $registros->guardar($auditoria, AuditAction::Create, $funcion, (string) $id, $registros->proyecto($id)->creado());

            return $id;
        });
    }

    /**
     * @param  string  $huella  la que tenía el proyecto al abrirlo
     *
     * @throws InvalidProyecto
     */
    public function actualizar(int $id, NuevoProyecto $proyecto, string $huella, AuditContext $auditoria, string $funcion): void
    {
        $this->db->transaction(function () use ($id, $proyecto, $huella, $auditoria, $funcion): void {
            $actual = $this->activo($id, 'El proyecto está anulado: no se puede modificar.');
            if (! hash_equals($this->huella($id), $huella)) {
                throw new InvalidProyecto('El proyecto cambió mientras lo editaba, por una modificación o por otro usuario. Vuelva a abrirlo y repita sus cambios.');
            }
            $programa = (int) $actual->pdt_id === $proyecto->plan && $actual->programa === $proyecto->programa ? [] : $this->programa($proyecto);
            $this->sinRepetir($proyecto, $id);
            if ($actual->seccion !== $proyecto->seccion || $actual->dependencia !== $proyecto->dependencia) {
                $this->revisarDependencia($proyecto, self::vigenciaDependencias((string) $actual->fecha_registro, (string) $actual->fecha_actualizacion));
            }
            if ((int) $actual->responsable !== $proyecto->responsable) {
                $this->revisarResponsable($proyecto);
            }
            (new RecursosBanco($this->db))->revisar($id, $proyecto->bpin, $proyecto->dependencia, $proyecto->recursos);
            $this->revisarSolicitudes($id, $actual, $proyecto);

            $registros = new RegistrosAuditados($this->db);
            $antes = $registros->proyecto($id);
            $this->db->table(self::TABLA)->where('id', $id)->update([...self::cabecera($proyecto), ...$programa, 'fecha_actualizacion' => substr($auditoria->recordedAt, 0, 10)]);
            $guardados = [];
            foreach ($this->db->table(self::RECURSOS)->where('banco_proyecto_id', $id)->orderBy('id')->get() as $fila) {
                $guardados[RecursosBanco::llave((array) $fila)] = (int) $fila->id;
            }
            $this->guardarDetalle($id, $proyecto, $guardados);
            $registros->guardar($auditoria, AuditAction::Edit, $funcion, (string) $id, $registros->proyecto($id)->cambiosDesde($antes));
        });
    }

    /**
     * @throws InvalidProyecto si no existe, ya está anulado, está inscrito o lo usa una solicitud
     */
    public function anular(int $id, AuditContext $auditoria, string $funcion): void
    {
        $this->db->transaction(function () use ($id, $auditoria, $funcion): void {
            $proyecto = $this->activo($id, 'El proyecto ya está anulado.');
            $inscripcion = $this->db->table('plan_inscripcion_proyectos')->where('banco_proyecto_id', $id)->where('estado', 'S')->value('id');
            if ($inscripcion !== null) {
                throw new InvalidProyecto("No se puede anular: el proyecto tiene activa la inscripción {$inscripcion}. Anúlela primero.");
            }
            $solicitud = array_first((new SolicitudesDelBanco($this->db))->deProyecto($id))['solicitud'] ?? null;
            if ($solicitud !== null) {
                throw new InvalidProyecto("No se puede anular: el proyecto está en la solicitud {$solicitud}. Anúlela primero.");
            }

            $this->db->table(self::TABLA)->where('id', $id)->update(['estado' => 'N']);
            (new RegistrosAuditados($this->db))->guardar($auditoria, AuditAction::Annul, $funcion, (string) $id, AuditDetail::changes(
                ['BPIN' => (string) $proyecto->bpin, 'Proyecto' => (string) $proyecto->objeto],
                ['Estado' => 'Activo'],
                ['Estado' => 'Anulado'],
            ));
        });
    }

    /**
     * Cambia si cambia algo de lo que se edita: la pantalla la devuelve al
     * guardar, para no borrar lo que otro cambió mientras tanto. Inscribir el
     * proyecto no la cambia.
     */
    public function huella(int $id): string
    {
        $cabecera = $this->db->table(self::TABLA)->where('id', $id)
            ->first(['bpin', 'objeto', 'pdt_id', 'programa', 'seccion', 'dependencia', 'responsable', 'estado_proyecto', 'fecha_registro', 'estado']);
        $actividades = $this->db->table(self::ACTIVIDADES)->where('banco_proyecto_id', $id)->orderBy('id')->get(['indicador', 'descripcion']);

        return hash('sha256', json_encode([$cabecera, $actividades, (new RecursosBanco($this->db))->huella($id)], JSON_THROW_ON_ERROR));
    }

    /**
     * El año del que salen las dependencias de un proyecto: el de su última
     * actualización o, si no la tiene, el de su registro.
     */
    public static function vigenciaDependencias(string $registro, string $actualizacion): string
    {
        return substr((int) $actualizacion > 0 ? $actualizacion : $registro, 0, 4);
    }

    private function activo(int $id, string $anulado): \stdClass
    {
        $fila = $this->db->table(self::TABLA)->where('id', $id)->lockForUpdate()->first();
        if ($fila === null) {
            throw new InvalidProyecto('El proyecto no existe.');
        }
        if ($fila->estado !== 'S') {
            throw new InvalidProyecto($anulado);
        }

        return $fila;
    }

    /**
     * El sector y el subprograma del programa elegido.
     *
     * @return array{sector: string, subprograma: string}
     */
    private function programa(NuevoProyecto $proyecto): array
    {
        if (! in_array($proyecto->plan, array_column($this->catalogo->planes(), 'id'), true)) {
            throw new InvalidProyecto('El plan de desarrollo no existe o está inactivo.', 'plan');
        }
        foreach ($this->catalogo->programas() as $programa) {
            if ($programa['plan'] === $proyecto->plan && $programa['codigo'] === $proyecto->programa) {
                return ['sector' => $programa['sector'], 'subprograma' => $programa['subprograma']];
            }
        }

        throw new InvalidProyecto("El programa {$proyecto->programa} no tiene un plan indicativo activo en ese plan de desarrollo.", 'programa');
    }

    /** El plan se bloquea para que dos usuarios no guarden el mismo BPIN a la vez. */
    private function sinRepetir(NuevoProyecto $proyecto, int $id = 0): void
    {
        $this->db->table('plan_pdt')->where('id', $proyecto->plan)->lockForUpdate()->value('id');
        $otro = $this->db->table(self::TABLA)->where('pdt_id', $proyecto->plan)->where('bpin', $proyecto->bpin)->where('seccion', $proyecto->seccion)
            ->where('dependencia', $proyecto->dependencia)->where('estado', 'S')->where('id', '<>', $id)->value('id');
        if ($otro !== null) {
            throw new InvalidProyecto("El proyecto {$otro} ya tiene este código BPIN en la misma sección y dependencia.", 'bpin');
        }
    }

    private function revisarDependencia(NuevoProyecto $proyecto, string $vigencia): void
    {
        if (! in_array($proyecto->dependencia, array_column($this->catalogo->dependencias($proyecto->seccion, $vigencia), 'code'), true)) {
            throw new InvalidProyecto("La dependencia {$proyecto->dependencia} no existe en la sección {$proyecto->seccion} para {$vigencia}.", 'dependencia');
        }
    }

    private function revisarResponsable(NuevoProyecto $proyecto): void
    {
        if (! in_array((string) $proyecto->responsable, array_column($this->catalogo->areas(), 'code'), true)) {
            throw new InvalidProyecto('El responsable no existe o está inactivo.', 'responsable');
        }
    }

    /** Lo que ya se solicitó sigue en el banco, con el mismo BPIN y dependencia. */
    private function revisarSolicitudes(int $id, \stdClass $actual, NuevoProyecto $proyecto): void
    {
        $usos = (new SolicitudesDelBanco($this->db))->deProyecto($id);
        if ($usos !== [] && ($actual->bpin !== $proyecto->bpin || $actual->dependencia !== $proyecto->dependencia)) {
            throw new InvalidProyecto('No se puede cambiar el BPIN ni la dependencia: el proyecto está en la solicitud '.array_first($usos)['solicitud'].'.', 'bpin');
        }
        foreach ($this->db->table(self::RECURSOS)->where('banco_proyecto_id', $id)->get() as $fila) {
            $llave = RecursosBanco::llave((array) $fila);
            if (isset($usos[$llave]) && ! isset($proyecto->recursos[$llave])) {
                throw new InvalidProyecto('No se puede quitar ni cambiar '.NuevosRecursos::describir((array) $fila).": está en la solicitud {$usos[$llave]['solicitud']}.", 'recursos');
            }
        }
    }

    /**
     * @return array<string, mixed>
     */
    private static function cabecera(NuevoProyecto $proyecto): array
    {
        return [
            'pdt_id' => $proyecto->plan,
            'programa' => $proyecto->programa,
            'bpin' => $proyecto->bpin,
            'objeto' => $proyecto->objeto,
            'seccion' => $proyecto->seccion,
            'dependencia' => $proyecto->dependencia,
            'estado_proyecto' => $proyecto->viabilidad->value,
            'fecha_registro' => $proyecto->fecha,
            'responsable' => $proyecto->responsable,
        ];
    }

    /**
     * Los recursos que siguen conservan su fila; los nuevos se revisan contra el
     * plan indicativo y el catálogo de fuentes.
     *
     * @param  array<string, int>  $guardados  llave => id de los que ya tiene
     */
    private function guardarDetalle(int $id, NuevoProyecto $proyecto, array $guardados): void
    {
        $quitados = array_values(array_diff_key($guardados, $proyecto->recursos));
        if ($quitados !== []) {
            $this->db->table(self::RECURSOS)->whereIn('id', $quitados)->delete();
        }
        $nuevos = array_diff_key($proyecto->recursos, $guardados);
        $metas = $nuevos === [] ? [] : $this->revisarNuevos($proyecto, $nuevos);
        foreach ($proyecto->recursos as $llave => $recurso) {
            if (isset($guardados[$llave])) {
                $this->db->table(self::RECURSOS)->where('id', $guardados[$llave])->update(array_intersect_key($recurso, array_flip([...RecursosBanco::COLUMNAS, 'valor'])));
            } else {
                $this->db->table(self::RECURSOS)->insert(['banco_proyecto_id' => $id, ...$recurso, 'meta' => $metas[$recurso['indicador'].'|'.$recurso['meta']]]);
            }
        }

        $this->db->table(self::ACTIVIDADES)->where('banco_proyecto_id', $id)->delete();
        foreach ($proyecto->actividades as $actividad) {
            $this->db->table(self::ACTIVIDADES)->insert(['banco_proyecto_id' => $id, ...$actividad]);
        }
    }

    /**
     * @param  array<string, array<string, mixed>>  $nuevos
     * @return array<string, string>  las metas del programa, como CatalogoBanco::metas()
     */
    private function revisarNuevos(NuevoProyecto $proyecto, array $nuevos): array
    {
        $metas = $this->catalogo->metas($proyecto->plan, $proyecto->programa);
        $fuentes = array_flip(array_column($this->catalogo->fuentes(), 'codigo'));
        $plan = array_column($this->catalogo->planes($proyecto->plan), null, 'id')[$proyecto->plan];
        foreach ($nuevos as $recurso) {
            $nombre = NuevosRecursos::describir($recurso);
            $error = match (true) {
                ! isset($metas[$recurso['indicador'].'|'.$recurso['meta']]) => 'el plan indicativo del programa no tiene esa meta',
                ! isset($fuentes[$recurso['fuente']]) => 'la fuente no está en el catálogo',
                (int) $recurso['vigencia'] < $plan['desde'] || (int) $recurso['vigencia'] > $plan['hasta'] => "el año no es del plan de desarrollo ({$plan['desde']} a {$plan['hasta']})",
                default => '',
            };
            if ($error !== '') {
                throw new InvalidProyecto("No se puede agregar {$nombre}: {$error}.", 'recursos');
            }
        }

        return $metas;
    }
}
