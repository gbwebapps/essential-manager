<?php declare(strict_types = 1);

return [
    'title' => 'Documentos',
    'buttons' => [
        'select' => 'Seleccionar documentos',
        'save' => 'Guardar documentos',
        'reload' => 'Recargar lista',
        'download' => 'Descargar',
        'delete' => 'Eliminar',
        'remove' => 'Quitar',
    ],
    'labels' => [
        'drop' => 'Arrastra los documentos para cargarlos.',
        'empty' => 'No hay documentos.',
        'name' => 'Nombre',
        'size' => 'Tamaño',
        'actions' => 'Acciones',
    ],
    'errors' => [
        'cleanup' => 'Eliminación registrada, pero algunos archivos no se pudieron eliminar del servidor. Contacta con un administrador.',
        'type' => 'Solo se permiten documentos PDF, DOCX y ODT válidos.',
        'size' => 'Tamaño máximo: {0} KB por documento.',
        'count' => 'Puedes cargar como máximo {0} documentos a la vez.',
        'upload' => 'No se pudo cargar el documento.',
        'required' => 'Selecciona al menos un documento.',
        'validation' => 'Revisa los documentos seleccionados.',
        'request' => 'Solicitud no válida.',
        'operation' => 'La operación con los documentos ha fallado.',
    ],
    'messages' => [
        'saved' => 'Documentos guardados.',
        'deleted' => 'Documento eliminado.',
        'confirmDelete' => '¿Eliminar este documento?',
    ],
];
