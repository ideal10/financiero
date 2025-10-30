<?php
    $strClases = "d-flex justify-end gap-2 flex-wrap";
    $validar = false;
    if(isset($data['clases'])){
        $validar = $data['validar'];
        $strClases = $data['clases'];
    }
?>
<div class="<?=$strClases?>">
    <?php foreach ($_SESSION['navegacion'] as $modulo) { 
        if($modulo['r']){
            if($validar == 1 ){
                if($modulo['id'] != $_SESSION['modulo']['id']){
            
    ?>
        <a href="<?=URL."/principal/modulo/".$modulo['ruta']?>" class="card position-relative">
            <img src="<?=media()."/img/".$modulo['img']?>" alt="<?=$modulo['nombre']?>" >
            <div class="card-body text-center">
                <div class="card-description">
                    <div>
                        <h2><?=$modulo['nombre']?></h2>
                    </div>
                    <div class="card-cta">
                        <p class="mb-4"><?=$modulo['descripcion']?></p>
                        <button type="button" class="btn btn-primary">Entrar</button>
                    </div>
                </div>
            </div>
        </a>
    <?php  } }else{ ?>
        <a href="<?=URL."/principal/modulo/".$modulo['ruta']?>" class="card position-relative">
            <img src="<?=media()."/img/".$modulo['img']?>" alt="<?=$modulo['nombre']?>" >
            <div class="card-body text-center">
                <div class="card-description">
                    <div>
                        <h2><?=$modulo['nombre']?></h2>
                    </div>
                    <div class="card-cta">
                        <p class="mb-4"><?=$modulo['descripcion']?></p>
                        <button type="button" class="btn btn-primary">Entrar</button>
                    </div>
                </div>
            </div>
        </a>
    <?php } } }?>
</div>