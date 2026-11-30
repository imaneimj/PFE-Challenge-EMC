# Modèle de données

```mermaid
erDiagram
    SITE ||--o{ EXEMPLAIRE : detient
    SITE ||--o{ RESERVATION : "site de retrait"
    SITE ||--o{ TRANSFERT : "origine et destination"
    OEUVRE ||--o{ EDITION : a
    OEUVRE ||--o{ CONTRIBUTION : a
    PERSONNE ||--o{ CONTRIBUTION : tient
    EDITION ||--o{ EXEMPLAIRE : "a des copies"
    EDITION ||--o{ RESERVATION : "visee par"
    EXEMPLAIRE ||--o{ PRET : "est prete"
    EXEMPLAIRE ||--o{ TRANSFERT : "est deplace"
    FORMULE ||--o{ ADHERENT : "souscrite par"
    UTILISATEUR |o--o| ADHERENT : est
    ADHERENT ||--o{ PRET : emprunte
    ADHERENT ||--o{ RESERVATION : reserve
    ADHERENT ||--o{ PENALITE : doit
    PRET ||--o{ PENALITE : genere

    SITE {
        int id
        string nom
        string adresse
    }
    OEUVRE {
        int id
        string titre
        enum type
    }
    EDITION {
        int id
        string isbn
        string editeur
        int annee
        string langue
        string support
        string couverture_url
        bool a_verifier
    }
    EXEMPLAIRE {
        int id
        string code_barres
        enum etat
        enum statut
    }
    PERSONNE {
        int id
        string nom
        string prenom
    }
    CONTRIBUTION {
        int id
        enum role
        int ordre
    }
    FORMULE {
        int id
        string nom
        int max_prets
        int duree_jours
        int max_prolongations
        decimal tarif
    }
    ADHERENT {
        int id
        string numero
        string nom
        string prenom
        date fin_abonnement
        bool actif
    }
    UTILISATEUR {
        int id
        string email
        string mot_de_passe
        json roles
        bool totp_actif
    }
    PRET {
        int id
        datetime date_pret
        date echeance
        datetime date_retour
        int nb_prolongations
    }
    RESERVATION {
        int id
        datetime date_demande
        enum statut
        datetime expire_le
    }
    PENALITE {
        int id
        decimal montant
        string motif
        enum statut
    }
    TRANSFERT {
        int id
        datetime date_envoi
        datetime date_reception
        enum statut
    }
```

## Choix du modèle
- Œuvre → Édition → Exemplaire : l'œuvre est l'idée, l'édition la publication (ISBN), l'exemplaire l'objet physique.
- Contribution : table pivot (œuvre, personne, rôle, ordre) pour auteurs multiples, traducteurs, illustrateurs.
- Réservation portée par l'édition : n'importe quel exemplaire disponible sert le premier de la file.
- Utilisateur (authentification) séparé d'Adhérent (métier) : un bibliothécaire n'est pas forcément adhérent.
- Position dans la file calculée par date de demande, sans colonne redondante.
- Statuts en enums PHP : valeurs invalides impossibles.