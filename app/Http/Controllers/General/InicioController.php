<?php

namespace App\Http\Controllers\General;

use App\Http\Controllers\Controller;
use Mysql;
use Navegacion;

class InicioController extends Controller
{
    public function __construct()
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        parent::__construct();
        if (!isset($_SESSION['login'])) {
            header("location: ".URL);
            die();
        }
    }

    public function inicio()
    {
        if (isset($_SESSION['login'])) {
            /* Rebuild the navigation when it is missing or its module links
               do not start at the app root: before getPermisos() used the
               app root, a controller in a subfolder could rebuild them under
               its own folder and leave every module link broken. */
            $navegacion = $_SESSION['navegacion'] ?? [];
            /* Module covers under their retired .png names (a DB not synced
               since the .webp icons, or a session started before it was):
               sync the menus as the login does, once per session, and
               rebuild the navigation from them. */
            if (\App\Navigation\ModuleImages::hasRetired($navegacion) && empty($_SESSION['module_images_synced'])) {
                $_SESSION['module_images_synced'] = true;
                require_once BASE_URL.'/Librerias/services/Navegacion/Navegacion.php';
                (new Navegacion(new Mysql()))->update();
                $navegacion = [];
            }
            $primerModulo = is_array($navegacion) ? (array_first($navegacion) ?? []) : [];
            if (empty($navegacion) || !str_starts_with((string) ($primerModulo['full_ruta'] ?? ''), URL."/principal/modulo/")) {
                getPermisos();
            }
            unset($_SESSION['modulo']);
            unset($_SESSION['permisos']['modulo'], $_SESSION['permisos']['ruta_modulo']);
            $data['botones'] = [
                "ventana" => ["mostrar" => true,"url" => URL."/inicio"],
            ];
            $data['modules'] = $this->homeModules()->cards($_SESSION['navegacion'] ?? []);
            $connection = \App\Database::connection();
            $feed = new \App\Home\HomeFeedRepository($connection);
            $data['tasks'] = $feed->pendingTasks((string) ($_SESSION['cedulausu'] ?? ''), (int) date('Y'));
            /* The general publications (ideal-10.com) and the entity's own;
               the urgent ones are announced right after logging in, once
               per session, until the user acknowledges them. */
            $data['publications'] = \App\Home\Publications\HomePublications::forCurrentTenant()->active($_SESSION, date('Y-m-d'), time());
            $data['announcements'] = \App\Home\Publications\PublicationFeed::toAnnounce($data['publications'], $_SESSION, $this->acknowledgedPublications($connection));
            $data['canCreatePublication'] = (bool) (($_SESSION['opciones_permisos']['mipg/procesos/publicaciones/buscar']['w'] ?? false));
            $data['canCreateTask'] = (bool) ($_SESSION['opciones_permisos']['mipg/procesos/tareas/buscar']['w'] ?? false);
            $agendaCatalog = new \Modules\Planeacion\Agenda\AgendaCatalog($connection);
            $data['eventos'] = $this->upcomingEvents($connection);
            $data['tiposEvento'] = $agendaCatalog->eventTypes();
            $data['prioridadesEvento'] = $agendaCatalog->priorities();
            $data['js'] = "inicio.js";
            $data['menu'] = false;
            $data['nav'] = true;
            $data['cloak'] = false;
            $this->view->getView($this, "inicio", $data);
        } else {
            header("location: ".URL."/principal/inicio");
            die();
        }
    }

    /**
     * The cover page of a module (principal/modulo/{slug}): its image,
     * name and description. It also leaves the module in the session,
     * where the sidebar and the toolbar of its screens read it.
     *
     * @param  string  $slug  the module's path, e.g. contabilidad
     */
    public function modulo(string $slug = '')
    {
        getPermisos();
        $module = \App\Home\HomeModules::find($_SESSION['navegacion'] ?? [], strClean((string) $slug));
        if ($module === null) {
            header("location: ".URL."/principal/inicio");
            die();
        }

        $_SESSION['permisos']['modulo'] = $module['id'];
        $_SESSION['permisos']['ruta_modulo'] = $module['full_ruta'] ?? URL."/principal/modulo/".$module['ruta'];
        $_SESSION['modulo'] = $module;

        $data['botones'] = [
            "ventana" => ["mostrar" => true,"url" => URL."/inicio"],
            "duplicar_ventana" => ["mostrar" => true,"url" => URL."/principal/modulo/".$module['ruta']],
        ];
        $data['cover'] = $this->homeModules()->card($module);
        /* Nothing on the page is rendered by Vue: it paints with the header. */
        $data['cloak'] = false;
        $this->view->getView($this, "modulo", $data);
    }

    public function atajo()
    {
        if (isset($_SESSION['login'])) {
            if ($_POST) {
                if (!empty($_POST['shortcut'])) {

                    $strComando = strtoupper(strClean($_POST['shortcut']));
                    $arrOpciones = $_SESSION['opciones'];
                    $arrOpcion = array_first(is_array($arrOpciones) ? array_filter($arrOpciones, fn ($e) => $strComando == $e['comando']) : []);

                    if (!(!empty($arrOpcion) && $arrOpcion['r'])) {
                        $arrResponse = ["login" => $_SESSION['login'],"status" => false,"msg" => "Ruta no encontrada"];
                    } else {
                        $arrResponse = ["login" => $_SESSION['login'],"status" => true,"route" => $arrOpcion['url']];
                    }
                    echo json_encode($arrResponse, JSON_UNESCAPED_UNICODE);
                }
            }
        }
        die();
    }

    public function opciones()
    {
        if (isset($_SESSION['login'])) {
            $opciones = [];
            foreach ($_SESSION["opciones"] ?? [] as $opcion) {
                $opciones[] = [
                    "nombre" => $opcion["nom_opcion"],
                    "ruta" => $opcion["url"]
                ];
            }
            $arrResponse = array("status" => true,"opciones" => $opciones);
            echo json_encode($arrResponse, JSON_UNESCAPED_UNICODE);
        }
        die();
    }

    public function validarPermisos()
    {
        $url = $_SERVER['HTTP_REFERER'];
        $flag = $_SESSION['url_permisos'][$url]['r'];
        echo json_encode($flag, JSON_UNESCAPED_UNICODE);
    }

    /**
     * Pins (favorite=1) or unpins (favorite=0) a menu option on the home
     * page and answers with the favourites it shows now. Only options the
     * user may open can be pinned, up to FavoriteOptions::LIMIT.
     */
    public function favorito()
    {
        header('Content-Type: application/json; charset=utf-8');
        $optionId = (int) ($_POST['optionId'] ?? 0);
        $pin = ($_POST['favorite'] ?? '') === '1';
        $visible = \App\Home\OptionSearch::visible($_SESSION['opciones'] ?? [], $_SESSION['navegacion'] ?? []);
        if (empty($_SESSION['login']) || $_SERVER['REQUEST_METHOD'] !== 'POST' || !in_array($optionId, array_column($visible, 'id'), true)) {
            echo json_encode(["status" => false,"msg" => "Opción no disponible"], JSON_UNESCAPED_UNICODE);
            die();
        }
        $favorites = new \App\Home\FavoriteOptionRepository(\App\Database::connection());
        $userId = (int) $_SESSION['id'];
        $pinned = $favorites->forUser($userId);
        if ($pin && !in_array($optionId, $pinned, true) && !\App\Home\FavoriteOptions::hasRoomFor($pinned, $visible)) {
            echo json_encode(["status" => false,"msg" => "Puede fijar hasta ".\App\Home\FavoriteOptions::LIMIT." favoritos. Quite uno para agregar otro."], JSON_UNESCAPED_UNICODE);
            die();
        }
        $pin ? $favorites->add($userId, $optionId) : $favorites->remove($userId, $optionId);
        $pinned = $favorites->forUser($userId);
        \App\Home\PinnedOptionCache::replace($_SESSION, $pinned);
        echo json_encode(["status" => true,"favorites" => \App\Home\FavoriteOptions::shown($pinned, $visible)], JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
        die();
    }

    /**
     * Notes the urgent publications the user acknowledged ("Entendido")
     * in the home page's announcement, so it does not show them again.
     * Posted keys: keys[] = Publication::key().
     */
    public function entendido()
    {
        header('Content-Type: application/json; charset=utf-8');
        $keys = array_values(array_filter((array) ($_POST['keys'] ?? []), 'is_string'));
        if (empty($_SESSION['login']) || $_SERVER['REQUEST_METHOD'] !== 'POST' || $keys === []) {
            echo json_encode(["status" => false], JSON_UNESCAPED_UNICODE);
            die();
        }
        (new \App\Home\Publications\AcknowledgedPublicationRepository(\App\Database::connection()))->acknowledge((int) $_SESSION['id'], array_slice($keys, 0, 50));
        echo json_encode(["status" => true], JSON_UNESCAPED_UNICODE);
        die();
    }

    /**
     * The keys of the urgent publications the user acknowledged; none
     * when the table is not migrated yet.
     *
     * @return list<string>
     */
    private function acknowledgedPublications(\Illuminate\Database\Connection $connection): array
    {
        try {
            return (new \App\Home\Publications\AcknowledgedPublicationRepository($connection))->keysFor((int) ($_SESSION['id'] ?? 0));
        } catch (\Illuminate\Database\QueryException $e) {
            error_log('Acknowledged publications unavailable: '.$e->getMessage());
            return [];
        }
    }

    /**
     * The module cards, with each cover from the tenant's uploads or,
     * when it has none, from the bundled images.
     */
    private function homeModules(): \App\Home\HomeModules
    {
        return new \App\Home\HomeModules(
            static fn (string $file): string => \App\Storage::uploads()->urlIfExists("assets/img/".$file) ?? media()."/img/".$file
        );
    }

    /** RETIRED: the legacy publications (infor_interes) are no longer shown; the home page reads App\Home\Publications. */
    public function getPublicacion()
    {
        if ($_POST) {
            $id = intval($_POST['id']);
            $request = $this->model->selectPublicacion($id);
            echo json_encode($request, JSON_UNESCAPED_UNICODE);
        }
        die();
    }

    /**
     * The next events of the user's agenda. The migrations run at login, so
     * a session opened before an update can meet the agenda without its new
     * columns: the home page then shows no events instead of failing.
     *
     * @return list<\Modules\Planeacion\Agenda\Evento>
     */
    private function upcomingEvents(\Illuminate\Database\Connection $connection): array
    {
        try {
            $now = new \DateTimeImmutable('now', new \DateTimeZone(\Modules\Planeacion\Agenda\AgendaTime::TIME_ZONE));

            return (new \Modules\Planeacion\Agenda\EventoRepository($connection))->upcoming((string) ($_SESSION['cedulausu'] ?? ''), $now);
        } catch (\Illuminate\Database\QueryException $e) {
            error_log('Home agenda: '.$e->getMessage());

            return [];
        }
    }
}
