<?php
require 'comun.inc';
session_start();
@session_start();
function sesionPropia()
{
    session_start();
}

?>
-----
<?php
require 'comun.inc';
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
if (session_status() === PHP_SESSION_NONE) {
    @session_start();
}
function sesionPropia()
{
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
}

?>
