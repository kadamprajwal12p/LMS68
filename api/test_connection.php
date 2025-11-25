<?php
/**
 * Test database connection using centralized configuration
 */

require_once __DIR__ . '/db_config.php';

header('Content-Type: application/json');

$debug = [];

// Get configuration from centralized config
$config = getDbConfig();

$debug['config_method'] = 'Centralized db_config.php';
$debug['connection_params'] = [
    'host' => $config['host'],
    'port' => $config['port'],
    'database' => $config['dbname'],
    'username' => $config['username'],
    'password' => $config['password'] ? '***HIDDEN***' : 'EMPTY'
];

// Test connection
try {
    $pdo = getDbConnection();
    
    $debug['connection_status'] = 'SUCCESS';
    $debug['server_version'] = $pdo->getAttribute(PDO::ATTR_SERVER_VERSION);
    
    // Test query
    $stmt = $pdo->query("SELECT 1 as test");
    $result = $stmt->fetch();
    $debug['test_query'] = $result ? 'SUCCESS' : 'FAILED';
    
} catch (PDOException $e) {
    $debug['connection_status'] = 'FAILED';
    $debug['error_message'] = $e->getMessage();
    $debug['error_code'] = $e->getCode();
    $debug['error_info'] = $e->errorInfo;
} catch (Exception $e) {
    $debug['connection_status'] = 'FAILED';
    $debug['error_message'] = $e->getMessage();
}

echo json_encode($debug, JSON_PRETTY_PRINT);
?>
