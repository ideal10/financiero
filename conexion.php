<?php
ini_set('display_errors', 1);
ini_set('display_starup_error', 1);

require_once('vendor/autoload.php');

use Illuminate\Database\Capsule\Manager as Capsule;

// These were previously read from a committed `.env` file (now repurposed for
// AMS bridge config, see ams-configure/.env.example) — hardcoded here as
// fallbacks to keep this connection behaving exactly like it used to.
$capsule = new Capsule;

$capsule->addConnection([
  'driver'    => 'mysql',
  'host'      => '127.0.0.1:33065',
  'database'  => 'sp12deoctubre',
  'username'  => 'spid',
  'password'  => 'spidsoftware',
  'charset'   => 'utf8',
  'collation' => 'utf8_unicode_ci',
  'prefix'    => '',
]);
$capsule->setAsGlobal();
$capsule->bootEloquent();

