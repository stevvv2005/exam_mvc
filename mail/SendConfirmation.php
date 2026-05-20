<?php
declare(strict_types=1);

use PHPMailer\PHPMailer\PHPMailer;

function logMailError(PDO $pdo, string $type, string $email, string $error): void
{
    $stmt = $pdo->prepare('INSERT INTO mail_logs (type, recipient, error_message) VALUES (:type, :recipient, :error)');
    $stmt->execute([':type' => $type, ':recipient' => $email, ':error' => $error]);
}

final class SendConfirmation
{
    public function __construct(private PDO $pdo) {}

    public function send(array $registration, array $event, ?string $ticketPath = null): bool
    {
        require_once __DIR__ . '/../config/mailer.php';
        $template = file_get_contents(__DIR__ . '/templates/confirmation.html') ?: '';
        $unsubscribe = 'http://localhost/eventhub_mvp/public/?route=/events/unregister&token=' . urlencode($registration['token']);
        $body = str_replace(
            ['{{name}}', '{{event_title}}', '{{event_date}}', '{{event_location}}', '{{unsubscribe_link}}'],
            [$registration['name'], $event['title'], $event['event_date'], $event['location'], $unsubscribe],
            $template
        );

        if (!class_exists(PHPMailer::class)) {
            logMailError($this->pdo, 'confirmation', $registration['email'], 'PHPMailer non installé. Lance composer require phpmailer/phpmailer.');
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
            $mail->addAddress($registration['email'], $registration['name']);
            $mail->isHTML(true);
            $mail->Subject = 'Confirmation EventHub Pro - ' . $event['title'];
            $mail->Body = $body;
            if ($ticketPath && is_file($ticketPath)) {
                $mail->addAttachment($ticketPath);
            }
            return $mail->send();
        } catch (Throwable $e) {
            logMailError($this->pdo, 'confirmation', $registration['email'], $mail->ErrorInfo ?: $e->getMessage());
            return false;
        }
    }
}
