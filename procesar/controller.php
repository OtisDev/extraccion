<?php

require_once "model.php";

class Controller
{
    private $model;

    public function __construct(Model $model)
    {
        $this->model = $model;
    }

    public function listarTablas()
    {
        return $this->model->getTables();
    }

    public function listarColumnas($tabla)
    {
        return $this->model->getColumns($tabla);
    }

    public function total($tabla){
        return $this->model->countRows($tabla);
    }

    public function extraerDatos($tabla, $columnas = [])
    {
        $mapeoTipos = [
            // Tipos de texto y fechas (se tratan como strings en PHP)
            'char'      => 'string',
            'varchar'   => 'string',
            'nvarchar'  => 'string',
            'datetime'  => 'string',
            'datetime2' => 'string',
            'varbinary' => 'string', // Los datos binarios se reciben como string de bytes

            // Tipos numéricos enteros
            'int'       => 'int',
            'bigint'    => 'int',

            // Tipos numéricos decimales o exactos
            'numeric'   => 'float' // Se usa float o string para evitar pérdida de precisión
        ];

        $arrColumns = [];
        $arrColumnsTypes = [];
        $not = [
            'Expedientes' => ['local', 'nube', 'fecha_sincronizacion_en_nube', 'fecha_sincronizacion_local', 'expediente_id', 'pdfdigital']
        ];
        foreach ($columnas as $columna) {
            if(isset($not[$tabla])){
                if (in_array($columna['COLUMN_NAME'], $not[$tabla])) continue;
            }
            
            $arrColumns[] = $columna['COLUMN_NAME'];
            $arrColumnsTypes[$columna['COLUMN_NAME']] = $mapeoTipos[$columna['DATA_TYPE']];
        }

        $page = 1;
        $per_page = 50000;
        $delimitador = "|";
        $encapsulador = '"';

        $total = $this->model->countRows($tabla);
        $pages = ceil($total / $per_page);

        for ($page = 1; $page <= $pages; $page++) {
            $offset = ($page - 1) * $per_page;
            $next = $per_page;

            $rutaMigracion = 'C:/migracion/'. $tabla; // Usamos "/" porque PHP lo entiende mejor en Windows

            if (!is_dir($rutaMigracion)) {

                if (mkdir($rutaMigracion, 0777, true)) {
                    echo "Carpeta creada con éxito: $rutaMigracion <br>";
                } else {
                    die("Error: No se pudo crear la carpeta en la raíz del disco C. Revisa los permisos de administrador.");
                }
            }

            $nombreArchivo = "{$rutaMigracion}/export_{$tabla}_{$page}.csv";
            $fp = fopen($nombreArchivo, 'w');

            $primeraFila = true;

            $data = $this->model->getData($tabla, $arrColumns, $offset, $next);

            while ($data) {
                $row = $data;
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

        }
    }
}
