<?php
    
    class TinymceImagenes extends Controllers{
        public function __construct(){
            if (session_status() === PHP_SESSION_NONE) { session_start(); }
            parent::__construct();
        }
        public function upload(){
            $imageFolder ='assets/img/tinymce/'; 
            $name= "ayuda_".bin2hex(random_bytes(6)).".jpg";
            $filetowrite = $imageFolder.$name; 
            reset ($_FILES); 
            $temp = current($_FILES); 
            $name= "ayuda_".bin2hex(random_bytes(6)).".jpg";
            // Accept upload if there was no origin, or if it is an accepted origin 
            $filetowrite = $imageFolder.$name; 

            if(!is_dir($imageFolder)){
                mkdir($imageFolder,0755,true);
            }

            if(move_uploaded_file($temp['tmp_name'], $filetowrite)){ 
                $protocol = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] == 'on' ? "https://" : "http://"; 
                $baseurl = URL."/".$filetowrite; 
                echo json_encode(array('location' => $baseurl)); 
            }else{ 
                header("HTTP/1.1 400 Upload failed."); 
                return; 
            }
        }
    }
?>