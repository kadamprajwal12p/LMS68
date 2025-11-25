<?php
/**
 * Database Configuration
 * Loads credentials from environment variables (Replit) or constants (cPanel)
 */

require_once __DIR__ . '/load_env.php';

// =============================================================================
// DATABASE CREDENTIALS - Load from Environment Variables
// =============================================================================

define('DB_HOST', getenv('MYSQL_HOST') ?: 'localhost');
define('DB_NAME', getenv('MYSQL_DATABASE') ?: 'your_database_name');
define('DB_USER', getenv('MYSQL_USER') ?: 'your_database_user');
define('DB_PASSWORD', getenv('MYSQL_PASSWORD') ?: 'your_secure_password_here');
define('DB_PORT', getenv('MYSQL_PORT') ?: '3306');
define('DB_CHARSET', 'utf8mb4');

// =============================================================================
// DO NOT EDIT BELOW THIS LINE (unless you know what you're doing)
// =============================================================================

/**
 * Get database configuration
 * Returns database credentials from constants defined above
 */
function getDbConfig() {
    return [
        'host' => DB_HOST,
        'dbname' => DB_NAME,
        'username' => DB_USER,
        'password' => DB_PASSWORD,
        'port' => DB_PORT,
        'charset' => DB_CHARSET
    ];
}

/**
 * Get database connection
 * Creates and returns a PDO connection using the configured credentials
 * 
 * @throws PDOException if connection fails
 * @return PDO Database connection object
 */
function getDbConnection() {
    $config = getDbConfig();
    
    try {
        $dsn = "mysql:host={$config['host']};port={$config['port']};dbname={$config['dbname']};charset={$config['charset']}";
        
        $pdo = new PDO($dsn, $config['username'], $config['password'], [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
            PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES {$config['charset']}"
        ]);
        
        return $pdo;
    } catch (PDOException $e) {
        error_log("Database connection failed: " . $e->getMessage());
        throw new PDOException("Database connection failed: " . $e->getMessage());
    }
}

/**
 * Validate database credentials
 * Checks if all required database constants are defined
 * 
 * @return array Status and any missing credentials
 */
function validateDbConfig() {
    $required = ['DB_HOST', 'DB_NAME', 'DB_USER', 'DB_PASSWORD'];
    $missing = [];
    
    foreach ($required as $constant) {
        if (!defined($constant) || empty(constant($constant))) {
            $missing[] = $constant;
        }
    }
    
    return [
        'valid' => empty($missing),
        'missing' => $missing
    ];
}
