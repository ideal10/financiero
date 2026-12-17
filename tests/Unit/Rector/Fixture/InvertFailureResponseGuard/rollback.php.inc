<?php

function store($model, $data)
{
    $model->beginTransaction();
    $request = $model->insertCab($data);
    if ($request > 0) {
        $request = $model->insertDet($request, $data);
        if ($request > 0) {
            $model->commit();
            $arrResponse = ["status" => true, "msg" => "Datos guardados"];
        } else {
            $model->rollBack();
            $arrResponse = ["status" => false, "msg" => "Error en el detalle"];
        }
    } else {
        $model->rollBack();
        $arrResponse = ["status" => false, "msg" => "Error en la cabecera"];
    }
    // Control flow before the failure: left alone.
    if ($request) {
        $arrResponse = ["status" => true];
    } else {
        if ($data) {
            log_error();
        }
        $arrResponse = ["status" => false];
    }
    echo json_encode($arrResponse);
}
?>
-----
<?php

function store($model, $data)
{
    $model->beginTransaction();
    $request = $model->insertCab($data);
    if (!($request > 0)) {
        $model->rollBack();
        $arrResponse = ["status" => false, "msg" => "Error en la cabecera"];
    } else {
        $request = $model->insertDet($request, $data);
        if (!($request > 0)) {
            $model->rollBack();
            $arrResponse = ["status" => false, "msg" => "Error en el detalle"];
        } else {
            $model->commit();
            $arrResponse = ["status" => true, "msg" => "Datos guardados"];
        }
    }
    // Control flow before the failure: left alone.
    if ($request) {
        $arrResponse = ["status" => true];
    } else {
        if ($data) {
            log_error();
        }
        $arrResponse = ["status" => false];
    }
    echo json_encode($arrResponse);
}
?>
