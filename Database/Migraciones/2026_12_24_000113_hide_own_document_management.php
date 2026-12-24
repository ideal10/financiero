<?php
/**
 * Oculta la Gestión Documental propia, cuyas pantallas se eliminaron: la
 * reemplaza la de AMS. Sus entradas ya no están en Variables.php, así que la
 * sincronización del menú no las apagaría en una base que todavía las muestra.
 *
 * Los permisos y las tablas `gd_*` se conservan. Ejecutarla otra vez no
 * cambia nada.
 *
 * @var Mysql $con
 */
return new class($con) extends Migration {
    private const MENU = 'menus.gestion_documental.1';

    /** La sección de Parametrización y las opciones. */
    private const OPTIONS = [
        'secciones.gestion_documental.1',
        'opciones.legacy.448',
        'opciones.gestion_documental.1',
        'opciones.gestion_documental.2',
        'opciones.gestion_documental.3',
        'opciones.gestion_documental.4',
        'opciones.gestion_documental.5',
        'opciones.gestion_documental.6',
        'opciones.gestion_documental.8',
    ];

    public function up(){
        $this->con->update('UPDATE niveles SET estado = 0 WHERE llave = ?', [self::MENU]);
        foreach (self::OPTIONS as $llave) {
            $this->con->update('UPDATE opciones SET estado = 0 WHERE llave = ?', [$llave]);
        }
    }

    public function down(){}
};
