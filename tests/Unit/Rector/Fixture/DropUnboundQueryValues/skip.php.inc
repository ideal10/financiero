<?php

// The statement has placeholders: untouched (a count mismatch is the test's job).
$this->con->update('UPDATE t SET a = ? WHERE id = ?', [$a, $id]);
$this->con->update('UPDATE t SET a = :a', ['a' => 1]);
$this->con->insert("INSERT INTO t VALUES (?)", [1, 2]);
// No values: untouched.
$this->con->update('ALTER TABLE t ADD COLUMN a INT', []);
$this->con->select('SELECT 1');
// Statement or values not literal: untouched.
$this->con->update($sql, [0]);
$this->con->update('ALTER TABLE t ADD COLUMN a INT', $values);
// Not a query method, or unusual arguments: untouched.
$this->con->truncate('TRUNCATE TABLE t');
$builder->where('ALTER TABLE t', [0]);
$this->con->update(...$args);
$this->con->update(query: 'ALTER TABLE t', values: [0]);
$update = $this->con->update(...);

?>
