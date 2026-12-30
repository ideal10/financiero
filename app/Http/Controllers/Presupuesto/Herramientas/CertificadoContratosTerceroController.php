<?php

namespace App\Http\Controllers\Presupuesto\Herramientas;

use App\Http\Controllers\Controller;
use App\Identity\Identity;
use CertificadoContratosTerceroModel;
use HelperPaginacion;

class CertificadoContratosTerceroController extends Controller
{
    private const RUTA_PERMISO = 'presupuesto/herramientas/certificado-contratos-tercero/buscar';

    public function __construct()
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        parent::__construct();
        if (empty($_SESSION)) {
            header('location: ' . URL);
            die();
        }
    }

    public function buscar()
    {
        if (checkPermiso('r', self::RUTA_PERMISO)) {
            $data['botones'] = [
                'pdf' => [
                    'mostrar' => true,
                    'evento' => '@click',
                    'funcion' => 'generarPdf()',
                    'nombre' => 'Descargar PDF',
                ],
                'duplicar_ventana' => [
                    'mostrar' => true,
                    'url' => URL . '/' . self::RUTA_PERMISO,
                ],
            ];
            $data['titulo_pagina'] = 'Certificados de contratos por tercero';
            $data['nombre_tipo_pagina'] = '';
            $data['tipo_pagina'] = 3;
            $data['vue'] = 1;
            $data['js'] = 'Presupuesto/Herramientas/certificado_contratos_tercero.js';
            $this->view->getView(
                $this,
                'Presupuesto/Herramientas/CertificadoContratosTercero/certificado-contratos-tercero-buscar',
                $data,
                true
            );
        } else {
            header('location: ' . URL);
            die();
        }
    }

    public function getDatosIniciales()
    {
        if (checkPermiso('r', self::RUTA_PERMISO)) {
            $fechaExpedicion = date('Y-m-d');
            $firma = $this->model->selectFirmaActiva($fechaExpedicion);
            $entidad = $this->model->selectDatosEntidad();

            $this->response([
                'status' => true,
                'fecha_actual' => $fechaExpedicion,
                'firma' => $firma,
                'entidad' => $entidad,
            ]);
        }
        $this->response(['status' => false, 'msg' => 'No cuenta con permisos para consultar esta información.']);
    }

    public function getFirma()
    {
        if (checkPermiso('r', self::RUTA_PERMISO)) {
            $fechaExpedicion = strClean($_POST['fecha_expedicion'] ?? date('Y-m-d'));
            $firma = $this->model->selectFirmaActiva($fechaExpedicion);
            $this->response([
                'status' => true,
                'firma' => $firma,
            ]);
        }
        $this->response(['status' => false, 'msg' => 'No cuenta con permisos para consultar la firma.']);
    }

    public function getBuscar()
    {
        if (checkPermiso('r', self::RUTA_PERMISO)) {
            $intPaginas = (string) intval($_POST['paginas'] ?? 25);
            $intPaginaNow = (string) max(1, intval($_POST['pagina'] ?? 1));
            $strBuscar = strClean($_POST['buscar'] ?? '');

            $request = HelperPaginacion::terceros($intPaginas, $intPaginaNow, $strBuscar);
            $this->response($request);
        }
        $this->response(['data' => [], 'total_pages' => 1, 'start_page' => 1, 'limit_page' => 2]);
    }

    public function getContratos()
    {
        if (!checkPermiso('r', self::RUTA_PERMISO)) {
            $this->response(['status' => false, 'msg' => 'No cuenta con permisos para realizar esta consulta.']);
        }

        $documento = strClean($_POST['documento'] ?? '');
        $fechaInicial = strClean($_POST['fecha_inicial'] ?? '');
        $fechaFinal = strClean($_POST['fecha_final'] ?? '');
        $fechaExpedicion = strClean($_POST['fecha_expedicion'] ?? date('Y-m-d'));

        $validacion = $this->validarFiltros($documento, $fechaInicial, $fechaFinal);
        if (!$validacion['status']) {
            $this->response($validacion);
        }

        $tercero = $this->model->selectTerceroByDocumento($documento);
        if (empty($tercero)) {
            $this->response([
                'status' => false,
                'msg' => 'No se encontró un tercero registrado con el documento ingresado. Use el buscador de terceros para seleccionarlo.',
            ]);
        }

        $contratos = $this->model->selectContratosByTercero(
            $tercero['cedulanit'],
            $fechaInicial,
            $fechaFinal,
            $fechaExpedicion
        );

        $valorTotal = 0.0;
        foreach ($contratos as $c) {
            $valorTotal += (float) $c['valor'];
        }

        $firma = $this->model->selectFirmaActiva($fechaExpedicion);

        $this->response([
            'status' => true,
            'tercero' => $tercero,
            'contratos' => $contratos,
            'total_contratos' => count($contratos),
            'valor_total' => $valorTotal,
            'firma' => $firma,
            'msg' => empty($contratos)
                ? 'El tercero no registra contratos aprobados en el rango de fechas seleccionado.'
                : '',
        ]);
    }

    public function pdf()
    {
        if (!checkPermiso('r', self::RUTA_PERMISO)) {
            header('location: ' . URL);
            die();
        }

        $documento = strClean($_POST['documento'] ?? '');
        $fechaInicial = strClean($_POST['fecha_inicial'] ?? '');
        $fechaFinal = strClean($_POST['fecha_final'] ?? '');
        $fechaExpedicion = CertificadoContratosTerceroModel::normalizarFechaIso(
            strClean($_POST['fecha_expedicion'] ?? '')
        ) ?: date('Y-m-d');

        $validacion = $this->validarFiltros($documento, $fechaInicial, $fechaFinal);
        if (!$validacion['status']) {
            $this->mostrarMensajeAmigable($validacion['msg']);
            die();
        }

        $tercero = $this->model->selectTerceroByDocumento($documento);
        if (empty($tercero)) {
            $this->mostrarMensajeAmigable('No se encontró el tercero seleccionado.');
            die();
        }

        $contratos = $this->model->selectContratosByTercero(
            $tercero['cedulanit'],
            $fechaInicial,
            $fechaFinal,
            $fechaExpedicion
        );
        if (empty($contratos)) {
            $this->mostrarMensajeAmigable('No existen contratos aprobados para certificar en el rango de fechas seleccionado.');
            die();
        }

        $firmaGuardada = $this->model->selectFirmaActiva($fechaExpedicion);
        if ($firmaGuardada['tiene_firma']) {
            $firmaNombre = $firmaGuardada['nombre'];
            $firmaCargo = $firmaGuardada['cargo'];
        } else {
            $firmaNombre = trim(strClean($_POST['firma_nombre'] ?? ''));
            $firmaCargo = trim(strClean($_POST['firma_cargo'] ?? ''));
        }

        $entidad = $this->model->selectDatosEntidad();
        $usuarioActual = Identity::users()->byDocument((string) ($_SESSION['cedulausu'] ?? ''));
        $elaboradoPor = trim((string) ($usuarioActual?->displayName ?? $_SESSION['nickusu'] ?? ''));

        $valorTotal = 0.0;
        foreach ($contratos as $c) {
            $valorTotal += (float) $c['valor'];
        }

        $data = [
            'titulo_pagina' => 'CERTIFICADO DE CONTRATOS POR TERCERO',
            'nombre_archivo' => 'certificado_contratos_' . preg_replace('/[^a-zA-Z0-9_-]/', '', $tercero['cedulanit']),
            'entidad' => $entidad,
            'tercero' => $tercero,
            'contratos' => $contratos,
            'valor_total' => $valorTotal,
            'fecha_inicial_formato' => CertificadoContratosTerceroModel::formatearFechaLatina($fechaInicial),
            'fecha_final_formato' => CertificadoContratosTerceroModel::formatearFechaLatina($fechaFinal),
            'fecha_expedicion_formato' => CertificadoContratosTerceroModel::formatearFechaLatina($fechaExpedicion),
            'firma_nombre' => $firmaNombre,
            'firma_cargo' => $firmaCargo,
            'elaborado_por' => $elaboradoPor,
        ];

        $this->view->getView(
            $this,
            'Presupuesto/Herramientas/CertificadoContratosTercero/certificado-contratos-tercero-pdf',
            $data,
            true
        );
    }

    private function validarFiltros(string $documento, string $fechaInicial, string $fechaFinal): array
    {
        if (trim($documento) === '') {
            return [
                'status' => false,
                'msg' => 'Debe seleccionar o ingresar el documento del tercero para consultar sus contratos.',
            ];
        }

        $iniIso = CertificadoContratosTerceroModel::normalizarFechaIso($fechaInicial);
        $finIso = CertificadoContratosTerceroModel::normalizarFechaIso($fechaFinal);

        if ($iniIso === '' || $finIso === '') {
            return [
                'status' => false,
                'msg' => 'Debe indicar una fecha inicial y una fecha final válidas.',
            ];
        }

        if ($iniIso > $finIso) {
            return [
                'status' => false,
                'msg' => 'La fecha inicial no puede ser mayor a la fecha final.',
            ];
        }

        return ['status' => true];
    }

    private function mostrarMensajeAmigable(string $mensaje): void
    {
        header('Content-Type: text/html; charset=utf-8');
        $seguro = htmlspecialchars($mensaje, ENT_QUOTES, 'UTF-8');
        echo "<!DOCTYPE html><html lang='es'><head><meta charset='utf-8'><title>Certificado de contratos</title></head>"
            . "<body style='font-family: Arial, sans-serif; padding: 32px; color: #1f2937;'>"
            . "<h3>No se pudo generar el certificado</h3><p>{$seguro}</p>"
            . "<button type='button' onclick='window.close()' style='padding: 8px 14px; cursor: pointer;'>Cerrar</button>"
            . "</body></html>";
    }
}
