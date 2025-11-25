<?php
/**
 * Session Validation API Endpoint
 * Returns current user permissions from database
 */

require_once __DIR__ . '/db_config.php';
require_once __DIR__ . '/error_handler.php';

// Handle preflight OPTIONS request
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

// Only allow POST method
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode([
        'success' => false,
        'error' => 'Method not allowed'
    ]);
    exit;
}

try {
    // Database connection using centralized configuration
    $pdo = getDbConnection();

    // Get POST data
    $rawData = file_get_contents('php://input');
    $data = json_decode($rawData, true);
    
    $userId = isset($data['userId']) ? trim($data['userId']) : '';
    
    if (!$userId) {
        http_response_code(401);
        echo json_encode([
            'success' => false,
            'error' => 'User ID required'
        ]);
        exit;
    }

    // Fetch current user with latest permissions from database
    $stmt = $pdo->prepare("SELECT id, email, role, permissions FROM users WHERE id = ?");
    $stmt->execute([$userId]);
    $user = $stmt->fetch();

    if (!$user) {
        http_response_code(401);
        echo json_encode([
            'success' => false,
            'error' => 'User not found'
        ]);
        exit;
    }
    
    // Decode permissions if they exist
    $permissions = null;
    if (isset($user['permissions']) && $user['permissions']) {
        $permissions = json_decode($user['permissions'], true);
    }
    
    // If no permissions in DB, generate default ones based on role
    if (!$permissions) {
        require_once __DIR__ . '/utils/PermissionHelper.php';
        $permissions = PermissionHelper::getDefaultPermissions($user['role']);
    } else {
        // Normalize permissions for backward compatibility
        require_once __DIR__ . '/utils/PermissionHelper.php';
        $permissions = PermissionHelper::normalizePermissions($permissions);
    }
    
    echo json_encode([
        'success' => true,
        'user' => [
            'id' => $user['id'],
            'email' => $user['email'],
            'role' => $user['role'],
            'permissions' => $permissions
        ]
    ]);

} catch (PDOException $e) {
    error_log("Session Validation API Database Error: " . $e->getMessage());
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'error' => 'Database error'
    ]);
} catch (Exception $e) {
    error_log("Session Validation API Error: " . $e->getMessage());
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'error' => 'Internal server error'
    ]);
}
?>
