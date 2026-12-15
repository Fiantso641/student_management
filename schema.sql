PRAGMA foreign_keys = ON;

CREATE TABLE IF NOT EXISTS commandes (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    client TEXT NOT NULL,
    montant INTEGER NOT NULL,
    statut TEXT NOT NULL DEFAULT 'en_attente',
    date_cmd TEXT NOT NULL
);
