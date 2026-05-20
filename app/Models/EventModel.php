<?php
declare(strict_types=1);

final class EventModel
{
    public function __construct(private PDO $pdo) {}

    public function createEvent(array $data): int
    {
        // Bug 1 corrige: aucune concatenation SQL directe, les valeurs passent par des parametres nommes.
        $sql = 'INSERT INTO events (title, description, event_date, location, capacity, category, organizer_email)
                VALUES (:title, :description, :event_date, :location, :capacity, :category, :organizer_email)';
        // Bug 2 corrige: prepare() + execute() remplacent query() pour bloquer l'injection SQL.
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([
            ':title' => $data['title'],
            ':description' => $data['description'],
            ':event_date' => $data['event_date'],
            ':location' => $data['location'],
            ':capacity' => (int) $data['capacity'],
            ':category' => $data['category'],
            ':organizer_email' => $data['organizer_email'],
        ]);
        // Bug 3 corrige: on retourne l'id cree au lieu de true.
        return (int) $this->pdo->lastInsertId();
    }

    public function search(array $filters = []): array
    {
        $conditions = [];
        $bindings = [];
        $keyword = trim((string) ($filters['keyword'] ?? ''));
        $category = trim((string) ($filters['category'] ?? ''));
        $dateFrom = trim((string) ($filters['date_from'] ?? ''));
        $dateTo = trim((string) ($filters['date_to'] ?? ''));
        $tab = (string) ($filters['tab'] ?? 'all');
        $hasPlaces = (bool) ($filters['has_places'] ?? false);
        $page = max(1, (int) ($filters['page'] ?? 1));
        $perPage = min(50, max(1, (int) ($filters['per_page'] ?? 12)));
        $offset = ($page - 1) * $perPage;

        if ($keyword !== '') {
            $conditions[] = '(e.title LIKE :keyword_title OR e.description LIKE :keyword_description)';
            $bindings[':keyword_title'] = '%' . $keyword . '%';
            $bindings[':keyword_description'] = '%' . $keyword . '%';
        }
        if ($category !== '') {
            $conditions[] = 'e.category = :category';
            $bindings[':category'] = $category;
        }
        if ($dateFrom !== '') {
            $conditions[] = 'e.event_date >= :date_from';
            $bindings[':date_from'] = $dateFrom . ' 00:00:00';
        }
        if ($dateTo !== '') {
            $conditions[] = 'e.event_date <= :date_to';
            $bindings[':date_to'] = $dateTo . ' 23:59:59';
        }
        if ($tab === 'upcoming') {
            $conditions[] = 'e.event_date >= NOW()';
        }

        $where = $conditions ? ' WHERE ' . implode(' AND ', $conditions) : '';
        $having = [];
        if ($hasPlaces) {
            $having[] = 'available_places > 0';
        }
        if ($tab === 'full') {
            $having[] = 'available_places <= 0';
        }
        $havingSql = $having ? ' HAVING ' . implode(' AND ', $having) : '';

        $select = 'SELECT e.id, e.title, e.description, e.event_date, e.location, e.capacity,
                          e.category, e.organizer_email,
                          COUNT(r.id) AS registered_count,
                          (e.capacity - COUNT(r.id)) AS available_places,
                          ROUND((COUNT(r.id) / e.capacity) * 100) AS fill_percentage
                   FROM events e
                   LEFT JOIN registrations r ON r.event_id = e.id';
        $sql = $select . $where . ' GROUP BY e.id' . $havingSql . ' ORDER BY e.event_date ASC LIMIT ' . $perPage . ' OFFSET ' . $offset;
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($bindings);

        $countSql = 'SELECT COUNT(*) FROM (' . $select . $where . ' GROUP BY e.id' . $havingSql . ') x';
        $countStmt = $this->pdo->prepare($countSql);
        $countStmt->execute($bindings);

        return ['data' => $stmt->fetchAll(), 'total' => (int) $countStmt->fetchColumn(), 'page' => $page, 'per_page' => $perPage];
    }

    public function find(int $id): ?array
    {
        $stmt = $this->pdo->prepare('SELECT e.*, COUNT(r.id) AS registered_count, ROUND((COUNT(r.id) / e.capacity) * 100) AS fill_percentage
            FROM events e LEFT JOIN registrations r ON r.event_id = e.id WHERE e.id = :id GROUP BY e.id');
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function stats(): array
    {
        $per = $this->pdo->query('SELECT e.id, e.title, e.capacity, COUNT(r.id) AS registered_count,
            ROUND((COUNT(r.id) / e.capacity) * 100) AS fill_percentage
            FROM events e LEFT JOIN registrations r ON r.event_id = e.id GROUP BY e.id ORDER BY fill_percentage DESC')->fetchAll();
        $recent = $this->pdo->query('SELECT COUNT(*) FROM registrations WHERE registered_at >= DATE_SUB(NOW(), INTERVAL 1 DAY)')->fetchColumn();
        return ['top3' => array_slice($per, 0, 3), 'per_event' => $per, 'recent_24h' => (int) $recent];
    }

    public function markAlertSent(int $id): void
    {
        $stmt = $this->pdo->prepare('UPDATE events SET alert_sent = 1 WHERE id = :id');
        $stmt->execute([':id' => $id]);
    }
}
