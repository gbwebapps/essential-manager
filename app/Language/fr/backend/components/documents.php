<?php declare(strict_types = 1);

return [
    'title' => 'Documents',
    'buttons' => [
        'select' => 'Sélectionner des documents',
        'save' => 'Enregistrer les documents',
        'reload' => 'Recharger la liste',
        'download' => 'Télécharger',
        'delete' => 'Supprimer',
        'remove' => 'Retirer',
    ],
    'labels' => [
        'drop' => 'Déposez les documents pour les charger.',
        'empty' => 'Aucun document disponible.',
        'name' => 'Nom',
        'size' => 'Taille',
        'actions' => 'Actions',
    ],
    'errors' => [
        'cleanup' => 'Suppression enregistrée, mais certains fichiers n’ont pas pu être supprimés du serveur. Contactez un administrateur.',
        'type' => 'Seuls les documents PDF, DOCX et ODT valides sont autorisés.',
        'size' => 'Taille maximale : {0} Ko par document.',
        'count' => 'Vous pouvez charger au maximum {0} documents à la fois.',
        'upload' => 'Le document n’a pas pu être chargé.',
        'required' => 'Sélectionnez au moins un document.',
        'validation' => 'Vérifiez les documents sélectionnés.',
        'request' => 'Requête non valide.',
        'operation' => 'L’opération sur les documents a échoué.',
    ],
    'messages' => [
        'saved' => 'Documents enregistrés.',
        'deleted' => 'Document supprimé.',
        'confirmDelete' => 'Supprimer ce document ?',
    ],
];
