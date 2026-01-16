<?php

require_once "conexion.class.php";

Class Model {
    private $db;

    public function __construct() {
        $conexion = new Conexion();
        $this->db = $conexion->getConexion();
    }

    public function getTables() {
        $sql = "SELECT TABLE_NAME 
                FROM INFORMATION_SCHEMA.TABLES 
                WHERE TABLE_TYPE = 'BASE TABLE'";

        $stmt = $this->db->query($sql);
        return $stmt->fetchAll(PDO::FETCH_COLUMN);
    }

    public function getColumns($tabla) {
        $sql = "SELECT COLUMN_NAME, DATA_TYPE, CHARACTER_MAXIMUM_LENGTH, IS_NULLABLE
                FROM INFORMATION_SCHEMA.COLUMNS 
                WHERE TABLE_NAME = :tabla
                ORDER BY ORDINAL_POSITION";

        $stmt = $this->db->prepare($sql);
        $stmt->execute(['tabla' => $tabla]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    public function getDb() {
        return $this->db;
    }

    public function countRows($tabla) {
        $sql = "SELECT COUNT(*) as total FROM $tabla";
        $stmt = $this->db->query($sql);
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        return $result['total'];
    }

    public function getData($tabla, $columns, $offset, $limit) {
        $columnsString = implode(", ", $columns);
        $sql = "SELECT $columnsString FROM $tabla ORDER BY (SELECT NULL) OFFSET :offset ROWS FETCH NEXT :limit ROWS ONLY";
        $stmt = $this->db->prepare($sql);
        $stmt->bindValue(':offset', (int)$offset, PDO::PARAM_INT);
        $stmt->bindValue(':limit', (int)$limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

}