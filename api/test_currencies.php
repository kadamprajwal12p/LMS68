<?php
// Test currency API directly
require_once __DIR__ . '/db_config.php';

$config = getDbConfig();

echo "=== Testing Currencies API ===\n";
echo "Host: {$config['host']}\n";
echo "Database: {$config['dbname']}\n";
echo "User: {$config['username']}\n\n";

try {
    $pdo = getDbConnection();
    
    echo "✅ Database connected successfully\n\n";
    
    // Get all currencies
    $sql = "SELECT id, code, name, symbol, exchange_rate_to_inr, is_default FROM currencies ORDER BY is_default DESC, code ASC LIMIT 10";
    $stmt = $pdo->prepare($sql);
    $stmt->execute();
    $currencies = $stmt->fetchAll();
    
    echo "📊 Total currencies found: " . count($currencies) . "\n\n";
    echo "📋 Sample currencies:\n";
    echo "===================\n";
    
    foreach ($currencies as $currency) {
        echo sprintf(
            "ID: %s | Code: %s | Name: %s | Symbol: %s | Rate: %s | Default: %s\n",
            substr($currency['id'], 0, 8) . '...',
            $currency['code'],
            $currency['name'],
            $currency['symbol'],
            $currency['exchange_rate_to_inr'],
            $currency['is_default'] ? 'YES' : 'NO'
        );
    }
    
    echo "\n===================\n";
    echo "✅ Test completed successfully!\n";
    
} catch (PDOException $e) {
    echo "❌ Error: " . $e->getMessage() . "\n";
}
?>
