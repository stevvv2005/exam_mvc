<?php
declare(strict_types=1);

final class EventController extends Controller
{
    public function index(): void
    {
        $this->render('events/index', ['title' => 'EventHub Pro']);
    }

    public function showCreate(): void
    {
        $this->render('events/create', ['title' => 'Créer un événement']);
    }

    public function dashboard(): void
    {
        $this->render('dashboard/index', ['title' => 'Dashboard']);
    }

    public function unregister(): void
    {
        $token = trim((string) ($_GET['token'] ?? ''));
        $ok = false;
        if ($token !== '') {
            $ok = (new RegistrationModel($this->db))->deleteByToken($token);
        }
        $this->render('events/index', ['title' => 'EventHub Pro', 'notice' => $ok ? 'Désinscription effectuée.' : 'Lien invalide ou déjà utilisé.']);
    }
}
