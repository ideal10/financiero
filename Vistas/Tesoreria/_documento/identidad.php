<?php
/**
 * La ficha de Vistas/Templates/identidad.php con lo común a los documentos
 * de Tesorería (assets/js/Tesoreria/documento_comun.js). Va por fuera del v-if
 * del documento, para que el título salga mientras carga.
 *
 * @var array<string, mixed> $data  titulo_pagina
 * @var string $seccion  dónde está en el menú
 * @var string $nombreDocumento  'Recaudo', para el título de las flechas
 * @var string $campoValor  el campo de objDocumento con el valor
 * @var array<string, string> $datosPropios  rótulo => expresión de Vue, entre la fecha y el valor
 */
$identidad = [
    'seccion' => $seccion,
    'listo' => 'objDocumento',
    'numero' => ['nombre' => $nombreDocumento, 'ir' => 'irA', 'anterior' => 'objVecinos.previous', 'siguiente' => 'objVecinos.next', 'modelo' => 'strNumero', 'alEscribir' => 'irA(strNumero)'],
    'estado' => ['texto' => 'objDocumento.status_label', 'clase' => 'claseEstado(objDocumento.status, objDocumento.collection)'],
    'datos' => ['Fecha' => 'fechaCorta(objDocumento.date)', ...$datosPropios, 'Valor' => "'$' + \$formatNumber(objDocumento.{$campoValor})"],
];
require dirname(__DIR__, 2).'/Templates/identidad.php';
