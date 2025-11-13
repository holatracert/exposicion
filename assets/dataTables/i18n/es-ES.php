<?php
/**
 * Archivo de idioma español para DataTables
 * Sirve el contenido JSON con headers correctos
 */

// Configurar headers para JSON
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: public, max-age=3600'); // Cache por 1 hora
header('Access-Control-Allow-Origin: *');

// Evitar que el navegador cache el archivo en desarrollo
if (defined('DEBUG_MODE') && DEBUG_MODE) {
    header('Cache-Control: no-cache, no-store, must-revalidate');
    header('Pragma: no-cache');
    header('Expires: 0');
}

// Contenido JSON del idioma español
echo json_encode([
    "sProcessing" => "Procesando...",
    "sLengthMenu" => "Mostrar _MENU_ registros",
    "sZeroRecords" => "No se encontraron resultados",
    "sEmptyTable" => "Ningún dato disponible en esta tabla",
    "sInfo" => "Mostrando registros del _START_ al _END_ de un total de _TOTAL_ registros",
    "sInfoEmpty" => "Mostrando registros del 0 al 0 de un total de 0 registros",
    "sInfoFiltered" => "(filtrado de un total de _MAX_ registros)",
    "sInfoPostFix" => "",
    "sSearch" => "Buscar:",
    "sUrl" => "",
    "sInfoThousands" => ",",
    "sLoadingRecords" => "Cargando...",
    "sFirst" => "Primero",
    "sLast" => "Último",
    "sNext" => "Siguiente",
    "sPrevious" => "Anterior",
    "sSortAscending" => ": Activar para ordenar la columna de manera ascendente",
    "sSortDescending" => ": Activar para ordenar la columna de manera descendente",
    "oPaginate" => [
        "sFirst" => "Primero",
        "sLast" => "Último",
        "sNext" => "Siguiente",
        "sPrevious" => "Anterior"
    ],
    "oAria" => [
        "sSortAscending" => ": Activar para ordenar la columna de manera ascendente",
        "sSortDescending" => ": Activar para ordenar la columna de manera descendente"
    ],
    "buttons" => [
        "copy" => "Copiar",
        "colvis" => "Visibilidad",
        "collection" => "Colección",
        "colvisRestore" => "Restaurar visibilidad",
        "copyKeys" => "Presiona ctrl o u2318 + C para copiar los datos de la tabla al portapapeles del sistema. <br /> <br /> Para cancelar, haz clic en este mensaje o presiona escape.",
        "copySuccess" => [
            "1" => "Copiada 1 fila al portapapeles",
            "_" => "Copiadas %d filas al portapapeles"
        ],
        "copyTitle" => "Copiar al portapapeles",
        "csv" => "CSV",
        "excel" => "Excel",
        "pageLength" => [
            "-1" => "Mostrar todas las filas",
            "_" => "Mostrar %d filas"
        ],
        "pdf" => "PDF",
        "print" => "Imprimir",
        "renameState" => "Cambiar nombre",
        "updateState" => "Actualizar",
        "createState" => "Crear Estado",
        "removeAllStates" => "Remover Estados",
        "removeState" => "Remover",
        "savedStates" => "Estados Guardados",
        "stateRestore" => "Estado %d"
    ],
    "autoFill" => [
        "cancel" => "Cancelar",
        "fill" => "Llenar todas las celdas con <i>%d</i>",
        "fillHorizontal" => "Llenar celdas horizontalmente",
        "fillVertical" => "Llenar celdas verticalmente",
        "info" => "Ejemplo de llenado automático"
    ],
    "searchPanes" => [
        "collapse" => "Colapsar todo",
        "count" => "{total}",
        "countFiltered" => "{shown} ({total})",
        "emptyPanes" => "Sin paneles de búsqueda",
        "loadMessage" => "Cargando paneles de búsqueda...",
        "title" => "Filtros Activos - %d",
        "clearMessage" => "Limpiar todo",
        "collapseMessage" => "Colapsar todo"
    ],
    "searchBuilder" => [
        "add" => "Añadir Condición",
        "button" => [
            "0" => "Constructor de Búsqueda",
            "_" => "Constructor de Búsqueda (%d)"
        ],
        "clearAll" => "Limpiar Todo",
        "condition" => "Condición",
        "conditions" => [
            "date" => [
                "after" => "Después",
                "before" => "Antes",
                "between" => "Entre",
                "empty" => "Vacío",
                "equals" => "Igual",
                "not" => "No",
                "notBetween" => "No Entre",
                "notEmpty" => "No Vacío"
            ],
            "number" => [
                "between" => "Entre",
                "empty" => "Vacío",
                "equals" => "Igual",
                "gt" => "Mayor Que",
                "gte" => "Mayor o Igual a",
                "lt" => "Menor Que",
                "lte" => "Menor o Igual a",
                "not" => "No",
                "notBetween" => "No Entre",
                "notEmpty" => "No Vacío"
            ],
            "string" => [
                "contains" => "Contiene",
                "empty" => "Vacío",
                "endsWith" => "Termina En",
                "equals" => "Igual",
                "not" => "No",
                "notEmpty" => "No Vacío",
                "startsWith" => "Empieza Con"
            ],
            "array" => [
                "equals" => "Igual",
                "empty" => "Vacío",
                "contains" => "Contiene",
                "not" => "No",
                "notEmpty" => "No Vacío",
                "without" => "Sin"
            ]
        ],
        "data" => "Data",
        "deleteTitle" => "Eliminar regla de filtrado",
        "leftTitle" => "Criterios anulados",
        "logicAnd" => "Y",
        "logicOr" => "O",
        "rightTitle" => "Criterios de sangría",
        "title" => [
            "0" => "Constructor de Búsqueda",
            "_" => "Constructor de Búsqueda (%d)"
        ],
        "value" => "Valor"
    ],
    "select" => [
        "rows" => [
            "0" => "",
            "1" => "%d fila seleccionada",
            "_" => "%d filas seleccionadas"
        ],
        "cells" => [
            "1" => "1 celda seleccionada",
            "_" => "%d celdas seleccionadas"
        ],
        "columns" => [
            "1" => "1 columna seleccionada",
            "_" => "%d columnas seleccionadas"
        ]
    ],
    "thousands" => ".",
    "datetime" => [
        "previous" => "Anterior",
        "next" => "Próximo",
        "hours" => "Horas",
        "minutes" => "Minutos",
        "seconds" => "Segundos",
        "unknown" => "-",
        "amPm" => ["AM", "PM"],
        "weekdays" => [
            "Dom", "Lun", "Mar", "Mié", "Jue", "Vie", "Sáb"
        ],
        "months" => [
            "Enero", "Febrero", "Marzo", "Abril", "Mayo", "Junio",
            "Julio", "Agosto", "Septiembre", "Octubre", "Noviembre", "Diciembre"
        ]
    ],
    "editor" => [
        "close" => "Cerrar",
        "create" => [
            "button" => "Nuevo",
            "title" => "Crear Nuevo Registro",
            "submit" => "Crear"
        ],
        "edit" => [
            "button" => "Editar",
            "title" => "Editar Registro",
            "submit" => "Actualizar"
        ],
        "remove" => [
            "button" => "Eliminar",
            "title" => "Eliminar Registro",
            "submit" => "Eliminar",
            "confirm" => [
                "_" => "¿Está seguro que desea eliminar %d filas?",
                "1" => "¿Está seguro que desea eliminar 1 fila?"
            ]
        ],
        "error" => [
            "system" => "Ha ocurrido un error en el sistema (<a target=\"_blank\" href=\"/docs/tech/errors/\">Más información</a>)."
        ],
        "multi" => [
            "title" => "Múltiples Valores",
            "info" => "Los elementos seleccionados contienen diferentes valores para este registro. Para editar y establecer todos los elementos de este registro con el mismo valor, hacer clic o tocar aquí, de lo contrario conservarán sus valores individuales.",
            "restore" => "Deshacer Cambios",
            "noMulti" => "Este registro puede ser editado individualmente, pero no como parte de un grupo."
        ]
    ],
    "decimal" => ","
], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
?>
