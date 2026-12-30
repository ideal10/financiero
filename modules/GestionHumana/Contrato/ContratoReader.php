<?php

declare(strict_types=1);

namespace Modules\GestionHumana\Contrato;

use Illuminate\Database\Connection;
use Modules\Tesoreria\Tercero\TerceroRecord;

/**
 * Un contrato laboral con todo lo suyo, para Ver, Editar y su PDF. Si se renovó, las
 * condiciones son las de la última renovación.
 */
final readonly class ContratoReader
{
    public function __construct(private Connection $db)
    {
    }

    /**
     * @param  int  $vigencia  el año del salario del cargo
     * @return array<string, mixed>|null  `form` se llama como lo que recibe ContratoForm, con el nombre de cada tercero
     */
    public function leer(int $id, int $vigencia): ?array
    {
        $contratos = new ContratoRepository($this->db);
        $contrato = $this->db->table('hum_contratos')->where('id', $id)->first(['tercero', 'tipo_vinculacion', 'fecha_inicial', 'estado']);
        $vigente = $contratos->vigente($id);
        if ($contrato === null || $vigente === null) {
            return null;
        }
        $catalogo = new CatalogoContrato($this->db);
        $fila = $vigente['fila'];
        $vinculacion = TipoVinculacion::tryFrom((string) $contrato->tipo_vinculacion) ?? TipoVinculacion::PorDefinir;
        $tipo = $vinculacion->contrato((int) $fila->tipo);
        $documento = DocumentoTrabajo::fromJson((string) $fila->jornada, (string) $fila->contrato);

        return [
            'id' => $id,
            'estado' => (string) $contrato->estado,
            'vinculacion' => $vinculacion->nombre(),
            'contrato' => $tipo->nombre(),
            'ingreso' => ContratoRepository::fecha($contrato->fecha_inicial),
            'retiro' => $contrato->estado === 'TERMINADO' ? (new RetiroRepository($this->db))->fecha($id) : null,
            'renovado' => $vigente['tabla'] !== 'hum_contratos',
            'cargo' => $catalogo->cargo((int) $fila->cargo_id, $vigencia) ?? ['code' => (string) $fila->cargo_id, 'name' => '', 'dependencia' => '', 'nivel' => '', 'salario' => 0.0],
            'cuentas' => $catalogo->cuentas((string) $contrato->tercero),
            'anexo' => $contratos->anexo($vigente),
            // Sin contrato de trabajo, o si nunca se guardó su documento, no hay qué imprimir.
            'imprimible' => $vinculacion->tieneContrato() && ! $documento->estaVacio(),
            'form' => [
                'tercero' => $this->tercero((string) $contrato->tercero),
                'tipo_vinculacion' => $vinculacion->value,
                'tipo' => $tipo->value,
                'periodo' => (int) $fila->periodo,
                'fecha_ingreso' => ContratoRepository::fecha($fila->fecha_inicial) ?? '',
                // Lo que quedó escrito en uno indefinido no cuenta.
                'fecha_terminacion' => $tipo === TipoContrato::Indefinido ? '' : ContratoRepository::fecha($fila->fecha_final) ?? '',
                'banco' => (string) $fila->banco,
                'cuenta' => (string) $fila->cuenta,
                'documento' => ($documento->estaVacio() ? DocumentoTrabajo::propuesto() : $documento)->toArray(),
            ] + $this->presupuesto($id, $catalogo) + $this->seguridad($id),
        ];
    }

    /** @return array{anterior: int|null, siguiente: int|null} */
    public function vecinos(int $id): array
    {
        $contratos = $this->db->table('hum_contratos');

        return ['anterior' => (clone $contratos)->where('id', '<', $id)->max('id'), 'siguiente' => (clone $contratos)->where('id', '>', $id)->min('id')];
    }

    /** El contrato de trabajo que se imprime, de lo guardado; null si no es `imprimible`. */
    public function impreso(int $id, int $vigencia): ?ContratoImpreso
    {
        $contrato = $this->leer($id, $vigencia);
        if ($contrato === null || ! $contrato['imprimible']) {
            return null;
        }
        $form = $contrato['form'];
        $fila = (new ContratoRepository($this->db))->vigente($id)['fila'];
        $persona = $this->db->table('terceros AS t')->leftJoin('docindentidad AS d', 'd.id_tipodocid', '=', 't.tipodoc')->where('t.cedulanit', $form['tercero']['code'])->first(['t.direccion', 'd.nombre AS tipo']);
        $entidad = $this->db->table('configbasica')->first(['nit', 'razonsocial', 'direccion', 'representante']);

        return new ContratoImpreso(
            $id,
            TipoContrato::from($form['tipo']),
            trim((string) $entidad?->razonsocial),
            trim((string) $entidad?->nit),
            trim((string) $entidad?->direccion),
            trim((string) $entidad?->representante),
            $form['tercero']['name'],
            trim(($persona->tipo ?? 'Documento').' '.$form['tercero']['code']),
            trim((string) ($persona->direccion ?? '')),
            $contrato['cargo']['name'],
            $contrato['cargo']['salario'],
            mb_strtolower((string) $this->db->table('humperiodos')->where('id_periodo', $form['periodo'])->value('nombre')),
            $form['cuenta'],
            trim((string) $this->db->table('hum_bancosfun')->where('codigo', $form['banco'])->value('nombre')),
            $form['fecha_ingreso'],
            $form['fecha_terminacion'],
            DocumentoTrabajo::fromJson((string) $fila->jornada, (string) $fila->contrato),
        );
    }

    /** @return array<string, mixed> */
    private function presupuesto(int $id, CatalogoContrato $catalogo): array
    {
        $fila = $this->db->table('hum_contratos_ptto')->where('contrato_id', $id)->orderByDesc('id')->first();
        $pagos = $this->db->table('hum_contratos_ptto_pagos')->where('contrato_id', $id)->where('estado', 'S')->orderBy('id')->get(['unidad', 'seccion', 'centro', 'porcentaje']);

        return [
            'vinculacion' => (string) ($fila->vinculacion ?? ''),
            'ptto_salario' => (string) ($fila->ptto_salario ?? ''),
            'ptto_pago' => (string) ($fila->ptto_pago ?? ''),
            'ptto_para' => (string) ($fila->ptto_para ?? ''),
            'unidad' => (string) ($fila->unidad_id ?? ''),
            'seccion' => (string) ($fila->seccion_id ?? ''),
            'centro' => (string) ($fila->cc_id ?? ''),
            'proyecto' => (int) ($fila->id_bpin ?? 0) > 0 ? $catalogo->proyecto((int) $fila->id_bpin, (string) $fila->indicador, (string) $fila->meta) : null,
            'fuente' => $catalogo->fuente((string) ($fila->fuente ?? '')),
            'forma_pago' => $pagos->map(static fn (object $pago): array => [...(array) $pago, 'porcentaje' => (float) $pago->porcentaje])->all(),
        ];
    }

    /** @return array<string, mixed> */
    private function seguridad(int $id): array
    {
        $fila = $this->db->table('hum_contratos_seguridad')->where('contrato_id', $id)->orderByDesc('id')->first();
        $seguridad = [];
        foreach (array_keys(SeguridadSocial::ENTIDADES) as $campo) {
            $seguridad[$campo] = $this->tercero((string) ($fila->{'tercero_'.$campo} ?? ''));
            $seguridad['fecha_'.$campo] = ContratoRepository::fecha($fila->{'fecha_'.$campo} ?? null) ?? '';
        }

        return $seguridad + ['cesantias' => (string) ($fila->cesantias ?? 'A'), 'riesgo' => (int) ($fila->riesgo_id ?? 0), 'salud' => round((float) ($fila->salud ?? 0), 2), 'pension' => round((float) ($fila->pension ?? 0), 2)];
    }

    /** @return array{code: string, name: string}|null  null si no se escogió ninguno */
    private function tercero(string $documento): ?array
    {
        if (in_array($documento, ['', '0'], true)) {
            return null;
        }
        $fila = $this->db->table('terceros')->where('cedulanit', $documento)->first(TerceroRecord::NAME_COLUMNS);

        return ['code' => $documento, 'name' => $fila === null ? '' : TerceroRecord::name($fila)];
    }
}
