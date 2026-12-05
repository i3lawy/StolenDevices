<?php

declare(strict_types=1);

final class OracleError extends RuntimeException
{
}

function db()
{
    static $connection = null;

    if ($connection === null) {
        if (!extension_loaded('oci8') || DB_CONNECT_STRING === '' || DB_USER === '' || DB_PASS === '') {
            throw new OracleError('Enable PHP OCI8 and set DB_CONNECT_STRING, DB_USER and DB_PASS.');
        }

        $login = @oci_connect(DB_USER, DB_PASS, DB_CONNECT_STRING, 'AL32UTF8');
        if ($login === false) {
            throw db_error();
        }

        $offset = date('P');
        foreach ([
            "ALTER SESSION SET TIME_ZONE = '$offset'",
            "ALTER SESSION SET NLS_DATE_FORMAT = 'YYYY-MM-DD'",
            "ALTER SESSION SET NLS_TIMESTAMP_FORMAT = 'YYYY-MM-DD HH24:MI:SS'",
        ] as $sql) {
            $statement = @oci_parse($login, $sql);
            if ($statement === false) {
                throw db_error($login);
            }
            if (!@oci_execute($statement, OCI_NO_AUTO_COMMIT)) {
                throw db_error($statement);
            }
        }
        $connection = $login;
    }

    return $connection;
}

function db_error($handle = null): OracleError
{
    $error = $handle === null ? oci_error() : oci_error($handle);
    return new OracleError(trim($error['message'] ?? 'Oracle database operation failed.'), $error['code'] ?? 0);
}

function db_query(string $sql, array $params = [], ?int &$newId = null)
{
    $parts = explode('?', $sql);
    if (count($parts) !== count($params) + 1) {
        throw new LogicException('The number of SQL placeholders does not match the number of parameters.');
    }
    $sql = $parts[0];
    for ($position = 1; $position < count($parts); $position++) {
        $sql .= ':p' . $position . $parts[$position];
    }

    $connection = db();
    $statement = @oci_parse($connection, $sql);
    if ($statement === false) {
        throw db_error($connection);
    }

    foreach ($params as $index => $value) {
        $name = ':p' . ($index + 1);
        if ($value instanceof DatabaseLob) {
            $bound = @oci_bind_by_name($statement, $name, $value->descriptor, -1, $value->type);
        } else {
            $type = is_int($value) ? SQLT_INT : SQLT_CHR;
            $bound = @oci_bind_by_name($statement, $name, $params[$index], -1, $type);
        }
        if (!$bound) {
            throw db_error($statement);
        }
    }
    if ($newId !== null && !@oci_bind_by_name($statement, ':new_id', $newId, -1, SQLT_INT)) {
        throw db_error($statement);
    }
    $mode = OCI_COMMIT_ON_SUCCESS;
    if (db_in_transaction()) {
        $mode = OCI_NO_AUTO_COMMIT;
    }
    if (!@oci_execute($statement, $mode)) {
        throw db_error($statement);
    }
    return $statement;
}

final class DatabaseLob
{
    public OCILob $descriptor;
    public int $type;

    public function __construct(OCILob $descriptor, int $type)
    {
        $this->descriptor = $descriptor;
        $this->type = $type;
    }

    public function __destruct()
    {
        $this->descriptor->close();
    }
}

function db_lob(string $content, bool $binary): DatabaseLob
{
    $connection = db();
    $descriptor = oci_new_descriptor($connection, OCI_D_LOB);
    if ($descriptor === null || $descriptor === false ||
        !@$descriptor->writeTemporary($content, $binary ? OCI_TEMP_BLOB : OCI_TEMP_CLOB)) {
        throw db_error($connection);
    }
    return new DatabaseLob($descriptor, $binary ? OCI_B_BLOB : OCI_B_CLOB);
}

function db_fetch(string $sql, array $params = []): ?array
{
    return db_read_row(db_query($sql, $params));
}

function db_fetch_all(string $sql, array $params = []): array
{
    $statement = db_query($sql, $params);
    $rows = [];
    while (($row = db_read_row($statement)) !== null) {
        $rows[] = $row;
    }
    return $rows;
}

function db_read_row($statement): ?array
{
    $row = oci_fetch_array($statement, OCI_ASSOC | OCI_RETURN_NULLS | OCI_RETURN_LOBS);
    if ($row === false) {
        return null;
    }
    foreach ($row as $column => $value) {
        if ($value !== null && oci_field_type($statement, $column) === 'NUMBER') {
            $number = (int) $value;
            if ((string) $number === $value) {
                $row[$column] = $number;
            }
        }
    }
    return array_change_key_case($row, CASE_LOWER);
}

function db_value(string $sql, array $params = [])
{
    $row = db_fetch($sql, $params);
    return $row === null ? null : reset($row);
}

function db_insert(string $sql, string $idColumn, array $params = []): int
{
    $id = 0;
    db_query($sql . " RETURNING $idColumn INTO :new_id", $params, $id);
    return (int) $id;
}

function db_execute(string $sql, array $params = []): int
{
    return oci_num_rows(db_query($sql, $params));
}

function db_in_transaction(?bool $newStatus = null): bool
{
    static $active = false;
    if ($newStatus !== null) {
        $active = $newStatus;
    }
    return $active;
}

function db_transaction(callable $work)
{
    if (db_in_transaction()) {
        throw new LogicException('A database transaction is already active.');
    }

    $connection = db();
    db_in_transaction(true);
    try {
        $result = $work();
        if (!@oci_commit($connection)) {
            throw db_error($connection);
        }
        return $result;
    } catch (Throwable $error) {
        oci_rollback($connection);
        throw $error;
    } finally {
        db_in_transaction(false);
    }
}
