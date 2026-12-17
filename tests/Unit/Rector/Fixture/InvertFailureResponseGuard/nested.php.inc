<?php

function delete($model, $intId)
{
    $request = $model->selectDatos($intId);
    if (!empty($request)) {
        $request = $model->deleteDatos($intId);
        if ($request > 0 || $request == "ok") {
            $arrResponse = ["status" => true,"msg" => "Datos eliminados"];
        } else {
            $arrResponse = ["status" => false,"msg" => "No se ha podido eliminar, intente de nuevo"];
        }
    } else {
        $arrResponse = ["status" => false,"msg" => "No se ha encontrado ninguna información."];
    }
    echo json_encode($arrResponse, JSON_UNESCAPED_UNICODE);
}
?>
-----
<?php

function delete($model, $intId)
{
    $request = $model->selectDatos($intId);
    if (empty($request)) {
        $arrResponse = ["status" => false,"msg" => "No se ha encontrado ninguna información."];
    } else {
        $request = $model->deleteDatos($intId);
        if (!($request > 0 || $request == "ok")) {
            $arrResponse = ["status" => false,"msg" => "No se ha podido eliminar, intente de nuevo"];
        } else {
            $arrResponse = ["status" => true,"msg" => "Datos eliminados"];
        }
    }
    echo json_encode($arrResponse, JSON_UNESCAPED_UNICODE);
}
?>
