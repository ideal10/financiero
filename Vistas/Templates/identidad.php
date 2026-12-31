<?php
/**
 * La ficha que abre una pantalla: en qué formulario se está y, en Ver, cuál
 * documento es, sus datos principales y, en la línea de arriba, el color de su
 * estado. Va primero en la caja, por fuera de page-scroll-body, para que no se mueva.
 *
 * Buscar y Crear solo llevan el título y la acción: la pone headerAdmin() si
 * recibe seccion: headerAdmin(['seccion' => 'Tesorería › Recaudo'] + $data).
 * Ver llena $identidad y la incluye, y a headerAdmin() le pasa el título vacío:
 * headerAdmin(['titulo_pagina' => '', 'nombre_tipo_pagina' => ''] + $data).
 *
 * Todo, menos seccion, accion, nombre y los rótulos, es una expresión de Vue:
 * - seccion: dónde está en el menú ('Tesorería › Recaudo'). No se muestra, porque ya
 *   está en la barra superior (appFrame.php); en headerAdmin() es lo que pide la ficha
 * - accion: 'Buscar' o 'Crear', a la derecha
 * - listo: cuándo ya hay documento que mostrar
 * - numero: texto (solo se lee) o modelo y alEscribir (se puede escribir otro);
 *   con flechas, además nombre ('CDP'), ir (el método) y anterior y siguiente
 *   (a dónde van; si no hay, un valor falso). Con listo propio, si las flechas
 *   se ven aunque el documento no exista
 * - estado: texto y clase (la badge-… de la pantalla, que aquí da el color de la letra y de la línea)
 * - datos: rótulo => valor, en columnas después del estado
 *
 * @var array<string, mixed> $data  titulo_pagina: el nombre del formulario
 * @var array{seccion: string, accion?: string, listo?: string, numero?: array<string, string>, estado?: array{texto: string, clase: string}, datos?: array<string, string>} $identidad
 */
$escapar = static fn (string $texto): string => htmlspecialchars($texto, ENT_QUOTES, 'UTF-8');
$numero = $identidad['numero'] ?? null;
$flecha = static fn (string $hacia, string $signo): string => isset($numero['ir'])
    ? '<button type="button" class="btn btn-primary btn-sm" title="'.$escapar($numero['nombre'].' '.$hacia).'" :disabled="'.$escapar('!('.$numero[$hacia].')').'" @click="'.$escapar($numero['ir'].'('.$numero[$hacia].')').'">'.$signo.'</button>'
    : '';
?>
    <header class="identidad-documento"<?php if (isset($identidad['estado'])) { ?> :class="<?= $escapar($identidad['listo']." ? 'identidad-documento' + String(".$identidad['estado']['clase'].").replace('badge-', '--') : ''") ?>"<?php } ?>>
        <div class="identidad-documento__titulo">
            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" aria-hidden="true"><path d="M19.5 3.5 18 2l-1.5 1.5L15 2l-1.5 1.5L12 2l-1.5 1.5L9 2 7.5 3.5 6 2v14H3v3c0 1.66 1.34 3 3 3h12c1.66 0 3-1.34 3-3V2l-1.5 1.5zM19 19c0 .55-.45 1-1 1s-1-.45-1-1v-3H8V5h11v14zM9 7h6v2H9zm7 0h2v2h-2zM9 10h6v2H9zm7 0h2v2h-2z"/></svg>
            <div>
                <h1><?= $escapar($data['titulo_pagina']) ?></h1>
            </div>
<?php if (($identidad['accion'] ?? '') !== '') { ?>
            <strong class="identidad-documento__accion"><?= $escapar($identidad['accion']) ?></strong>
<?php } ?>
<?php if ($numero !== null) { ?>
            <div v-if="<?= $escapar($numero['listo'] ?? $identidad['listo']) ?>" class="encabezado-acto">
                <span class="campo-navegacion">
                    <?= $flecha('anterior', '&lt;') ?>
<?php if (isset($numero['modelo'])) { ?>
                    <input type="text" class="encabezado-acto__id" v-model="<?= $escapar($numero['modelo']) ?>" inputmode="numeric" aria-label="Número" title="Escriba otro número y pulse Enter para abrirlo" @change="<?= $escapar($numero['alEscribir']) ?>">
<?php } else { ?>
                    <span class="encabezado-acto__id">{{ <?= $escapar($numero['texto']) ?> }}</span>
<?php } ?>
                    <?= $flecha('siguiente', '&gt;') ?>
                </span>
            </div>
<?php } ?>
        </div>
<?php if (isset($identidad['estado'])) { ?>
        <dl v-if="<?= $escapar($identidad['listo']) ?>" class="identidad-documento__datos">
            <div><dt>Estado</dt><dd :class="<?= $escapar('String('.$identidad['estado']['clase'].").replace('badge-', 'text-')") ?>">{{ <?= $escapar($identidad['estado']['texto']) ?> }}</dd></div>
<?php foreach ($identidad['datos'] ?? [] as $rotulo => $valor) { ?>
            <div><dt><?= $escapar($rotulo) ?></dt><dd>{{ <?= $escapar($valor) ?> }}</dd></div>
<?php } ?>
        </dl>
<?php } ?>
    </header>
