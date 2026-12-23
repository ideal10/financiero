<?php

require_once __DIR__ . '/SchemaHelper.php';

abstract class Migration
{
    /**
     * @var Mysql
     */
    protected $con;

    /**
     * @var SchemaHelper|null
     */
    protected $schema;

    public function __construct(Mysql $con, ?SchemaHelper $schema = null)
    {
        $this->con = $con;
        if ($schema !== null) {
            $this->schema = $schema;
        } elseif (method_exists($con, 'getPdo') && $con->getPdo() instanceof PDO) {
            $this->schema = $con->getSchemaHelper();
        }
    }

    public function setSchema(SchemaHelper $schema): void
    {
        $this->schema = $schema;
    }

    /**
     * Sobrescribir retornando true únicamente en migraciones puramente DML (INSERT/UPDATE/DELETE).
     * En DDL sobre MySQL/MariaDB debe permanecer false para evitar conflictos por commit implícito.
     */
    public function usesTransaction(): bool
    {
        return false;
    }

    /**
     * Tablas requeridas antes de ejecutar up().
     *
     * @return string[]
     */
    public function requiresTables(): array
    {
        return [];
    }

    /**
     * Ejecuta los cambios de la migración (crear/alterar tablas, insert, etc.).
     *
     * @return void
     */
    abstract public function up();

    /**
     * Revierte los cambios de la migración.
     *
     * @return void
     */
    abstract public function down();
}
