<?php
/** @var Mysql $con */
return new class($con) extends Migration {
    public function up()
    {
        $isMysql = $this->schema->dialect()->isMysqlFamily();

        $this->schema->createTableIfNotExists('plan_eje_estrategico', [
            'id' => $isMysql ? 'int(11) NOT NULL AUTO_INCREMENT PRIMARY KEY' : ['type' => 'id'],
            'pdt_id' => ['type' => 'int', 'nullable' => false],
            'nombre' => ['type' => 'string', 'length' => 100, 'nullable' => false],
            'descripcion' => ['type' => 'text', 'nullable' => false],
            'prioridad' => ['type' => 'int', 'nullable' => false],
            'color_representativo' => ['type' => 'string', 'length' => 11, 'nullable' => false],
            'estado' => ['type' => 'char', 'length' => 1, 'nullable' => false],
        ], [
            'engine' => 'InnoDB',
            'charset' => 'utf8mb4',
            'collation' => 'utf8mb4_unicode_ci',
        ]);
    }

    public function down()
    {
        $this->schema->dropTableIfExists('plan_eje_estrategico');
    }
};
