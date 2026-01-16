<?php

require_once 'procesar/controller.php';

if (!isset($_GET['tabla']) || $_GET['tabla'] == '') {
    echo 'No se ha especificado la tabla a extraer.';
}else{

    $tablaObjetivo = $_GET['tabla'];
    $tabla = mb_strtolower($tablaObjetivo);

    $rutaCarpeta = 'C:/migracion/'.$tabla;
    $archivoSalidaSql = 'C:/migracion/' . $tabla . '.sql';
    $tablaPostgres = 'public.'.$tabla;

    try {
        $arr = [];
        $not = [
            'Expedientes' => ['local', 'nube', 'fecha_sincronizacion_en_nube', 'fecha_sincronizacion_local', 'expediente_id', 'pdfdigital']
        ];

        $controller = new Controller(new Model());
        $columnas = $controller->listarColumnas($tablaObjetivo);

        foreach ($columnas as $columna) {
            if (isset($not[$tablaObjetivo])) {
                if (in_array($columna['COLUMN_NAME'], $not[$tablaObjetivo])) continue;
            }
            $arr[] = $columna['COLUMN_NAME'];
            
        }

        $columnsString = implode(", ", $arr);

        

        $archivos = new DirectoryIterator($rutaCarpeta);

        $sqlFinal = "BEGIN;\n"; // Iniciar una sola transacción para que sea más rápido
        $count = 0;
        foreach ($archivos as $fileinfo) {
            if (!$fileinfo->isDot() && $fileinfo->isFile() && $fileinfo->getExtension() === 'csv') {
                
                $nombreArchivo = $fileinfo->getFilename();
                $rutaCompleta = $fileinfo->getPathname();
                
                echo "Archivo encontrado: $nombreArchivo <br>";
                
                $rutaLimpia = str_replace('\\', '/', $rutaCompleta);
                
                echo "Preparando comando COPY para el archivo: $rutaLimpia<br>";
                //$sqlFinal .= "COPY $tablaPostgres FROM '$rutaLimpia' WITH (FORMAT csv, DELIMITER '|', QUOTE '\"', HEADER true, ENCODING 'UTF8', NULL '');\n";
                $sqlFinal .= "\copy $tablaPostgres ($columnsString) FROM '$rutaLimpia' WITH (FORMAT csv, DELIMITER '|', QUOTE '\"', HEADER true, ENCODING 'UTF8', NULL '');\n";
                $count++;
            }
        }

        $sqlFinal .= "COMMIT;";

        // Guardar los comandos en un archivo
        file_put_contents($archivoSalidaSql, $sqlFinal);

        echo "Listo! Se ha creado el archivo $archivoSalidaSql con " . $count . " comandos COPY.";
    } catch (Exception $e) {
        echo "Error al abrir la carpeta: " . $e->getMessage();
    }    

        
}