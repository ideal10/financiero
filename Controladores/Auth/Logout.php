<?php
    class Logout{
        public function __construct(){
            if (session_status() === PHP_SESSION_NONE) {
                session_start();
            }
            session_unset();
            session_destroy();
            header('location: '.URL."/auth/login");
            die();
        }
    }
?>