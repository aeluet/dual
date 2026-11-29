<?php

return [
    'types' => [
        'contract' => 'Contrato / beca',
        'student_commitment' => 'Compromiso del alumno',
        'calendar' => 'Calendario',
        'enrolment_protocol' => 'Protocolo de inscripción',
        'signed_plan' => 'Plan firmado',
        'signed_evaluation' => 'Evaluación firmada',
        'other' => 'Otros',
        'report' => 'Informe del alumno',
        'report_reflections' => 'Informe del alumno (con reflexiones)',
    ],

    // E8
    'panel' => [
        'locked_signed_evaluation' => 'Ficha de la evaluación cerrada (no se puede borrar)',
        'title' => 'Documentos',
        'checklist' => 'Documentos obligatorios',
        'missing' => 'Falta',
        'present' => 'Subido',
        'empty' => 'Todavía no hay documentos.',
        'caption' => 'Documentos del expediente',
        'type' => 'Tipo de documento',
        'file' => 'Fichero',
        'version' => 'Versión',
        'uploaded_at' => 'Subido el',
        'actions' => 'Acciones',
        'previous' => 'versión anterior',
        'download' => 'Descargar',
        'upload_title' => 'Subir un documento',
        'version_hint' => 'Si ya hay un documento de este tipo, se guarda como versión nueva y se conserva el anterior.',
        'file_hint' => 'PDF, DOCX, XLSX, JPG o PNG. Máximo :max MB.',
        'uploading' => 'Subiendo el fichero…',
        'submit' => 'Subir',
        'uploaded' => 'Se ha subido «:type» (versión :version).',
        'deleted' => 'Se ha eliminado el documento.',
        'delete_title' => 'Eliminar el documento',
        'delete_body' => 'Se eliminará «:name» (:type, versión :version) de forma definitiva. Las demás versiones se conservan.',
    ],
    'errors' => [
        'extension' => 'El tipo de fichero no está permitido. Sube un PDF, DOCX, XLSX, JPG o PNG.',
        'size' => 'El fichero está vacío o supera el tamaño máximo.',
        'content' => 'El contenido del fichero no corresponde a su extensión. Guárdalo de nuevo en el formato correcto y vuelve a subirlo.',
    ],
];
