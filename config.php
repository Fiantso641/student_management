<?php
return [
    'app_name' => 'Gestion des étudiants',

    // TODO: remplace par ton numéro ETU
    'etu' => '',

    // Base SQLite (créée automatiquement au premier lancement)
    'db_path' => __DIR__ . '/database/gestion.sqlite',

    // Compte administrateur créé au premier lancement
    'admin_username' => 'username',      // TODO: ton username administrateur
    'admin_password' => 'ChangeMe123!',  // TODO: change ce mot de passe

    // Comptes de démonstration des autres rôles
    'manager_username' => 'gestionnaire',
    'manager_password' => 'Gestion123!',
    'reader_username' => 'lecteur',
    'reader_password' => 'Lecture123!',

    // Insère 5 étudiants de démonstration au premier lancement (mettre false pour désactiver)
    'seed_demo' => true,
];
