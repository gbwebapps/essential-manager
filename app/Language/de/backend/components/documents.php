<?php declare(strict_types = 1);

return [
    'title' => 'Dokumente',
    'buttons' => [
        'select' => 'Dokumente auswählen',
        'save' => 'Dokumente speichern',
        'reload' => 'Liste neu laden',
        'download' => 'Herunterladen',
        'delete' => 'Löschen',
        'remove' => 'Entfernen',
    ],
    'labels' => [
        'drop' => 'Dokumente zum Hochladen hier ablegen.',
        'empty' => 'Keine Dokumente vorhanden.',
        'name' => 'Name',
        'size' => 'Größe',
        'actions' => 'Aktionen',
    ],
    'errors' => [
        'cleanup' => 'Löschung gespeichert, aber einige Dateien konnten nicht vom Server entfernt werden. Wenden Sie sich an einen Administrator.',
        'type' => 'Nur gültige PDF-, DOCX- und ODT-Dokumente sind erlaubt.',
        'size' => 'Maximale Größe: {0} KB pro Dokument.',
        'count' => 'Sie können höchstens {0} Dokumente gleichzeitig hochladen.',
        'upload' => 'Das Dokument konnte nicht hochgeladen werden.',
        'required' => 'Wählen Sie mindestens ein Dokument aus.',
        'validation' => 'Prüfen Sie die ausgewählten Dokumente.',
        'request' => 'Ungültige Anfrage.',
        'operation' => 'Der Dokumentvorgang ist fehlgeschlagen.',
    ],
    'messages' => [
        'saved' => 'Dokumente gespeichert.',
        'deleted' => 'Dokument gelöscht.',
        'confirmDelete' => 'Dieses Dokument löschen?',
    ],
];
