<?php

const PRIVATE_DIR = __DIR__ . '/../private';

function connect(): PDO
{
    if (!is_dir(PRIVATE_DIR)) mkdir(PRIVATE_DIR, 0700);
    $db = new PDO('sqlite:' . PRIVATE_DIR . '/dashboard.sqlite');
    $db->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
    $db->exec('PRAGMA foreign_keys = ON; PRAGMA busy_timeout = 5000');
    $db->exec(file_get_contents(__DIR__ . '/schema.sql'));
    return $db;
}

function query(PDO $db, string $sql, array $values = []): PDOStatement
{
    $statement = $db->prepare($sql);
    $statement->execute($values);
    return $statement;
}
