<?php
declare(strict_types=1);

use PHPMailer\PHPMailer\PHPMailer;

final class AlertMailer
{
    public function __construct(private PDO $pdo) {}

    public function sendIfNeeded(int $eventId): bool
    {
        require_once __DIR__ . '/../config/mailer.php';

        $stmt = $this->pdo->prepare(
            'SELECT e.id, e.title, e.capacity, e.organizer_email, e.alert_sent,
                    COUNT(r.id) AS registered_count,
                    ROUND((COUNT(r.id) / e.capacity) * 100) AS fill_percentage
             FROM events e
             LEFT JOIN registrations r ON r.event_id = e.id
             WHERE e.id = :id
             GROUP BY e.id'
        );
        $stmt->execute([':id' => $eventId]);
        $event = $stmt->fetch();

        if (!$event) {
            return false;
        }

        $registeredCount = (int) $event['registered_count'];
        $capacity = max(1, (int) $event['capacity']);
        $threshold = (int) ceil($capacity * 0.8);
        $fillPercentage = (int) round(($registeredCount / $capacity) * 100);

        if ((int) $event['alert_sent'] === 1 || $registeredCount !== $threshold) {
            return false;
        }

        $recipient = (string) $event['organizer_email'];
        $claim = $this->pdo->prepare('UPDATE events SET alert_sent = 1 WHERE id = :id AND alert_sent = 0');
        $claim->execute([':id' => $eventId]);
        if ($claim->rowCount() === 0) {
            return false;
        }

        $report = null;
        try {
            $report = function_exists('generateReportPdf') ? generateReportPdf($this->pdo, $eventId, 'F') : null;
        } catch (Throwable $e) {
            logMailError($this->pdo, 'alert_report', $recipient, $e->getMessage());
            $this->resetAlertFlag($eventId);
            return false;
        }

        if (!$report || !is_file($report)) {
            logMailError($this->pdo, 'alert_report', $recipient, 'Rapport PDF non généré.');
            $this->resetAlertFlag($eventId);
            return false;
        }

        if (!class_exists(PHPMailer::class)) {
            logMailError($this->pdo, 'alert', $recipient, 'PHPMailer non installé.');
            $this->resetAlertFlag($eventId);
            return false;
        }

        $mail = new PHPMailer(true);
        try {
            $mail->isSMTP();
            $mail->Timeout = 10;
            $mail->SMTPKeepAlive = false;
            $mail->Host = SMTP_HOST;
            $mail->SMTPAuth = true;
            $mail->Username = SMTP_USER;
            $mail->Password = SMTP_PASS;
            $mail->SMTPSecure = SMTP_ENCRYPTION;
            $mail->Port = SMTP_PORT;
            $mail->CharSet = 'UTF-8';
            $mail->setFrom(SMTP_USER, SMTP_FROM_NAME);
            $mail->addAddress($recipient);
            $mail->isHTML(true);
            $mail->Subject = 'Alerte capacité - ' . $event['title'] . ' (' . $fillPercentage . '%)';
            $template = file_get_contents(__DIR__ . '/templates/alert.html') ?: '';
            $mail->Body = str_replace(
                ['{{event_title}}', '{{fill_percentage}}'],
                [$event['title'], (string) $fillPercentage],
                $template
            );
            $mail->addAttachment($report);
            $ok = $mail->send();
            if (!$ok) {
                $this->resetAlertFlag($eventId);
            }

            return $ok;
        } catch (Throwable $e) {
            logMailError($this->pdo, 'alert', $recipient, $mail->ErrorInfo ?: $e->getMessage());
            $this->resetAlertFlag($eventId);
            return false;
        }
    }

    private function resetAlertFlag(int $eventId): void
    {
        $stmt = $this->pdo->prepare('UPDATE events SET alert_sent = 0 WHERE id = :id');
        $stmt->execute([':id' => $eventId]);
    }
}
