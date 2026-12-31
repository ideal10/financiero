<?php
require_once __DIR__.'/vendor/autoload.php';
App\Http\LoginRequired::check();


$listapension = unserialize($_POST['lista_pension']);
echo $listapension[0];

?>

