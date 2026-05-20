# Scénario de démonstration EventHub Pro

1. Importer `database/schema.sql` dans phpMyAdmin.
2. Ouvrir `http://localhost/eventhub_mvp/public/`.
3. Rechercher et filtrer les événements.
4. S'inscrire à un événement avec un nom et un email.
5. Vérifier la mise à jour AJAX de la carte, le lien de désinscription et les logs email si SMTP n'est pas configuré.
6. Ouvrir le dashboard: `http://localhost/eventhub_mvp/public/?route=/dashboard`.
7. Générer un rapport: `http://localhost/eventhub_mvp/public/?route=/pdf/report&event_id=1`.

Pour l'envoi réel, remplacer `SMTP_USER` et `SMTP_PASS` dans `config/mailer.php`, puis lancer:

```bash
composer require phpmailer/phpmailer tecnickcom/tcpdf endroid/qr-code
```
