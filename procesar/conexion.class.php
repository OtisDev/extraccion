<?php

class Conexion {
    private $host = "SERVER03";
    private $db = "TDOCUMENTARIO_01";
    private $user = "tramite_test";
    private $pass = "mdnch*2025";
    
    private $conexion;

    public function __construct() {
        $dsn = "sqlsrv:server=$this->host;Database=$this->db";
        $options = [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::SQLSRV_ATTR_ENCODING => PDO::SQLSRV_ENCODING_UTF8,
            PDO::ATTR_EMULATE_PREPARES => false,
            PDO::SQLSRV_ATTR_DIRECT_QUERY => true
        ];
        
        try {
            $this->conexion = new PDO($dsn, $this->user, $this->pass, $options);
        } catch (PDOException $e) {
            throw new PDOException($e->getMessage(), (int)$e->getCode());
        }
    }

    public function getConexion() {
        return $this->conexion;
    }
}