# EventHub Pro - Examen PHP

Projet PHP 8 / MySQL organise en MVC natif, sans framework.

## Lancer le projet

1. Placer le dossier dans XAMPP:

```text
C:\Users\medfa\OneDrive\Desktop\xamp\htdocs\eventhub_mvp
```

2. Installer les dependances si `vendor/` n'existe pas:

```bash
php composer.phar install
```

3. Importer la base:

```sql
database/schema.sql
```

4. Ouvrir:

```text
http://localhost/eventhub_mvp/
```

Le fichier `index.html` garde le design fourni par le professeur.

## Configuration

Base de donnees:

```php
config/db.php
```

Emails:

```php
config/mailer.php
```

Variables d'environnement recommandees:

```text
SMTP_USER=your-email@gmail.com
SMTP_PASS=your-google-app-password
PROF_EMAIL=organizer@example.com
```

## Architecture

```text
app/
  Models/
  Views/
  Controllers/
core/
  Database.php
  Controller.php
  Router.php
public/
  index.php
config/
database/
mail/
pdf/
api/
events/
```

`public/index.php` est le front controller MVC. Les fichiers `api/*.php` et `events/*.php` servent de compatibilite pour le HTML fourni.

## Comptes de test

```text
admin@ensa.ma / admin123
walid.bouarifi@gmail.com / walid123
oualidbaba2005@gmail.com / oualid123
```

## Fonctionnalites

- Creation evenement avec requetes preparees.
- Recherche AJAX avec filtres dynamiques.
- Inscription participant.
- Email de confirmation avec ticket PDF.
- Alerte organisateur au seuil exact de 80%.
- Rapport PDF attache a l'alerte.
- Dashboard JSON.
- Architecture MVC documentee dans `CHOIX_TECHNIQUES.md`.
