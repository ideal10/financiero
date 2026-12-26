<?php
/**
 * Lo que los dos seguimientos al PDT leen al abrir (seguimiento_pdt_comun.js).
 *
 * @var array<string, mixed> $data  planes: MetasPlanQuery::planes(); radiografia: URL base, vacía sin permiso
 * @var \Closure(string): string $html
 */
?>
    <input type="hidden" ref="planes" value="<?= $html((string) json_encode($data['planes'], JSON_UNESCAPED_UNICODE)) ?>">
    <input type="hidden" ref="radiografia" value="<?= $html($data['radiografia']) ?>">
