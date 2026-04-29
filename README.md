# SenOrder MVP

Base de depart du projet de fin de formation pour une plateforme de gestion de sourcing et d'importation Chine - Afrique.

## Contenu actuel

- schema SQL du MVP dans `database/schema.sql`
- seed de demonstration dans `database/demo_seed.sql`
- structure PHP simple avec fichiers communs dans `includes/`
- page d'accueil publique
- connexion avec comptes de demonstration
- tableau de bord administrateur
- tableau de bord client
- CRUD clients connecte a MySQL
- CRUD fournisseurs connecte a MySQL
- CRUD demandes connecte a MySQL
- CRUD devis connecte a MySQL
- commandes connectees a MySQL avec conversion depuis devis
- commandes multi-produits et multi-fournisseurs
- paiements connectes a MySQL et relies aux commandes
- logistique connectee a MySQL avec expeditions et suivi
- documents connectes a MySQL avec upload local dans `uploads/documents`
- espace client dynamique connecte aux commandes, paiements et documents
- tableau de bord admin dynamique alimente par MySQL
- suivi logistique detaille modifiable depuis l'interface

## Comptes de demonstration

- `admin@senorder.test` / `admin123`
- `client@senorder.test` / `client123`

## Base de donnees

1. Creer la base avec `database/schema.sql` dans phpMyAdmin ou MySQL.
2. Importer ensuite `database/demo_seed.sql` si tu veux une base de demonstration pre-remplie.
3. Ajuster les constantes de connexion dans `includes/config.php` si besoin.
4. Pour une vraie connexion utilisateur, ajouter des enregistrements dans `users` avec des mots de passe hashes via `password_hash`.

## Lancement local avec XAMPP

1. Placer le projet dans `htdocs/SenOrder`
2. Demarrer Apache et MySQL
3. Ouvrir `http://localhost/SenOrder/`

## Jeu de demonstration

- le seed `database/demo_seed.sql` remplit les modules principaux avec un flux complet
- il cree les comptes `admin@senorder.test` et `client@senorder.test`
- il ajoute aussi des fichiers de demonstration dans `uploads/documents/`

## Suite recommandee

- enrichir le suivi logistique avec ajout manuel d'evenements de tracking
- ajouter les notifications email ou WhatsApp
- generer des exports PDF ou factures imprimables
- preparer un rapport technique et des captures pour la soutenance
