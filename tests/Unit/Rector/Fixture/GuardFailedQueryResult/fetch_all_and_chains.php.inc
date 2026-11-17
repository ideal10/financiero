<?php

// Already guarded with a null fallback: switched to [].
$a = $res instanceof \mysqli_result ? mysqli_fetch_all($res, MYSQLI_ASSOC) : null;
$b = ($legacyQueryResult = mysqli_query($linkbd, $sql)) instanceof \mysqli_result ? mysqli_fetch_all($legacyQueryResult, MYSQLI_ASSOC) : null;
$c = $res ? mysqli_fetch_all($res) : null;
$d = mysqli_fetch_all(mysqli_query($linkbd, $sql), MYSQLI_ASSOC);
// Methods and properties read straight off a query.
$e = mysqli_query($linkbd, $sql)->fetch_assoc();
$f = mysqli_query($this->linkbd, "SELECT * FROM t WHERE id = $id")->fetch_all(MYSQLI_ASSOC);
$g = mysqli_query($linkbd, $sql)->num_rows;
$h = intval(mysqli_query($linkbd, $sql)->fetch_assoc()['total']);
// Unrelated: untouched.
$i = $res->fetch_assoc();
$j = $res instanceof \mysqli_result ? mysqli_fetch_all($res) : $otro;
$k = $this->db->query($sql)->fetch_assoc();

?>
-----
<?php

// Already guarded with a null fallback: switched to [].
$a = $res instanceof \mysqli_result ? mysqli_fetch_all($res, MYSQLI_ASSOC) : [];
$b = ($legacyQueryResult = mysqli_query($linkbd, $sql)) instanceof \mysqli_result ? mysqli_fetch_all($legacyQueryResult, MYSQLI_ASSOC) : [];
$c = $res ? mysqli_fetch_all($res) : [];
$d = ($legacyQueryResult = mysqli_query($linkbd, $sql)) instanceof \mysqli_result ? mysqli_fetch_all($legacyQueryResult, MYSQLI_ASSOC) : [];
// Methods and properties read straight off a query.
$e = ($legacyQueryResult = mysqli_query($linkbd, $sql)) instanceof \mysqli_result ? $legacyQueryResult->fetch_assoc() : null;
$f = ($legacyQueryResult = mysqli_query($this->linkbd, "SELECT * FROM t WHERE id = $id")) instanceof \mysqli_result ? $legacyQueryResult->fetch_all(MYSQLI_ASSOC) : [];
$g = ($legacyQueryResult = mysqli_query($linkbd, $sql)) instanceof \mysqli_result ? $legacyQueryResult->num_rows : null;
$h = intval((($legacyQueryResult = mysqli_query($linkbd, $sql)) instanceof \mysqli_result ? $legacyQueryResult->fetch_assoc() : null)['total']);
// Unrelated: untouched.
$i = $res->fetch_assoc();
$j = $res instanceof \mysqli_result ? mysqli_fetch_all($res) : $otro;
$k = $this->db->query($sql)->fetch_assoc();

?>
