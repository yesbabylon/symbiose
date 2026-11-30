<?php
/*
    This file is part of Symbiose Community Edition <https://github.com/yesbabylon/symbiose>
    Some Rights Reserved, Yesbabylon SRL, 2020-2026
    Licensed under GNU AGPL 3 license <http://www.gnu.org/licenses/>
*/

use timetrack\TimeEntry;

$descriptions_by_entry_id = [
    2676 => 'Revue complémentaire de la pull request avant intégration',
    2671 => 'Vérifications et suivi du passage du paiement d\'une réservation',
    2667 => 'Vérification de la suppression de CustomerType et adaptation des références résiduelles dans le frontend',
    2669 => 'Vérification des tâches terminées dans Jira, mise à jour de l\'instance et communication',
    2664 => 'Coordination préalable au déploiement et vérification de la version installée sur le serveur',
    2662 => 'Intervention complémentaire sur la gestion conditionnelle des traductions',
    2693 => 'Activation de l\'authentification multifacteur pour les utilisateurs de Han-sur-Lesse et suivi',
    2682 => 'Suivi de l\'avancement et récapitulatif des prochaines actions et échéances',
    2675 => 'Déploiement de la gestion des paramètres spécifiques aux utilisateurs et centres de gestion',
    2661 => 'Revue technique de la pull request avant intégration',
    2663 => 'Nettoyage des valeurs traduites associées à des paramètres non multilingues',
    2635 => 'Ajout d\'un contrôle du centre de gestion lors de la réconciliation manuelle d\'un virement et retour utilisateur',
    2691 => 'Revue du backlog et coordination des déploiements',
    2692 => 'Investigation et correction des anomalies d\'authentification et de permissions de session, tests',
    2688 => 'Adaptation de la sélection du destinataire en donnant la priorité au contact de type contrat',
    2652 => 'Poursuite de l\'adaptation des packages Identity vers Valrance (hors Sale)',
    2404 => 'Intégration de la protection MFA pour l\'accès aux données personnelles des hôtes',
    2690 => 'Correction des incohérences dans le calcul des variations de quantité',
    2684 => 'Traitement des retours utilisateurs et création d\'un ticket de suivi',
    2406 => 'Développement de la vue de consultation des hôtes et de l\'export groupé des listes d\'hébergement',
    2685 => 'Ajout d\'un indicateur de complétude des listes d\'hôtes, déploiement en production et tests',
    2670 => 'Harmonisation des contrôleurs au moyen de config_format-php',
    2665 => 'Implémentation de la gestion conditionnelle des traductions selon la configuration is_multilang',
    2666 => 'Analyse des possibilités de purge des données historiques de réservation selon leur durée de conservation',
    2677 => 'Extension de la gestion des paramètres par utilisateur, centre de gestion et organisation ; adaptation de l\'AuthManager pour les modes OTP e-mail et application d\'authentification',
    2643 => 'Tests d\'intégration de l\'authentification par e-mail sur DiscopeTest et correction des anomalies',
    2311 => 'Implémentation de la classe TOTP et du mécanisme de génération des clés d\'authentification',
    2307 => 'Analyse technique et préparation de l\'implémentation du mécanisme TOTP',
    2657 => 'Adaptation des packages Identity vers Valrance (hors Sale)',
    2659 => 'Suppression de la méthode _resetPrice dans Booking, BookingLineGroup et BookingLine',
    2405 => 'Poursuite du développement de la vue de consultation des hôtes et de la génération des archives ZIP contenant les exports XLSX',
    2645 => 'Déploiement en environnements de test local et DiscopeTest, corrections et validation fonctionnelle',
    2494 => 'Implémentation du mécanisme d\'authentification par code à usage unique envoyé par e-mail (OTP)'
];

foreach($descriptions_by_entry_id as $entry_id => $description) {
    TimeEntry::id($entry_id)->update(['description' => $description]);
}
