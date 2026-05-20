<?php
declare(strict_types=1);

// TCPDF fournit des primitives de dessin vectoriel bas niveau (Rect, Line, SetFillColor) indispensables pour le graphique en barres PHP pur sans image externe.
function generateTicketPdf(PDO $pdo, int $eventId, int $registrationId, string $mode = 'D'): ?string
{
    if (!class_exists('TCPDF')) {
        return null;
    }
    $stmt = $pdo->prepare('SELECT e.*, r.id AS registration_id, r.name, r.email, r.token FROM events e JOIN registrations r ON r.event_id = e.id WHERE e.id = :event_id AND r.id = :registration_id');
    $stmt->execute([':event_id' => $eventId, ':registration_id' => $registrationId]);
    $row = $stmt->fetch();
    if (!$row) return null;
    $colors = ['tech' => [37,99,235], 'design' => [124,58,237], 'business' => [234,88,12], 'science' => [22,163,74]];
    $c = $colors[$row['category']] ?? $colors['tech'];
    $pdf = new TCPDF('L', 'mm', [210, 99], true, 'UTF-8');
    $pdf->SetMargins(6, 6, 6);
    $pdf->AddPage();
    $pdf->SetFillColor($c[0], $c[1], $c[2]);
    $pdf->Rect(0, 0, 210, 16, 'F');
    $pdf->SetTextColor(255,255,255);
    $pdf->SetFont('helvetica', 'B', 18);
    $pdf->Cell(0, 12, 'EventHub Pro', 0, 1);
    $pdf->SetTextColor(220,220,220);
    $pdf->SetFont('helvetica', 'B', 28);
    $pdf->Text(55, 45, 'EVENTHUB PRO');
    $pdf->SetTextColor(20,20,20);
    $pdf->SetFont('helvetica', 'B', 16);
    $pdf->Ln(10);
    $pdf->Cell(0, 9, $row['title'], 0, 1);
    $pdf->SetFont('helvetica', '', 11);
    $pdf->Cell(0, 7, 'Date: ' . $row['event_date'], 0, 1);
    $pdf->Cell(0, 7, 'Lieu: ' . $row['location'], 0, 1);
    $pdf->Cell(0, 7, 'Participant: ' . $row['name'] . ' <' . $row['email'] . '>', 0, 1);
    $qrData = $eventId . '|' . $registrationId . '|' . $row['token'];
    $qrPath = __DIR__ . '/samples/qr-' . $registrationId . '.png';
    if (class_exists(\Endroid\QrCode\Builder\Builder::class)) {
        try {
            $builder = new \Endroid\QrCode\Builder\Builder();
            $builder->build(data: $qrData, size: 220, margin: 8)->saveToFile($qrPath);
            $pdf->Image($qrPath, 160, 34, 34, 34);
        } catch (Throwable) {
            $pdf->write2DBarcode($qrData, 'QRCODE,H', 160, 34, 34, 34);
        }
    } else {
        $pdf->write2DBarcode($qrData, 'QRCODE,H', 160, 34, 34, 34);
    }
    $path = __DIR__ . '/samples/ticket-' . $registrationId . '.pdf';
    $pdf->Output($mode === 'F' ? $path : 'ticket.pdf', $mode);
    return $mode === 'F' ? $path : null;
}
