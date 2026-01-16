<?php

header('Access-Control-Allow-Origin: *');
header("Access-Control-Allow-Headers: X-API-KEY, Origin, X-Requested-With, Content-Type, Accept, Access-Control-Request-Method");
header("Access-Control-Allow-Methods: GET, POST, OPTIONS, PUT, DELETE");
header("Allow: GET, POST, OPTIONS, PUT, DELETE");

require_once 'procesar/conexion.class.php';
require_once 'procesar/controller.php';

set_time_limit(0);
ini_set('memory_limit', '512M');

$success = false;
$message = [];

if (!isset($_GET['tabla']) || $_GET['tabla'] == '') {
    echo 'No se ha especificado la tabla a extraer.';
} else {
    
    $mapeoTipos = [
        // Tipos de texto y fechas (se tratan como strings en PHP)
        'char'      => 'string',
        'varchar'   => 'string',
        'nvarchar'  => 'string',
        'datetime'  => 'string',
        'datetime2' => 'string',
        'varbinary' => 'string', // Los datos binarios se reciben como string de bytes
        'nchar' => 'string',
        // Tipos numéricos enteros
        'int'       => 'int',
        'bigint'    => 'int',
        'bit' => 'string',
        // Tipos numéricos decimales o exactos
        'numeric'   => 'float' // Se usa float o string para evitar pérdida de precisión
    ]; 

    $con = new Conexion();
    $db = $con->getConexion();

    $tablaObjetivo = $_GET['tabla'];

    $controller = new Controller(new Model());
    $columnas = $controller->listarColumnas($tablaObjetivo);

    echo "<h3>Columnas de la tabla: $tablaObjetivo</h3>";

    $arr = [];
    $arrColumnsTypes = [];
    $not = [
        'Expedientes' => ['local', 'nube', 'fecha_sincronizacion_en_nube', 'fecha_sincronizacion_local', 'expediente_id', 'pdfdigital']
    ];

    echo "<table border='1'>
            <tr>
                <th>Nombre</th>
                <th>Tipo de Dato</th>
                <th>Longitud Máxima</th>
                <th>Permite Nulos</th>
            </tr>";    

    foreach ($columnas as $columna) {
        echo "<tr>
                <td>{$columna['COLUMN_NAME']}</td>
                <td>{$columna['DATA_TYPE']}</td>
                <td>{$columna['CHARACTER_MAXIMUM_LENGTH']}</td>
                <td>{$columna['IS_NULLABLE']}</td>
              </tr>";

        if (isset($not[$tablaObjetivo])) {
            if (in_array($columna['COLUMN_NAME'], $not[$tablaObjetivo])) continue;
        }
        $arr[] = $columna['COLUMN_NAME'];
        $arrColumnsTypes[$columna['COLUMN_NAME']] = $mapeoTipos[$columna['DATA_TYPE']];
    }
    echo "</table>";

    $columnsString = implode(", ", $arr);

    $page = 1;
    $per_page = 50000;
    $delimitador = "|";
    $encapsulador = '"';

    $sqlSelect = "SELECT $columnsString FROM $tablaObjetivo";

    
    $total = $controller->total($tablaObjetivo);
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
        
        $tablaObjetivo = mb_strtolower($tablaObjetivo);
        $rutaMigracion = 'C:/migracion/'.$tablaObjetivo; // Usamos "/" porque PHP lo entiende mejor en Windows

        if (!is_dir($rutaMigracion)) {

            if (mkdir($rutaMigracion, 0777, true)) {
                echo "Carpeta creada con éxito: $rutaMigracion <br>";
            } else {
                die("Error: No se pudo crear la carpeta en la raíz del disco C. Revisa los permisos de administrador.");
            }
        }

        
        $nombreArchivo = "{$rutaMigracion}/export_{$tablaObjetivo}_{$page}.csv";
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
}
