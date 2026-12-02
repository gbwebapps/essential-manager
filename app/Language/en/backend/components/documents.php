<?php declare(strict_types = 1);

return [
    'title' => 'Documents',
    'buttons' => [
        'select' => 'Select documents',
        'save' => 'Save documents',
        'reload' => 'Reload list',
        'download' => 'Download',
        'delete' => 'Delete',
        'remove' => 'Remove',
    ],
    'labels' => [
        'drop' => 'Drop documents to upload.',
        'empty' => 'No documents available.',
        'name' => 'Name',
        'size' => 'Size',
        'actions' => 'Actions',
    ],
    'errors' => [
        'cleanup' => 'Deletion recorded, but some files could not be removed from the server. Contact an administrator.',
        'type' => 'Only valid PDF, DOCX and ODT documents are allowed.',
        'size' => 'Maximum size: {0} KB per document.',
        'count' => 'You can upload at most {0} documents at a time.',
        'upload' => 'The document could not be uploaded.',
        'required' => 'Select at least one document.',
        'validation' => 'Check the selected documents.',
        'request' => 'Invalid request.',
        'operation' => 'The document operation failed.',
    ],
    'messages' => [
        'saved' => 'Documents saved.',
        'deleted' => 'Document deleted.',
        'confirmDelete' => 'Delete this document?',
    ],
];
