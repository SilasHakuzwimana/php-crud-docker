<?php
declare(strict_types=1);

function users_count(mysqli $conn): int
{
    return (int) $conn->query('SELECT COUNT(*) FROM users')->fetch_row()[0];
}

/** @return list<array{id:int,name:string,email:string}> */
function users_page(mysqli $conn, int $limit, int $offset): array
{
    $stmt = $conn->prepare('SELECT id, name, email FROM users ORDER BY id DESC LIMIT ? OFFSET ?');
    $stmt->bind_param('ii', $limit, $offset);
    $stmt->execute();
    return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
}

/** @return array{name:string,email:string}|null */
function user_find(mysqli $conn, int $id): ?array
{
    $stmt = $conn->prepare('SELECT name, email FROM users WHERE id = ?');
    $stmt->bind_param('i', $id);
    $stmt->execute();
    return $stmt->get_result()->fetch_assoc() ?: null;
}

function user_create(mysqli $conn, string $name, string $email): void
{
    $stmt = $conn->prepare('INSERT INTO users (name, email) VALUES (?, ?)');
    $stmt->bind_param('ss', $name, $email);
    $stmt->execute();
}

function user_update(mysqli $conn, int $id, string $name, string $email): void
{
    $stmt = $conn->prepare('UPDATE users SET name = ?, email = ? WHERE id = ?');
    $stmt->bind_param('ssi', $name, $email, $id);
    $stmt->execute();
}

/** @return bool true if a row was deleted */
function user_delete(mysqli $conn, int $id): bool
{
    $stmt = $conn->prepare('DELETE FROM users WHERE id = ?');
    $stmt->bind_param('i', $id);
    $stmt->execute();
    return $stmt->affected_rows > 0;
}

/** True if another user (optionally excluding $excludeId) already has this email. */
function email_taken(mysqli $conn, string $email, ?int $excludeId = null): bool
{
    $stmt = $conn->prepare('SELECT 1 FROM users WHERE email = ? AND id <> ? LIMIT 1');
    $exclude = $excludeId ?? 0;
    $stmt->bind_param('si', $email, $exclude);
    $stmt->execute();
    return (bool) $stmt->get_result()->fetch_row();
}
