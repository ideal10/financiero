<?php
/**
 * Elimina de Planeación > Procesos, con sus permisos y favoritos
 * (App\Navigation\RetiredOptions::delete):
 *
 * - "Expedir Certificado BPIM" y "Radicación de Proyectos", que ya no se usan:
 *   el proyecto se registra en el banco de proyectos y se certifica en Ciclo
 *   de proyecto.
 * - "Plan anual de adquisiciones", una opción antigua sin llave cuya página ya
 *   no existe. La de Almacén > Movimientos es otra y no se toca.
 *
 * No se puede deshacer. Ejecutarla otra vez no cambia nada.
 *
 * @var Mysql $con
 */
return new class($con) extends Migration {
    private const OPTIONS = [
        ['llave' => 'opciones.legacy.261'],
        ['llave' => 'opciones.legacy.285'],
        // En una base que no ha sincronizado el menú todavía no tienen llave.
        ['path' => 'plan-expedirbppim'],
        ['path' => 'plan-bancoproyctos'],
        ['path' => 'plan-planAnualCompras'],
    ];

    /** Solo datos: los permisos y las opciones se borran juntos. */
    public function usesTransaction(): bool{
        return true;
    }

    public function up(){
        (new \App\Navigation\RetiredOptions($this->con))->delete(self::OPTIONS);
    }

    public function down(){}
};
