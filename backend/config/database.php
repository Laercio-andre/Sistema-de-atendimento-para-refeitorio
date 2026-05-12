<?php
// ============================================================
//  backend/config/database.php
// ============================================================

define('DB_HOST',     getenv('DB_HOST')     ?: 'localhost');
define('DB_PORT',     getenv('DB_PORT')     ?: '3306');
define('DB_NAME',     getenv('DB_NAME')     ?: 'refeitorio_db');
define('DB_USER',     getenv('DB_USER')     ?: 'refeitorio');
define('DB_PASS',     getenv('DB_PASS')     ?: 'SenhaSegura123!');
define('JWT_SECRET', '8ccd3b6d3ec1d03a6aed379da2fedcadcafeeaa5c550a2dafe90add3d5916c0b');
define('DB_CHARSET',  'utf8mb4');

//define('JWT_SECRET',  getenv('JWT_SECRET')  ?: 'CHANGE_THIS_SECRET_IN_PRODUCTION_32CHARS');
define('JWT_EXPIRY',  3600 * 8);            // 8 horas
define('APP_ENV',     getenv('APP_ENV')     ?: 'production');
define('BASE_URL',    getenv('BASE_URL')    ?: 'http://localhost');

class Database {
    private static ?PDO $instance = null;

    public static function getInstance(): PDO {
        if (self::$instance === null) {
            $dsn = sprintf(
                'mysql:host=%s;port=%s;dbname=%s;charset=%s',
                DB_HOST, DB_PORT, DB_NAME, DB_CHARSET
            );
            try {
                self::$instance = new PDO($dsn, DB_USER, DB_PASS, [
                    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    PDO::ATTR_EMULATE_PREPARES   => false,
                ]);
            } catch (PDOException $e) {
                http_response_code(503);
                echo json_encode(['error' => 'Erro de ligação à base de dados.']);
                exit;
            }
        }
        return self::$instance;
    }
}
