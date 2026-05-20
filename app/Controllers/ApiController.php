<?php
declare(strict_types=1);

final class ApiController extends Controller
{
    private function input(): array
    {
        $raw = file_get_contents('php://input') ?: '';
        $data = json_decode($raw, true);
        return is_array($data) ? $data : $_POST;
    }

    private function wantsJson(): bool
    {
        return str_contains($_SERVER['CONTENT_TYPE'] ?? '', 'application/json');
    }

    public function events(): void
    {
        try {
            $result = (new EventModel($this->db))->search($this->input());
            $this->json(['success' => true] + $result);
        } catch (Throwable $e) {
            $this->json(['success' => false, 'error' => $e->getMessage()], 500);
        }
    }

    public function createEvent(): void
    {
        $data = $this->input();
        foreach (['title', 'description', 'event_date', 'location', 'capacity', 'category', 'organizer_email'] as $field) {
            if (trim((string) ($data[$field] ?? '')) === '') {
                if (!$this->wantsJson()) {
                    http_response_code(422);
                    echo 'Champ manquant: ' . htmlspecialchars($field, ENT_QUOTES, 'UTF-8');
                    return;
                }
                $this->json(['success' => false, 'error' => 'Champ manquant: ' . $field], 422);
            }
        }
        try {
            $id = (new EventModel($this->db))->createEvent($data);
            if (!$this->wantsJson()) {
                $this->redirect('index.php?route=/');
            }
            $this->json(['success' => true, 'id' => $id]);
        } catch (Throwable $e) {
            if (!$this->wantsJson()) {
                http_response_code(500);
                echo htmlspecialchars($e->getMessage(), ENT_QUOTES, 'UTF-8');
                return;
            }
            $this->json(['success' => false, 'error' => $e->getMessage()], 500);
        }
    }

    public function register(): void
    {
        $data = $this->input();
        $eventId = (int) ($data['event_id'] ?? 0);
        $name = trim((string) ($data['name'] ?? ''));
        $email = trim((string) ($data['email'] ?? ''));
        if ($eventId <= 0 || $name === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $this->json(['success' => false, 'error' => 'Données inscription invalides.'], 422);
        }

        try {
            $eventModel = new EventModel($this->db);
            $event = $eventModel->find($eventId);
            if (!$event) {
                $this->json(['success' => false, 'error' => 'Événement introuvable.'], 404);
            }
            if ((int) $event['registered_count'] >= (int) $event['capacity']) {
                $this->json(['success' => false, 'error' => 'Événement complet.'], 409);
            }

            $reg = (new RegistrationModel($this->db))->create($eventId, $name, $email);
            $event = $eventModel->find($eventId);
            $pct = (int) $event['fill_percentage'];
            $ticket = function_exists('generateTicketPdf') ? generateTicketPdf($this->db, $eventId, (int) $reg['id'], 'F') : null;
            if (class_exists('SendConfirmation')) {
                (new SendConfirmation($this->db))->send($reg, $event, $ticket);
            }
            $alertSent = false;
            if (class_exists('AlertMailer')) {
                $alertSent = (new AlertMailer($this->db))->sendIfNeeded((int) $event['id']);
            }
            $link = 'http://localhost/eventhub_mvp/public/?route=/events/unregister&token=' . urlencode($reg['token']);
            $this->json(['success' => true, 'registration_id' => $reg['id'], 'capacity_pct' => $pct, 'is_full' => $pct >= 100, 'alert_sent' => $alertSent, 'unsubscribe_link' => $link]);
        } catch (PDOException $e) {
            $this->json(['success' => false, 'error' => str_contains($e->getMessage(), 'uq_registration') ? 'Email déjà inscrit.' : $e->getMessage()], 409);
        } catch (Throwable $e) {
            $this->json(['success' => false, 'error' => $e->getMessage()], 500);
        }
    }

    public function stats(): void
    {
        $stats = (new EventModel($this->db))->stats();
        $this->json(['success' => true] + $stats);
    }
}
