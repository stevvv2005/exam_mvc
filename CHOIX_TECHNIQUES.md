# Choix techniques

- Architecture MVC native PHP: séparation claire entre models PDO, contrôleurs métier et vues.
- PDO préparé partout: aucune valeur utilisateur concaténée dans SQL.
- PHPMailer: SMTP Gmail et journalisation systématique dans `mail_logs`.
- TCPDF: génération PDF avec primitives vectorielles `Rect`, `Line`, `SetFillColor`.
- AJAX Vanilla JS: `fetch`, `try/catch`, debounce 400ms et polling dashboard 30s.
- Anti-doublon alerte 80%: colonne `events.alert_sent`.
