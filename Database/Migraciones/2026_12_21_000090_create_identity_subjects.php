<?php
/** @var Mysql $con */
/*
 * Qué usuario local (`usuarios.id_usu`) es cada cuenta central de AMS
 * (`sub` del ID token, el ULID de la cuenta). Se llena la primera vez que
 * alguien ingresa por AMS con IDENTITY_MODE=idp (App\Identity\Oidc\OidcSignIn).
 * En modo `legacy` no se usa. Ver docs/identity.md.
 */
return new class($con) extends Migration {
    public function up(){
        $this->con->update("
            CREATE TABLE IF NOT EXISTS identity_subjects (
                sub VARCHAR(26) NOT NULL PRIMARY KEY,
                usuario_id INT NOT NULL,
                vinculado DATETIME NOT NULL,
                UNIQUE KEY identity_subjects_usuario_id_unique (usuario_id)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
        ", []);
    }

    public function down(){
        $this->con->update("DROP TABLE IF EXISTS identity_subjects", []);
    }
};
?>
