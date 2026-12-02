<?php 
    headerAdmin($data); 
    $arrPublicacion = $data['publicaciones'] ?? [];
    $arrTareas = $data['tareas'] ?? [];
    $totalTareas = is_array($arrTareas) ? count($arrTareas) : 0;
    $arrEventos = $data['eventos'] ?? [];
    $totalEventos = count($arrEventos);
    $tiposEvento = $data['tiposEvento'] ?? [];
    $prioridadesEvento = $data['prioridadesEvento'] ?? [];
	$totalPublicacion = is_array($arrPublicacion) ? count($arrPublicacion) : 0;
    $niveles = 2;
    $cantidadModulos = 7;
    $modulos = $_SESSION['navegacion'] ?? [];
    $totalModulos = is_array($modulos) ? count($modulos) : 0;
    $indiceModulo = 0;
?>
<div class="home ms-3 me-3 mb-3 d-flex flex-column justify-between">
    <div class="home-modules">
        <?php for ($i=1; $i <= $niveles ; $i++) { ?>
        <div class="home-modules-row d-flex justify-between">
            <?php for ($j=1; $j <=  $cantidadModulos ; $j++) { 
                if(isset($modulos[$indiceModulo])){
                    $modulo = $modulos[$indiceModulo];
                    if($modulo['r']){
            ?>
                <a href="<?=$modulo['full_ruta']?>" class="card position-relative m-3" title="<?=\App\Html::escape($modulo['descripcion'])?>">
                    <img class="img-cover" src="<?=htmlspecialchars(\App\Storage::uploads()->urlIfExists("assets/img/".$modulo['img']) ?? media()."/img/".$modulo['img'])?>" alt="<?=$modulo['nombre']?>" >
                    <div class="card-body text-center">
                        <div class="card-description">
                            <div>
                                <h2><?=$modulo['nombre']?></h2>
                            </div>
                            <div class="card-cta">
                                <div class="card-text"><p class="mb-4"><?=$modulo['descripcion']?></p></div>
                                <button type="button" class="btn btn-primary">Entrar</button>
                            </div>
                        </div>
                    </div>
                </a>
            <?php  }else{ ?>
                <div class="card position-relative m-3" title="<?=\App\Html::escape($modulo['descripcion'])?>">
                    <img class="img-cover img-disabled" src="<?=htmlspecialchars(\App\Storage::uploads()->urlIfExists("assets/img/".$modulo['img']) ?? media()."/img/".$modulo['img'])?>" alt="<?=$modulo['nombre']?>" >
                    <div class="card-body text-center">
                        <div class="card-description disabled">
                            <div>
                                <h2><?=$modulo['nombre']?></h2>
                            </div>
                            <div class="card-cta">
                                <div class="card-text"><p class="mb-4"><?=$modulo['descripcion']?></p></div>
                            </div>
                        </div>
                    </div>
                </div>
            <?php  } } $indiceModulo++;}?>
        </div>
        <?php }?>
    </div>

    <div class="info-content d-flex gap-4 justify-between border-radius m-3 mb-0 bg-white">
        <div class="w-100">
            <div class="d-flex align-items-center justify-between cursor-pointer mb-1" >
                <div class="d-flex gap-1 align-items-center">
                    <span class="me-1 fs-3">Tareas</span>
                    <svg xmlns="http://www.w3.org/2000/svg" height="22px" viewBox="0 -960 960 960" fill="#000"><path d="M655-200 513-342l56-56 85 85 170-170 56 57-225 226Zm0-320L513-662l56-56 85 85 170-170 56 57-225 226ZM80-280v-80h360v80H80Zm0-320v-80h360v80H80Z"/></svg>
                    <span class="ms-1 fs-3">(<span class="<?=$activeTareas ?? ''?>"><?=$totalTareas?></span>)</span>
                </div>
                <button type="button" class="btn btn-primary" onclick="mypop=window.open('<?=URL?>/plan-actareasbusca.php','','');mypop.focus()">Crear +</button>
            </div>
            <div class="border border-radius overflow-hidden relative" style="height:7rem;">
                <ul class="marquee" >
                    <?php for ($i=0; $i < $totalTareas ; $i++) {
                        $url="plan-actareasresponder.php?idradicado=".$arrTareas[$i]['codradicacion']."&idresponsable=".
                        $arrTareas[$i]['codigo']."&tipoe=".$arrTareas[$i]['estado']."&tiporad=".$arrTareas[$i]['tipot']
                    ?>
                    <li><a href="<?=$url?>" class="fs-3 fw-normal" target="_blank"><?=$arrTareas[$i]['fecha']." - ". $arrTareas[$i]['tarea']?></a></li>
                    <?php } ?>
                </ul>
            </div>
        </div>
        <div class="w-100">
            <div class="d-flex align-items-center justify-between cursor-pointer mb-1" >
                <div class="d-flex gap-1 align-items-center">
                    <span class="me-1 fs-3">Agenda</span>
                    <svg class="fill-black group-hover:fill-white w-5 h-5" xmlns="http://www.w3.org/2000/svg" height="22px" viewBox="0 -960 960 960">
                        <path d="M560-564v-68q33-14 67.5-21t72.5-7q26 0 51 4t49 10v64q-24-9-48.5-13.5T700-600q-38 0-73 9.5T560-564Zm0 220v-68q33-14 67.5-21t72.5-7q26 0 51 4t49 10v64q-24-9-48.5-13.5T700-380q-38 0-73 9t-67 27Zm0-110v-68q33-14 67.5-21t72.5-7q26 0 51 4t49 10v64q-24-9-48.5-13.5T700-490q-38 0-73 9.5T560-454ZM260-320q47 0 91.5 10.5T440-278v-394q-41-24-87-36t-93-12q-36 0-71.5 7T120-692v396q35-12 69.5-18t70.5-6Zm260 42q44-21 88.5-31.5T700-320q36 0 70.5 6t69.5 18v-396q-33-14-68.5-21t-71.5-7q-47 0-93 12t-87 36v394Zm-40 118q-48-38-104-59t-116-21q-42 0-82.5 11T100-198q-21 11-40.5-1T40-234v-482q0-11 5.5-21T62-752q46-24 96-36t102-12q58 0 113.5 15T480-740q51-30 106.5-45T700-800q52 0 102 12t96 36q11 5 16.5 15t5.5 21v482q0 23-19.5 35t-40.5 1q-37-20-77.5-31T700-240q-60 0-116 21t-104 59ZM280-494Z">
                        </path>
                    </svg>
                    <span class="ms-1 fs-3">(<?=$totalEventos?>)</span>
                </div>
                <button type="button" class="btn btn-primary" onclick="mypop=window.open('<?=URL?>/plan-agenda.php','','');mypop.focus()">Crear +</button>
            </div>
            <div class="border border-radius overflow-hidden relative" style="height:7rem;">
                <ul class="marquee" >
                    <?php foreach ($arrEventos as $evento) {
                        $texto = date('d/m/Y', strtotime($evento->date)).' '.\App\Planning\Agenda\AgendaFormat::twelveHour($evento->startTime)
                            .' - '.($tiposEvento[$evento->typeCode]->label ?? 'Evento').' - '.$evento->description;
                    ?>
                    <li class="d-flex align-items-center gap-2">
                        <span style="width:8px;height:8px;border-radius:50%;flex-shrink:0;background:<?=\App\Html::escape($prioridadesEvento[$evento->priorityCode]->color ?? '')?>"></span>
                        <a href="<?=URL?>/plan-agenda.php?fecha=<?=urlencode($evento->date)?>" class="fs-3 fw-normal" target="_blank"><?=\App\Html::escape($texto)?></a>
                    </li>
                    <?php } ?>
                </ul>
            </div>
        </div>
        <div class="w-100" >
            <div class="d-flex align-items-center justify-between cursor-pointer mb-1">
                <div class="d-flex gap-1 align-items-center">
                    <span class="fs-3">Publicaciones</span>
                        <svg xmlns="http://www.w3.org/2000/svg" height="20px" viewBox="0 -960 960 960" fill="#000"><path d="M120-120v-720h720v720H120Zm600-160H240v60h480v-60Zm-480-60h480v-60H240v60Zm0-140h480v-240H240v240Zm0 200v60-60Zm0-60v-60 60Zm0-140v-240 240Zm0 80v-80 80Zm0 120v-60 60Z"/></svg>
                    <span class="fs-3">(<span class="<?=$activePublicacion ?? ''?>"><?=$totalPublicacion?></span>)</span>
                </div>
                <button type="button" class="btn btn-primary" onclick="mypop=window.open('<?=URL?>/mipg-historial_publicaciones.php','','');mypop.focus()">Crear +</button>
            </div>
            <div class="border border-radius overflow-hidden relative" style="height:7rem;">
                <ul class="marquee" >
                    <?php
                        foreach ($arrPublicacion as $publicacion) {
                            $titulo = ucfirst(strtolower($publicacion['titulos']));
                            $fecha = $publicacion['fecha_inicio'];
                            $fecha = !empty($fecha) && ($legacyDate = date_create($fecha)) instanceof \DateTimeInterface ? date_format($legacyDate,"d/m/Y") : "";
                            $imgTag = $publicacion['imgnombre']
                                ? '<img height="50" class="img-cover" src="'.htmlspecialchars(App\Storage::uploads()->url("informacion/imagenes/".basename((string) $publicacion['imgnombre']))).'">'
                                : '';
                            $html='
                            <li class="d-flex align-items-center gap-2">
                                '.$imgTag.'
                                <a href="#" class="fs-3 fw-normal" @click="loadContentIntoModal('."'".$publicacion['indices']."'".')">'.$fecha." - ". $titulo.'</a>
                            </li>';
                            echo $html;
                        }
                    ?>
                </ul>
            </div>
        </div>
    </div>
