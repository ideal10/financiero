<?php
/**
 * Oculta las opciones sin llave que abrían las páginas eliminadas de
 * solicitud y expedición de certificados del PAA
 * (App\Navigation\RetiredOptions). Las reemplazan "Solicitudes" y "Aprobar
 * solicitudes", que no reciben sus permisos: quién solicita y quién aprueba
 * se decide al dar los permisos de cada una.
 *
 * Ejecutarla otra vez no cambia nada.
 *
 * @var Mysql $con
 */
return new class($con) extends Migration {
    /** Página eliminada (sin .php) => null: solo se oculta. */
    private const REPLACEMENTS = [
        'plan-solicitudCertificadoPAA' => null,
        'plan-buscaCertificadoPAA' => null,
        'contra-expedirpaa' => null,
    ];

    public function up(){
        (new \App\Navigation\RetiredOptions($this->con))->retire(self::REPLACEMENTS);
    }

    public function down(){}
};
