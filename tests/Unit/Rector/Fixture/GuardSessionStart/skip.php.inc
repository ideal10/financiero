<?php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
if (session_status() == PHP_SESSION_NONE) { session_start(); }
if (!session_id()) {
    session_start();
}
if (!session_start()) {
    die('sin sesion');
}
$ok = session_start();

?>
