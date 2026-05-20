# Choix techniques - Architecture MVC

## Objectif

Le projet EventHub Pro a ete reorganise en architecture MVC native PHP afin de separer clairement les responsabilites:

- **Models**: uniquement les requetes PDO et l'acces aux donnees.
- **Controllers**: logique metier, validation des entrees, orchestration des models, mails et PDF.
- **Views**: affichage uniquement, avec peu de PHP et sans requetes SQL.
- **Core**: infrastructure commune: routeur, classe controller abstraite et singleton PDO.

Le fichier `index.html` fourni par le professeur reste disponible comme interface principale conforme au design original. Les endpoints legacy (`api/events.php`, `events/register.php`, `events/create.php`) redirigent vers le front controller MVC afin de garder la compatibilite avec ce HTML.

## Structure MVC

```text
app/
  Models/
    EventModel.php          Requetes PDO des evenements
    RegistrationModel.php   Requetes PDO des inscriptions
    UserModel.php           Requetes PDO des utilisateurs
  Views/
    events/index.php        Affichage liste evenements
    events/create.php       Formulaire creation
    dashboard/index.php     Dashboard organisateur
    layouts/header.php      Layout commun
    layouts/footer.php      Layout commun
  Controllers/
    EventController.php     Pages et navigation
    ApiController.php       Endpoints AJAX
    PdfController.php       Generation PDF
    MailController.php      Point d'extension emails
core/
  Router.php                Routeur minimaliste
  Controller.php            Controller abstrait
  Database.php              Singleton PDO
public/
  index.php                 Front Controller MVC
```

## Securite et donnees

- Connexion base de donnees via PDO dans `core/Database.php`.
- Toutes les valeurs utilisateur passent par `prepare()` et `execute()`.
- `EventModel::createEvent()` corrige les bugs d'injection SQL, de `query()` direct et de retour incorrect.
- `EventModel::search()` construit les filtres dynamiques avec un tableau de conditions et des bindings nommes.
- Les mots de passe SMTP ne sont pas versionnes: `config/mailer.php` lit `SMTP_USER`, `SMTP_PASS` et `PROF_EMAIL` depuis les variables d'environnement.

## Emails et alerte 80%

Apres chaque inscription reussie, `ApiController::register()` appelle `AlertMailer::sendIfNeeded()`.

La condition demandee est appliquee exactement:

```php
$threshold = (int) ceil($capacity * 0.8);

if ((int) $event['alert_sent'] === 1 || $registeredCount !== $threshold) {
    return false;
}
```

Exemple: pour 5 places, le seuil vaut `ceil(5 * 0.8) = 4`. L'email d'alerte part donc au 4eme inscrit, pas quand l'evenement est complet.

L'anti-doublon utilise la colonne `events.alert_sent` avec une mise a jour atomique:

```sql
UPDATE events SET alert_sent = 1 WHERE id = :id AND alert_sent = 0
```

## PDF

Le choix de TCPDF est justifie par ses primitives de dessin vectoriel (`Rect`, `Line`, `SetFillColor`), utiles pour:

- ticket participant avec QR code;
- rapport evenement;
- graphique en barres sans JavaScript ni image externe.

## JavaScript

Le JavaScript reste en Vanilla ES6+:

- `fetch()` pour la liste des evenements;
- `fetch()` pour l'inscription;
- `fetch()` pour la creation;
- `try/catch` sur les appels reseau;
- debounce de recherche;
- mise a jour visuelle sans rechargement.
