<?php

function skip($a, $b)
{
    // The else does more than set the failure.
    if ($a) {
        $arrResponse = ["status" => true];
    } else {
        $arrResponse = ["status" => false];
        log_error();
    }
    // Already failure first.
    if (!$b) {
        $arrResponse = ["status" => false];
    } else {
        $arrResponse = ["status" => true];
    }
    // Another variable, or status not false.
    if ($a) {
        $response = ["status" => true];
    } else {
        $response = ["status" => false];
    }
    if ($b) {
        $arrResponse = ["status" => true];
    } else {
        $arrResponse = ["status" => "error"];
    }
    // Has an elseif already.
    if ($a) {
        $arrResponse = ["status" => true];
    } elseif ($b) {
        $arrResponse = ["status" => true, "b" => 1];
    } else {
        $arrResponse = ["status" => false];
    }
}
?>
