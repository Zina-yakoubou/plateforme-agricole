<?php

return [

    'permissions' => [
        'utilisateurs.voir', 'utilisateurs.gerer',
        'territoires.voir', 'territoires.gerer',
        'campagnes.voir', 'campagnes.gerer', 'campagnes.deployer', 'campagnes.planifier',
        'deploiements.voir', 'deploiements.recevoir', 'planifications.gerer',
        'referentiel.voir', 'referentiel.gerer',
        'saisons.voir', 'saisons.gerer',
        'baremes.voir', 'baremes.gerer',
        'besoins.voir', 'besoins.calculer',
        'equipes.voir', 'equipes.gerer',
        'affectations.voir', 'affectations.gerer',
        'agents.voir', 'agents.gerer',
        'recensements.voir', 'recensements.voir_siens',
        'recensements.saisir', 'recensements.soumettre',
        'recensements.valider', 'recensements.renvoyer',
        'supervision.zones', 'supervision.visites', 'supervision.controler',
        'parametres.gerer', 'journal.voir', 'carte.voir',
        'statistiques.voir', 'questionnaires.gerer',
    ],

    'roles' => [

        'Administrateur' => ['*'],

        'DPA' => [
            'territoires.voir', 'campagnes.voir',
            'deploiements.voir', 'deploiements.recevoir', 'planifications.gerer',
            'referentiel.voir', 'saisons.voir',
            'baremes.voir', 'baremes.gerer',
            'besoins.voir', 'besoins.calculer',
            'equipes.voir', 'equipes.gerer',
            'affectations.voir', 'affectations.gerer',
            'agents.voir', 'agents.gerer',
            'recensements.voir', 'carte.voir', 'statistiques.voir',
        ],

        'Superviseur' => [
            'territoires.voir', 'besoins.voir',
            'equipes.voir', 'affectations.voir',
            'recensements.voir', 'recensements.valider', 'recensements.renvoyer',
            'supervision.zones', 'supervision.visites', 'supervision.controler',
            'carte.voir',
        ],

        'Agent' => [
            'territoires.voir', 'affectations.voir',
            'recensements.voir_siens', 'recensements.saisir', 'recensements.soumettre',
        ],
    ],
];