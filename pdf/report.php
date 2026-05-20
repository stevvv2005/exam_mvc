<?php
declare(strict_types=1);

// TCPDF fournit Rect, Line et SetFillColor pour produire un graphique en barres sans JavaScript ni image externe.
function generateReportPdf(PDO $pdo, int $eventId, string $mode = 'D'): ?string
{
    if (!class_exists('TCPDF')) {
        return null;
    }
    $eventStmt = $pdo->prepare('SELECT e.*, COUNT(r.id) registered_count, ROUND(COUNT(r.id)/e.capacity*100) fill_percentage FROM events e LEFT JOIN registrations r ON r.event_id=e.id WHERE e.id=:id GROUP BY e.id');
    $eventStmt->execute([':id' => $eventId]);
    $event = $eventStmt->fetch();
    if (!$event) return null;
    $regs = $pdo->prepare('SELECT name,email,registered_at FROM registrations WHERE event_id=:id ORDER BY registered_at');
    $regs->execute([':id' => $eventId]);
    $days = $pdo->prepare('SELECT DATE(registered_at) day, COUNT(*) count FROM registrations WHERE event_id=:id GROUP BY DATE(registered_at) ORDER BY day');
    $days->execute([':id' => $eventId]);
    $pdf = new TCPDF('P', 'mm', 'A4', true, 'UTF-8');
    $pdf->AddPage();
    $pdf->SetFillColor(245,158,11); $pdf->Rect(0,0,210,24,'F');
    $pdf->SetTextColor(255,255,255); $pdf->SetFont('helvetica','B',18); $pdf->Cell(0,14,'Rapport - '.$event['title'],0,1);
    $pdf->SetTextColor(20,20,20); $pdf->SetFont('helvetica','',11);
    $pdf->Ln(8); $pdf->Cell(0,8,'Date: '.$event['event_date'].' | Lieu: '.$event['location'],0,1);
    $pdf->Cell(0,8,'Capacité: '.$event['capacity'].' | Inscrits: '.$event['registered_count'].' | Taux: '.$event['fill_percentage'].'%',0,1);
    $pdf->SetFillColor(229,231,235); $pdf->Rect(20,60,170,10,'F'); $pdf->SetFillColor(245,158,11); $pdf->Rect(20,60,170*((int)$event['fill_percentage']/100),10,'F');
    $pdf->AddPage(); $pdf->SetFont('helvetica','B',14); $pdf->Cell(0,10,'Liste des inscrits',0,1);
    $pdf->SetFillColor(245,158,11); $pdf->SetTextColor(255,255,255); $pdf->Cell(70,8,'Nom',1,0,'L',true); $pdf->Cell(80,8,'Email',1,0,'L',true); $pdf->Cell(40,8,'Date',1,1,'L',true);
    $pdf->SetTextColor(20,20,20); $pdf->SetFont('helvetica','',9); $i=0;
    foreach ($regs->fetchAll() as $r) { $i++; if ($i%2===0) $pdf->SetFillColor(254,243,199); else $pdf->SetFillColor(255,255,255); $pdf->Cell(70,7,$r['name'],1,0,'L',true); $pdf->Cell(80,7,$r['email'],1,0,'L',true); $pdf->Cell(40,7,$r['registered_at'],1,1,'L',true); }
    $pdf->AddPage(); $pdf->SetFont('helvetica','B',14); $pdf->Cell(0,10,'Inscriptions par jour',0,1);
    $rows = $days->fetchAll(); $max = max(1, ...array_map(fn($r)=>(int)$r['count'], $rows ?: [['count'=>1]]));
    $chartX=20; $chartY=50; $chartH=90; $barW=18; $pdf->Line($chartX,$chartY,$chartX,$chartY+$chartH); $pdf->Line($chartX,$chartY+$chartH,$chartX+170,$chartY+$chartH);
    foreach ($rows as $idx=>$row) { $barH=round(((int)$row['count']/$max)*$chartH); $x=$chartX+10+$idx*26; $pdf->SetFillColor(245,158,11); $pdf->Rect($x,$chartY+$chartH-$barH,$barW,$barH,'F'); $pdf->Text($x,$chartY+$chartH-$barH-6,(string)$row['count']); $pdf->Text($x-4,$chartY+$chartH+3,substr($row['day'],5)); }
    $path = __DIR__ . '/samples/report-' . $eventId . '.pdf';
    $pdf->Output($mode === 'F' ? $path : 'report.pdf', $mode);
    return $mode === 'F' ? $path : null;
}
