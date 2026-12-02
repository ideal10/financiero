<?php

return new class($con) extends Migration {
    public function up(){
        $this->con->update("ALTER TABLE pptorecibocajappto
        ADD COLUMN IF NOT EXISTS fuente VARCHAR(30) NOT NULL",[0]);

        foreach ($tablas as $tabla) {
            $this->con->update("ALTER TABLE {$tabla} CONVERT TO CHARACTER SET latin1", [0]);
        }

        $this->con->insert('INSERT INTO menu (nombre) VALUES ("¿Qué?")', ['x', 'y']);
        $con->delete("DELETE FROM t WHERE nota = 'a?b'", [1]);
        $con->select_all_conParametros('SELECT * FROM t', [1]);
    }
};

?>
-----
<?php

return new class($con) extends Migration {
    public function up(){
        $this->con->update("ALTER TABLE pptorecibocajappto
        ADD COLUMN IF NOT EXISTS fuente VARCHAR(30) NOT NULL",[]);

        foreach ($tablas as $tabla) {
            $this->con->update("ALTER TABLE {$tabla} CONVERT TO CHARACTER SET latin1", []);
        }

        $this->con->insert('INSERT INTO menu (nombre) VALUES ("¿Qué?")', []);
        $con->delete("DELETE FROM t WHERE nota = 'a?b'", []);
        $con->select_all_conParametros('SELECT * FROM t', []);
    }
};

?>
