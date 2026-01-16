<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Document</title>
</head>
<body>

<?php

require_once 'procesar/controller.php';


$controller = new Controller(new Model());
$tables = $controller->listarTablas();

echo "
<table border='1'>
    <tr>
        <th>Tabla</th>
        <th>Acciones</th>
    </tr>";

foreach ($tables as $table) {
    echo "
    <tr>
        <td>{$table}</td>
        <td>
            <button type='button' class='extraer' tabla='{$table}'>Extraer</button>
            <button type='button' class='generar_script' tabla='{$table}'>Generar script Postgresql</button>
        </td>
    </tr>";
}

echo "
</table>";

?>
<script src='js/main.js'></script>   
</body>
</html>

<?php


/*
exit(0);

$tablaObjetivo = 'Expedientes';

$sql = "SELECT COLUMN_NAME, DATA_TYPE, CHARACTER_MAXIMUM_LENGTH, IS_NULLABLE
            FROM INFORMATION_SCHEMA.COLUMNS 
            WHERE TABLE_NAME = :tabla
            ORDER BY ORDINAL_POSITION";

$stmt = $db->prepare($sql);
$stmt->execute(['tabla' => $tablaObjetivo]);

echo "<h3>Columnas de la tabla: $tablaObjetivo</h3>";

echo "<table border='1'>
            <tr>
                <th>Nombre</th>
                <th>Tipo de Dato</th>
                <th>Longitud Máxima</th>
                <th>Permite Nulos</th>
            </tr>";
$columnas = $stmt->fetchAll(PDO::FETCH_ASSOC);

foreach ($columnas as $columna) {
    echo "<tr>
                <td>{$columna['COLUMN_NAME']}</td>
                <td>{$columna['DATA_TYPE']}</td>
                <td>{$columna['CHARACTER_MAXIMUM_LENGTH']}</td>
                <td>{$columna['IS_NULLABLE']}</td>
              </tr>";
}
echo "</table>";

$mapeoTipos = [
    // Tipos de texto y fechas (se tratan como strings en PHP)
    'char'      => 'string',
    'varchar'   => 'string',
    'datetime'  => 'string',
    'datetime2' => 'string',
    'varbinary' => 'string', // Los datos binarios se reciben como string de bytes

    // Tipos numéricos enteros
    'int'       => 'int',
    'bigint'    => 'int',

    // Tipos numéricos decimales o exactos
    'numeric'   => 'float' // Se usa float o string para evitar pérdida de precisión
];

$arr = [];
$arrColumnsTypes = [];
$not = [
    'Expedientes' => ['local', 'nube', 'fecha_sincronizacion_en_nube', 'fecha_sincronizacion_local', 'expediente_id', 'pdfdigital']
];
foreach ($columnas as $columna) {
    if (in_array($columna['COLUMN_NAME'], $not[$tablaObjetivo])) continue;
    $arr[] = $columna['COLUMN_NAME'];
    $arrColumnsTypes[$columna['COLUMN_NAME']] = $mapeoTipos[$columna['DATA_TYPE']];
}

$columnsString = implode(", ", $arr);

$page = 1;
$per_page = 50000;
$delimitador = "|";
$encapsulador = '"';

$sqlSelect = "SELECT $columnsString FROM $tablaObjetivo";

$sqlCount = "SELECT COUNT(*) as total FROM $tablaObjetivo";
$stmt = $db->query($sqlCount);
$total = $stmt->fetch(PDO::FETCH_ASSOC)['total'];
$pages = ceil($total / $per_page);


echo "Total registros: $total<br>";
echo "Total páginas: $pages<br>";

echo "";
for ($page = 1; $page <= $pages; $page++) {
    echo "Procesando página: $page<br>";
    $offset = ($page - 1) * $per_page;
    $next = $per_page;
    $sqlSelectPaginated = "$sqlSelect ORDER BY 1 OFFSET :offset ROWS FETCH NEXT :next ROWS ONLY";
    $stmt = $db->prepare($sqlSelectPaginated);
    $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);

    $stmt->bindValue(':next', $next, PDO::PARAM_INT);
    $stmt->execute();

    $rutaMigracion = 'C:/migracion'; // Usamos "/" porque PHP lo entiende mejor en Windows

    if (!is_dir($rutaMigracion)) {
        
        if (mkdir($rutaMigracion, 0777, true)) {
            echo "Carpeta creada con éxito: $rutaMigracion <br>";
        } else {
            die("Error: No se pudo crear la carpeta en la raíz del disco C. Revisa los permisos de administrador.");
        }
    }

    $nombreArchivo = "{$rutaMigracion}/{$tablaObjetivo}/export_{$tablaObjetivo}_{$page}.csv";
    $fp = fopen($nombreArchivo, 'w');

    $primeraFila = true;
    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {

        if ($primeraFila) {
            fputcsv($fp, array_keys($row), $delimitador, $encapsulador);
            $primeraFila = false;
        }

        foreach ($arrColumnsTypes as $colName => $colType) {
            if ($row[$colName] === null) {
                $row[$colName] = null; // fputcsv pondrá || (campo vacío)
                continue;
            }

            // 2. Formateo según tipo
            if ($colType === 'string') {
                // Limpiamos saltos de línea y quitamos espacios extras
                $row[$colName] = str_replace(["\r", "\n"], " ", trim($row[$colName]));
            } elseif ($colType === 'int') {
                $row[$colName] = (int)$row[$colName];
            } elseif ($colType === 'float') {
                // Aseguramos que el decimal use punto (.) y no coma (,)
                $row[$colName] = (float)$row[$colName];
            }
        }

        fputcsv($fp, $row, $delimitador, $encapsulador);
    }

    fclose($fp);
    $stmt->closeCursor();
    echo "Archivo {$nombreArchivo} creado con éxito.<br>";
}

*/