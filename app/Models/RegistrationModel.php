<?php
declare(strict_types=1);

final class RegistrationModel
{
    public function __construct(private PDO $pdo) {}

    public function create(int $eventId, string $name, string $email): array
    {
        $token = bin2hex(random_bytes(32));
        $stmt = $this->pdo->prepare('INSERT INTO registrations (event_id, name, email, token) VALUES (:event_id, :name, :email, :token)');
        $stmt->execute([':event_id' => $eventId, ':name' => $name, ':email' => $email, ':token' => $token]);
        return ['id' => (int) $this->pdo->lastInsertId(), 'token' => $token, 'event_id' => $eventId, 'name' => $name, 'email' => $email];
    }

    public function deleteByToken(string $token): bool
    {
        $stmt = $this->pdo->prepare('DELETE FROM registrations WHERE token = :token');
        $stmt->execute([':token' => $token]);
        return $stmt->rowCount() > 0;
    }

    public function findByToken(string $token): ?array
    {
        $stmt = $this->pdo->prepare('SELECT r.*, e.title AS event_title FROM registrations r JOIN events e ON e.id = r.event_id WHERE r.token = :token');
        $stmt->execute([':token' => $token]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function forEvent(int $eventId): array
    {
        $stmt = $this->pdo->prepare('SELECT id, name, email, token, registered_at FROM registrations WHERE event_id = :event_id ORDER BY registered_at DESC');
        $stmt->execute([':event_id' => $eventId]);
        return $stmt->fetchAll();
    }
}
