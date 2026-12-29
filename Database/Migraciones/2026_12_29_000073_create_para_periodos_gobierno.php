<?php
/** @var Mysql $con */
return new class($con) extends Migration {
    public function up()
    {
        $isMysql = $this->schema->dialect()->isMysqlFamily();

        $this->schema->createTableIfNotExists('para_periodos_gobierno', [
            'id' => $isMysql ? 'int(11) NOT NULL AUTO_INCREMENT PRIMARY KEY' : ['type' => 'id'],
            'vigencia_inicial' => $isMysql ? 'year(4) NOT NULL' : ['type' => 'smallint', 'nullable' => false],
            'vigencia_final' => $isMysql ? 'year(4) NOT NULL' : ['type' => 'smallint', 'nullable' => false],
            'estado' => ['type' => 'char', 'length' => 1, 'nullable' => false],
        ], [
            'engine' => 'InnoDB',
            'charset' => 'utf8mb4',
            'collation' => 'utf8mb4_unicode_ci',
        ]);
    }

    public function down()
    {
        $this->schema->dropTableIfExists('para_periodos_gobierno');
    }
};
