<?php

function save($model, $errores, $opcion)
{
    if (empty($errores)) {
        if ($model->valid() === true) {
            if ($opcion != 1) {
                $arrResponse = ["status" => true, "msg" => 'Datos actualizados.'];
            } else {
                $arrResponse = ["status" => false, "msg" => 'Opción nueva.'];
            }
        } else {
            $arrResponse = ["status" => false, "msg" => 'Ha ocurriendo un error, inténtelo de nuevo.'];
        }
    } else {
        $arrResponse = ["status" => false,"msg" => "Por favor, revise los campos.","errores" => $errores];
    }
    echo json_encode($arrResponse, JSON_UNESCAPED_UNICODE);
}
?>
-----
<?php

function save($model, $errores, $opcion)
{
    if (!empty($errores)) {
        $arrResponse = ["status" => false,"msg" => "Por favor, revise los campos.","errores" => $errores];
    } elseif ($model->valid() !== true) {
        $arrResponse = ["status" => false, "msg" => 'Ha ocurriendo un error, inténtelo de nuevo.'];
    } elseif ($opcion == 1) {
        $arrResponse = ["status" => false, "msg" => 'Opción nueva.'];
    } else {
        $arrResponse = ["status" => true, "msg" => 'Datos actualizados.'];
    }
    echo json_encode($arrResponse, JSON_UNESCAPED_UNICODE);
}
?>
