<?php
declare(strict_types=1);

// Separate connection from business transactions. Never persist raw cookie values.
final class HostedSessions implements SessionHandlerInterface, SessionUpdateTimestampHandlerInterface
{
    private PDO $pdo;
    private ?string $existing = null;
    public function open(string $path, string $name): bool
    {
        $this->pdo = Database::connect();
        return true;
    }
    public function close(): bool
    {
        unset($this->pdo);
        return true;
    }
    private function row(string $id): mixed
    {
        $q = $this->pdo->prepare('SELECT payload FROM autoline_sessions WHERE sid=? AND expires_at>?');
        $q->execute([hash('sha256', $id), time()]);
        return $q->fetchColumn();
    }
    public function validateId(string $id): bool
    {
        return $this->row($id) !== false;
    }
    public function read(string $id): string
    {
        $data = $this->row($id);
        $this->existing = $data === false ? null : hash('sha256', $id);
        return $data === false ? '' : $data;
    }
    public function write(string $id, string $data): bool
    {
        $key = hash('sha256', $id);
        // An in-flight request must never revive a logged-out or rotated session.
        if ($key === $this->existing) {
            $q = $this->pdo->prepare('UPDATE autoline_sessions SET payload=?,expires_at=? WHERE sid=? AND expires_at>?');
            return $q->execute([$data, time()+1800, $key, time()]);
        }
        $q = $this->pdo->prepare('INSERT INTO autoline_sessions(sid,payload,expires_at) VALUES(?,?,?)');
        return $q->execute([$key, $data, time()+1800]);
    }
    public function updateTimestamp(string $id, string $data): bool
    {
        return $this->write($id, $data);
    }
    public function destroy(string $id): bool
    {
        $q = $this->pdo->prepare('DELETE FROM autoline_sessions WHERE sid=?');
        return $q->execute([hash('sha256', $id)]);
    }
    public function gc(int $max_lifetime): int|false
    {
        $q = $this->pdo->prepare('DELETE FROM autoline_sessions WHERE expires_at<=? LIMIT 200');
        $q->execute([time()]);
        return $q->rowCount();
    }
}

function hostedVehicleImage(string $name): never
{
    // Call only after the existing role and vehicle ownership/assignment checks.
    $q = db()->prepare('SELECT mime, photo FROM autoline_vehicle_files WHERE filename=?');
    $q->execute([$name]);
    $file = $q->fetch();
    if (!$file || !in_array($file['mime'], ['image/jpeg','image/png','image/webp'], true)) {
        http_response_code(404);
        exit;
    }
    header('Content-Type: '.$file['mime']);
    header('X-Content-Type-Options: nosniff');
    header('Cache-Control: private, no-store');
    echo $file['photo'];
    exit;
}
