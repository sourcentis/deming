# Contrôles

## Liste des contrôles {#list}

Cet écran permet d'afficher la liste des contrôles et de les filtrer par :

* domaine,

* clause,

* périmètre,

* période de planification,

* état du contrôle : tous, fait et à faire.

Le bouton « Colonnes » permet de choisir les colonnes affichées, et les boutons « Copier » et « Exporter »
permettent de copier la liste affichée ou de l'exporter dans une feuille de calcul.

[![Screenshot](images/c1.fr.png)](images/c1.fr.png)

Lorsque vous cliquez sur :

* Le domaine, vous arrivez à l'écran d'[affichage du domaine de sécurité](config.fr.md#domains)

* La clause, vous arrivez à l'écran d'[affichage de la mesure de sécurité](measures.fr.md#show).

* La date de réalisation, de planification ou la date du contrôle suivant, vous arrivez l'écran d'[affichage du contrôle de sécurité](#show).

## Afficher un contrôle {#show}

Cet écran contient les informations d'un contrôle :

* Le nom du contrôle ;

* L'objectif du contrôle ;

* Les attributs ;

* Les données ;

* Le modèle ;

* La dates de planification, de réalisation et la date du contrôle suivant ;

* Les preuves : une vignette pour chaque image et une icône selon le type pour les autres documents,
  avec leur taille et leur date. Un clic sur une image ou un PDF l'affiche dans une fenêtre d'aperçu,
  qui permet de passer au document précédent ou suivant et de le télécharger.
  Un badge rouge signale une preuve dont le fichier est manquant ou a été modifié depuis son envoi ;

* La note attribuée au contrôle ; et

* Le score attribué au contrôle (vert, orange ou rouge).

Les boutons « Faire » et « Planifier » sont présents si ce contrôle n'a pas encore été réalisé.

Les boutons « Modifier », « Copier », « Supprimer » et « Historique » sont présents si l'utilisateur est administrateur.

[![Screenshot](images/c2.fr.png)](images/c2.fr.png)

Lorsque vous cliquez sur :

* « Faire », vous êtes envoyé vers l'[écran de réalisation d'un contrôle](#make)

* « Planifier », vous êtes envoyé vers l'[écran de planification d'un contrôle](#plan)

* « Modifier », vous êtes envoyé vers l'[écran de modification du contrôle](#edit)

* « Copier », vous êtes envoyé vers l'[écran de création d'un contrôle](#create), pré-rempli avec les données de ce contrôle

* « Supprimer », le contrôle est supprimé et vous êtes envoyé vers la [liste des contrôles](#list)

* « Historique », vous êtes envoyé vers l'[historique des modifications](config.fr.md#logs) de ce contrôle

* « Annuler », vous êtes envoyé vers la [liste des contrôles](#list)

Lorsque l'[agent IA](ai.fr.md) est activé, l'icône robot « Analyse IA », en haut à droite de l'écran sous le bouton
d'aide, ouvre un panneau d'analyse du contrôle par l'IA. Voir [Utiliser l'analyse](ai.fr.md#use).

## Créer un contrôle {#create}

Un contrôle peut être créé de trois façons :

* Depuis une mesure de sécurité : le bouton « Planifier » de l'[écran d'affichage de la mesure](measures.fr.md#plan)
  crée un nouveau contrôle pré-rempli avec les données de la mesure.

* En copiant un contrôle : le bouton « Copier » de l'[écran d'affichage du contrôle](#show) ouvre le formulaire de
  création pré-rempli avec les données de ce contrôle.

* Manuellement : depuis la [liste des contrôles](#list), le bouton « Nouveau » ouvre le formulaire de création.

[![Screenshot](images/c4.fr.png)](images/c4.fr.png)

Cet écran contient les champs suivants :

* La ou les clauses associées ;

* Le nom du contrôle ;

* Le périmètre ;

* L'objectif du contrôle ;

* Les attributs ;

* Les données à collecter ;

* Le modèle de calcul du score ;

* Le plan d'action à appliquer si le contrôle est en échec ;

* La date de planification et la périodicité et

* Les responsables de la réalisation du contrôle.

Lorsque vous cliquez sur :

* « Sauver », le contrôle est enregistré et vous êtes renvoyé vers la [liste des contrôles](#list)

* « Annuler », vous êtes renvoyé vers la [liste des contrôles](#list)

## Modifier un contrôle {#edit}

Cet écran permet de modifier les informations d'un contrôle existant.

Il est accessible uniquement aux utilisateurs disposant du rôle **Administrateur**.

En plus des champs de l'[écran de création](#create), il contient le résultat du contrôle : date de réalisation,
observations, preuves, note, score et indicateur.

Lorsque vous cliquez sur :

* « Sauver », les modifications sont enregistrées et vous êtes renvoyé vers l'[écran d'affichage du contrôle](#show)

* « Annuler », vous êtes renvoyé vers l'[écran d'affichage du contrôle](#show)

## Planifier un contrôle {#plan}

Cet écran permet de planifier un contrôle.

Cet écran contient les informations d'un contrôle :

* Le nom du contrôle ;

* L'objectif du contrôle ;

* La date de planification ;

* La périodicité ; et

* Les responsables de la réalisation du contrôle.

[![Screenshot](images/c5.fr.png)](images/c5.fr.png)

Lorsque vous cliquez sur :

* « Planifier », la date de planification, la récurrence et les responsables sont mis à jour et vous êtes renvoyés vers l'[écran d'affichage du contrôle](#show)

* « Déplanifier », le contrôle est supprimé et vous êtes renvoyés vers la [liste des contrôles](#list)

* « Annuler », vous êtes renvoyés vers l'[écran d'affichage du contrôle](#show)


### Répartir les dates planifiées {#schedule}

La commande

    php artisan deming:schedule-controls

répartit uniformément les dates planifiées des contrôles à réaliser sur les 12 mois à venir, à partir du jour même.

Par défaut, elle affiche seulement les dates actuelles et les nouvelles dates : rien n'est enregistré. Avec `--force`,
les nouvelles dates sont enregistrées en une seule transaction, et chaque contrôle modifié est inscrit dans les
[logs](config.fr.md#logs) au nom de l'utilisateur d'identifiant 1.

#### Options

| Option | Effet |
|--------|-------|
| `--order=interleaved` | Mélange les domaines tout au long de l'année (par défaut) |
| `--order=sequential` | Planifie les domaines l'un après l'autre |
| `--domain="…"` | Seulement les contrôles liés à ce domaine (titre exact) ; peut être répétée |
| `--scope="…"` | Seulement les contrôles de ce périmètre ; peut être répétée |
| `--extra-days=N` | Ajoute N jours (0 à 365) au décalage maximal de chaque contrôle (par défaut : 0) |
| `--force` | Enregistre les nouvelles dates |

Avec `--domain` ou `--scope`, seuls les contrôles retenus sont répartis, sur l'ensemble des 12 mois.

#### Choisir l'ordre {#schedule-order}

Les dates sont réparties uniformément dans les deux cas. `--order` décide seulement **quel contrôle prend quelle date**.

Dans les deux ordres, les contrôles d'un domaine suivent les clauses des mesures de sécurité (`A.5.2` avant `A.5.10`).
Un contrôle lié à plusieurs mesures de sécurité est classé selon le premier domaine et la première clause.

Exemple avec un domaine A de quatre contrôles et un domaine B de deux, de la première date à la dernière :

| Ordre | 1 | 2 | 3 | 4 | 5 | 6 |
|-------|---|---|---|---|---|---|
| `interleaved` | A.1 | B.1 | A.2 | A.3 | B.2 | A.4 |
| `sequential` | A.1 | A.2 | A.3 | A.4 | B.1 | B.2 |

* **`interleaved`** (entrelacé) : chaque domaine est étalé sur toute l'année, en proportion de son nombre de contrôles.
  À choisir pour couvrir régulièrement tous les domaines et répartir le travail entre les équipes tout au long de
  l'année.
* **`sequential`** (séquentiel) : un domaine est terminé avant que le suivant commence, dans l'ordre des titres :
  `27001:2022`, puis `27001:2022-5`, puis `27001:2022-6`. Les contrôles sans mesure de sécurité viennent en dernier.
  À choisir pour traiter un sujet à la fois, ou quand un domaine doit passer avant un autre.

L'ordre est une préférence : chaque contrôle doit aussi rester proche de sa date actuelle (voir ci-dessous). Un contrôle
peut donc passer avant ou après sa place dans l'ordre. `--extra-days` donne plus de marge pour le respecter.

#### Règles

* Chaque contrôle se déplace au plus de la moitié de sa périodicité autour de sa date actuelle : ±6 mois pour un contrôle
  annuel, ±3 mois pour un contrôle semestriel. Pour un nombre de mois impair, la moitié est arrondie à l'inférieur et
  augmentée de 15 jours : ±15 jours pour un contrôle mensuel.
* `--extra-days=N` ajoute N jours à cette limite, avant et après, quelle que soit la périodicité. Avec `--extra-days=60`,
  un contrôle annuel se déplace au plus de 6 mois et 60 jours, et un contrôle mensuel au plus de 75 jours : combinez
  l'option avec `--domain` ou `--scope` pour en limiter l'effet. Les dates restent dans les 12 mois.
* Une date qui tombe un week-end passe au lundi suivant, ou au vendredi précédent si le lundi sort de
  l'intervalle autorisé.
* Les contrôles en retard, hebdomadaires ou ponctuels, ceux sans périodicité ou dont la périodicité dépasse 12 mois, ceux
  planifiés au-delà des 12 mois et ceux pour lesquels aucune date n'a été trouvée ne sont pas déplacés : ils sont listés
  à part.

#### Exemples

Afficher le plan avec les domaines l'un après l'autre :

    php artisan deming:schedule-controls --order=sequential

Enregistrer ce plan :

    php artisan deming:schedule-controls --order=sequential --force

Mieux respecter l'ordre, en autorisant 60 jours de décalage de plus :

    php artisan deming:schedule-controls --order=sequential --extra-days=60

Répartir seulement les contrôles de deux domaines :

    php artisan deming:schedule-controls --domain="27001:2022" --domain="27001:2022-5"

## Réaliser un contrôle {#make}

Cet écran permet de réaliser un contrôle de sécurité.

Cet écran contient :

* Le ou les clauses,

* Le nom du contrôle,

* L'objectif,

* Les données,

* La date de réalisation, la date de planification,

* Les observations du contrôle,

* Une zone pour sauvegarder les preuves (**CTRL+V** permet de coller un fichier ou une capture d'écran),

* Un lien permettant de télécharger la fiche de contrôles,

* Le modèle de calcul appliqué,

* La note,

* Le score,

* Le plan d'action,

* La date du prochaine contrôle

[![Screenshot](images/c3.fr.png)](images/c3.fr.png)

Lorsque vous cliquez sur :

* « Faire », le contrôle est sauvé et un nouveau contrôle est créé à la date planifiée

* « Sauver », le contrôle est sauvé

et vous revenez vers la [liste des contrôles](#list).


## Fiche de contrôle {#sheet}

La fiche de contrôle est un document Word généré par l'application sur base des données du contrôle.

Cette fiche permet de décrire les observations réalisées, d'ajouter des captures d'écran ou des tableaux et de __signer électroniquement__ les observations.

[![Screenshot](images/report3.png)](images/report3.png)

La fiche de contrôle peut être [adaptée](config.fr.md#templates) afin de respecter le modèle de document de votre organisation.
