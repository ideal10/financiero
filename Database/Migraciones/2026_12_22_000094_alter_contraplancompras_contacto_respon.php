<?php
/** @var Mysql $con */
/*
 * The official procurement plan format has the responsible's name, position,
 * phone and e-mail in one cell, which the 80 characters of the column cut.
 * down() does not shorten it back: it would cut what was saved since.
 */
return new class($con) extends Migration {
    public function up(){
        $this->con->update("ALTER TABLE contraplancompras MODIFY contacto_respon VARCHAR(255) NOT NULL", []);
    }

    public function down(){
    }
};
?>
