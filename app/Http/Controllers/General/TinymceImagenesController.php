<?php
namespace App\Http\Controllers\General;

use App\Http\Controllers\Controller;

    /**
     * RETIRED: uploaded the images of the old help editor (Ayuda), whose
     * articles are now written in ideal-10.com's panel (Financiero › Ayuda)
     * and read through App\Help\HelpCenter. Nothing calls it anymore; the
     * images it already uploaded are kept.
     */
    class TinymceImagenesController extends Controller{
        public function __construct(){
            if (session_status() === PHP_SESSION_NONE) {
                session_start();
            }
            parent::__construct();
        }
        /**
         * Stores an image pasted or uploaded in TinyMCE in the tinymce image
         * folder of the tenant's uploads and answers the file.php link
         * TinyMCE inserts in the edited HTML.
         */
        public function upload(){
            if (!\App\Storage\FileServer::isLoggedIn($_SESSION ?? [])) {
                header("HTTP/1.1 403 Forbidden");
                return;
            }
            $temp = current($_FILES);
            $name = "ayuda_".bin2hex(random_bytes(6)).".jpg";

            try {
                $path = \App\Storage::uploads()->storeUpload(is_array($temp) ? $temp : [], 'assets/img/tinymce/', $name);
                echo json_encode(['location' => \App\Storage::uploads()->url($path)]);
            } catch (\App\Storage\StorageException) {
                header("HTTP/1.1 400 Upload failed.");
                return;
            }
        }
    }
?>