<?php

// Already guarded by this rule or by hand: untouched.
$a = $res instanceof \mysqli_result ? mysqli_fetch_row($res) : null;
$b = $res ? mysqli_fetch_row($res) : null;
while ($resp && ($row = mysqli_fetch_row($resp))) {
}
$c = ($res = mysqli_query($linkbd, $sql)) ? mysqli_fetch_assoc($res) : null;
$d = ($legacyQueryResult = mysqli_query($linkbd, $sql)) instanceof \mysqli_result ? mysqli_fetch_assoc($legacyQueryResult) : null;
// Object API, other functions and calls without a result argument: untouched.
$e = $res->fetch_assoc();
$f = mysqli_query($linkbd, $sql);
$g = mysqli_num_rows(...$args);

?>
