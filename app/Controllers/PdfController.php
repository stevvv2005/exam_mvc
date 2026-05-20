<?php
declare(strict_types=1);

final class PdfController extends Controller
{
    public function ticket(): void
    {
        generateTicketPdf($this->db, (int) ($_GET['event_id'] ?? 0), (int) ($_GET['registration_id'] ?? 0), 'D');
    }

    public function report(): void
    {
        generateReportPdf($this->db, (int) ($_GET['event_id'] ?? 0), 'D');
    }
}