</div>
<div id="website" @click="window.open('https://ideal-10.com/enlaces_de_interes', '_blank');">
    <svg fill="#000000" height="800px" width="800px" version="1.1" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 249.84 249.84" xmlns:xlink="http://www.w3.org/1999/xlink" enable-background="new 0 0 249.84 249.84">
        <path d="m248.714,152.802c-2.258-8.425-7.66-15.466-15.218-19.829-0.972-0.56-1.985-1.077-2.963-1.514-9.563-4.359-24.283-6.479-45.004-6.479-15.936,0-32.185,1.282-44.013,2.496 14.681-20.208 38.876-56.522 41.043-79.073 0.116-1.125 0.176-2.263 0.176-3.384 0-18.004-14.647-32.652-32.652-32.652-10.107,0-19.157,4.617-25.151,11.853-5.994-7.235-15.045-11.853-25.152-11.853-18.004,0-32.651,14.648-32.651,32.652 0,1.127 0.059,2.266 0.169,3.329 2.171,22.591 26.359,58.915 41.036,79.125-11.841-1.218-28.113-2.504-44.064-2.504-20.699,0-35.406,2.118-44.908,6.45-1.021,0.456-2.035,0.974-3.021,1.543-7.553,4.361-12.955,11.402-15.213,19.827-2.257,8.424-1.098,17.223 3.263,24.775 4.89,8.47 13.333,14.242 22.818,15.865-0.352,0.954-0.663,1.929-0.929,2.923-2.258,8.424-1.099,17.224 3.262,24.776 5.815,10.072 16.659,16.329 28.3,16.329 5.703,0 11.342-1.514 16.307-4.381 0.979-0.566 1.936-1.186 2.795-1.809 18.463-13.165 37.81-52.219 47.98-75.042 10.167,22.826 29.502,61.883 47.934,75.026 0.914,0.661 1.872,1.281 2.842,1.84 4.962,2.865 10.599,4.379 16.303,4.379 11.641,0 22.484-6.257 28.3-16.329 5.052-8.75 5.581-18.89 2.315-27.697 9.491-1.618 17.943-7.392 22.837-15.868 4.358-7.55 5.516-16.349 3.259-24.774zm-166.586-107.782c1.42109e-14-9.733 7.918-17.652 17.651-17.652s17.652,7.919 17.652,17.652c0,4.142 3.357,7.5 7.5,7.5 4.143,0 7.5-3.358 7.5-7.5 0-9.733 7.918-17.652 17.651-17.652s17.652,7.919 17.652,17.652c0,0.606-0.032,1.225-0.102,1.894-1.87,19.457-27.639,57.558-42.71,77.771-15.066-20.208-40.825-58.304-42.701-77.827-0.061-0.607-0.093-1.225-0.093-1.838zm-13.941,174.069c-0.49,0.355-1.011,0.693-1.543,1-2.684,1.55-5.729,2.37-8.804,2.37-6.299,0-12.165-3.383-15.31-8.829-2.357-4.083-2.983-8.84-1.764-13.394 1.221-4.554 4.142-8.361 8.225-10.718 2.406-1.389 3.752-3.911 3.751-6.504 0-1.271-0.324-2.561-1.006-3.741-2.07-3.588-6.656-4.816-10.245-2.745-2.684,1.549-5.728,2.369-8.802,2.369-6.3,0-12.166-3.384-15.31-8.831-4.866-8.429-1.969-19.246 6.456-24.11 0.538-0.31 1.091-0.592 1.695-0.863 5.126-2.337 16.007-5.123 38.738-5.123 18.813,0 38.581,1.927 49.955,3.252-9.976,23.161-30.087,64.495-46.036,75.867zm164.275-49.01c-3.145,5.447-9.01,8.83-15.308,8.83 0,0-0.001,0-0.002,0-3.074-0.001-6.118-0.82-8.802-2.37-3.59-2.072-8.175-0.843-10.246,2.744-0.682,1.181-1.006,2.469-1.006,3.741-0.001,2.593 1.344,5.115 3.75,6.504 8.429,4.868 11.327,15.686 6.461,24.115-3.145,5.446-9.011,8.829-15.309,8.829-3.074,0-6.118-0.819-8.807-2.372-0.528-0.305-1.049-0.641-1.587-1.031-15.909-11.344-36.011-52.683-45.983-75.846 11.363-1.322 31.104-3.243 49.906-3.243 22.759,0 33.651,2.788 38.831,5.149 0.561,0.251 1.114,0.533 1.64,0.837 4.084,2.357 7.005,6.163 8.225,10.718 1.22,4.555 0.594,9.312-1.763,13.395z"/>
    </svg>
</div>

<!-- MODALES -->
<div v-show="isModalNoticia" class="modal" v-cloak>
    <div class="modal-dialog modal-xl">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">{{objNoticia.titulos}}</h5>
                <button type="button" @click="isModalNoticia=false;" class="btn btn-close"><div></div><div></div></button>
            </div>
            <div class="modal-body">
                <div class="d-flex">
                    <div ref="noticiaDescripcion"></div>
                    <img height= "200" class="img-cover" :src="objNoticia.imgnombre">
                </div>
                <a v-if="objNoticia.link != ''" :href="objNoticia.link" target="_blank" class="btn btn-primary mt-3">Enlace</a>
            </div>
        </div>
    </div>
</div>
<?php footerAdmin($data); ?>
