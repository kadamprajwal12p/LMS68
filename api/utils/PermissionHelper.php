<?php
/**
 * Permission Helper Class
 * Handles granular permission checking for modules and actions
 */

class PermissionHelper {
    
    /**
     * Permission Schema - Single source of truth for expected actions per module
     * Defines what actions each module should have
     */
    private static function getPermissionSchema() {
        return [
            'dashboard' => [
                'actions' => ['read'],
                'default_access' => false
            ],
            'licenses' => [
                'actions' => ['create', 'read', 'update', 'delete', 'add_purchase_license', 'add_sell_license'],
                'default_access' => false
            ],
            'purchase_licenses' => [
                'actions' => ['read', 'update', 'delete', 'add', 'import_csv'],
                'default_access' => false
            ],
            'selling_licenses' => [
                'actions' => ['read', 'update', 'delete', 'add', 'import_csv'],
                'default_access' => false
            ],
            'clients' => [
                'actions' => ['create', 'read', 'update', 'delete', 'import_csv'],
                'default_access' => false
            ],
            'vendors' => [
                'actions' => ['create', 'read', 'update', 'delete', 'import_csv'],
                'default_access' => false
            ],
            'reports' => [
                'actions' => ['read'],
                'default_access' => false
            ],
            'settings' => [
                'actions' => [],
                'default_access' => false
            ],
            'notifications' => [
                'actions' => ['read', 'edit', 'send'],
                'default_access' => false
            ],
            // Legacy modules (for backward compatibility during migration)
            'license_dashboard' => [
                'actions' => ['read'],
                'default_access' => false
            ],
            'sales' => [
                'actions' => ['create', 'read', 'update', 'delete'],
                'default_access' => false
            ],
            'teams' => [
                'actions' => [],
                'default_access' => false
            ]
        ];
    }

    /**
     * Normalize a single module's permissions against expected schema
     * Ensures all expected keys exist and handles boolean/array conversion
     * 
     * @param string $moduleName The module name
     * @param mixed $moduleValue The current permission value (bool, array, or other)
     * @param array $schema The schema for this module type
     * @return array Normalized module permission structure
     */
    private static function normalizeModule($moduleName, $moduleValue, $schema) {
        $expectedActions = $schema['actions'];
        $defaultAccess = $schema['default_access'];
        
        // Initialize structure
        $normalized = [
            'access' => $defaultAccess,
            'actions' => []
        ];
        
        // Merge in legacy values first to determine access
        if (is_bool($moduleValue)) {
            // Boolean: set access and all actions to that boolean value
            $normalized['access'] = $moduleValue;
            foreach ($expectedActions as $action) {
                $normalized['actions'][$action] = $moduleValue;
            }
        } elseif (is_array($moduleValue)) {
            // CRITICAL: Merge ALL action sources (top-level, nested, hybrid)
            $legacyActions = [];
            
            // First, collect nested actions if present
            if (isset($moduleValue['actions']) && is_array($moduleValue['actions'])) {
                $legacyActions = $moduleValue['actions'];
            }
            
            // Then, merge in any top-level action keys (hybrid/flat array format)
            foreach ($moduleValue as $key => $value) {
                if ($key !== 'access' && $key !== 'actions' && in_array($key, $expectedActions)) {
                    // This is a top-level action key - merge it
                    $legacyActions[$key] = $value;
                }
            }
            
            // Infer access from explicit value or from any true action
            if (isset($moduleValue['access'])) {
                $normalized['access'] = (bool)$moduleValue['access'];
            } else {
                // No explicit access - infer from actions
                foreach ($legacyActions as $action => $value) {
                    if ($value) {
                        $normalized['access'] = true;
                        break;
                    }
                }
            }
            
            // CRITICAL: Default missing actions based on module access
            // If access=true with sparse actions, missing keys default to TRUE
            // If access=false, missing keys default to FALSE
            $defaultActionValue = $normalized['access'];
            
            // Initialize all expected actions with the default
            foreach ($expectedActions as $action) {
                $normalized['actions'][$action] = $defaultActionValue;
            }
            
            // Override with explicitly set values from merged legacy data
            foreach ($legacyActions as $action => $value) {
                // Only set if it's an expected action
                if (in_array($action, $expectedActions)) {
                    $normalized['actions'][$action] = (bool)$value;
                }
            }
        } else {
            // Unknown type - initialize with defaults (all actions false)
            foreach ($expectedActions as $action) {
                $normalized['actions'][$action] = false;
            }
        }
        
        return $normalized;
    }
    
    /**
     * Check if user has permission for a specific module and action
     * 
     * @param array $permissions User's permission JSON decoded as array
     * @param string $module Module name (e.g., 'licenses', 'clients', 'vendors')
     * @param string $action Action name (e.g., 'create', 'read', 'update', 'delete')
     * @return bool
     */
    public static function hasPermission($permissions, $module, $action = null) {
        // If permissions is null or empty, deny access
        if (empty($permissions) || !is_array($permissions)) {
            return false;
        }

        // Check if module exists in permissions
        if (!isset($permissions[$module])) {
            return false;
        }

        $modulePerms = $permissions[$module];

        // Handle old boolean format (backward compatibility)
        if (is_bool($modulePerms)) {
            return $modulePerms;
        }

        // Check module access
        if (!isset($modulePerms['access']) || !$modulePerms['access']) {
            return false;
        }

        // If no specific action requested, just check module access
        if ($action === null) {
            return true;
        }

        // Check specific action permission
        if (isset($modulePerms['actions']) && isset($modulePerms['actions'][$action])) {
            return (bool)$modulePerms['actions'][$action];
        }

        // Default: if actions not defined, grant access (for modules without actions)
        return true;
    }

    /**
     * Get default permissions for a role
     * 
     * @param string $role Role name (admin, accounts, user)
     * @return array
     */
    public static function getDefaultPermissions($role) {
        switch ($role) {
            case 'admin':
                return [
                    // Dashboard - Purchase Analytics & Sales Analytics (Read Only)
                    'dashboard' => [
                        'access' => true,
                        'actions' => [
                            'read' => true
                        ]
                    ],
                    // Licenses - Purchase & Selling (Full CRUD + Add buttons)
                    'licenses' => [
                        'access' => true,
                        'actions' => [
                            'create' => true,
                            'read' => true,
                            'update' => true,
                            'delete' => true,
                            'add_purchase_license' => true,
                            'add_sell_license' => true
                        ]
                    ],
                    // Purchase Licenses - Separate module
                    'purchase_licenses' => [
                        'access' => true,
                        'actions' => [
                            'read' => true,
                            'update' => true,
                            'delete' => true,
                            'add' => true,
                            'import_csv' => true
                        ]
                    ],
                    // Selling Licenses - Separate module
                    'selling_licenses' => [
                        'access' => true,
                        'actions' => [
                            'read' => true,
                            'update' => true,
                            'delete' => true,
                            'add' => true,
                            'import_csv' => true
                        ]
                    ],
                    // Clients - Full CRUD
                    'clients' => [
                        'access' => true,
                        'actions' => [
                            'create' => true,
                            'read' => true,
                            'update' => true,
                            'delete' => true,
                            'import_csv' => true
                        ]
                    ],
                    // Vendors - Full CRUD
                    'vendors' => [
                        'access' => true,
                        'actions' => [
                            'create' => true,
                            'read' => true,
                            'update' => true,
                            'delete' => true,
                            'import_csv' => true
                        ]
                    ],
                    // Reports - Read Only (same as dashboard)
                    'reports' => [
                        'access' => true,
                        'actions' => [
                            'read' => true
                        ]
                    ],
                    // Settings - Access Control
                    'settings' => ['access' => true],
                    // Notifications - Read, Edit, Send
                    'notifications' => [
                        'access' => true,
                        'actions' => [
                            'read' => true,
                            'edit' => true,
                            'send' => true
                        ]
                    ]
                ];

            case 'accounts':
                return [
                    'dashboard' => [
                        'access' => true,
                        'actions' => [
                            'read' => true
                        ]
                    ],
                    'licenses' => [
                        'access' => true,
                        'actions' => [
                            'create' => true,
                            'read' => true,
                            'update' => true,
                            'delete' => false,
                            'add_purchase_license' => true,
                            'add_sell_license' => true
                        ]
                    ],
                    'purchase_licenses' => [
                        'access' => true,
                        'actions' => [
                            'read' => true,
                            'update' => true,
                            'delete' => false,
                            'add' => true,
                            'import_csv' => true
                        ]
                    ],
                    'selling_licenses' => [
                        'access' => true,
                        'actions' => [
                            'read' => true,
                            'update' => true,
                            'delete' => false,
                            'add' => true,
                            'import_csv' => true
                        ]
                    ],
                    'clients' => [
                        'access' => true,
                        'actions' => [
                            'create' => true,
                            'read' => true,
                            'update' => true,
                            'delete' => false,
                            'import_csv' => true
                        ]
                    ],
                    'vendors' => [
                        'access' => true,
                        'actions' => [
                            'create' => true,
                            'read' => true,
                            'update' => true,
                            'delete' => false,
                            'import_csv' => true
                        ]
                    ],
                    'reports' => [
                        'access' => true,
                        'actions' => [
                            'read' => true
                        ]
                    ],
                    'settings' => ['access' => false],
                    'notifications' => [
                        'access' => true,
                        'actions' => [
                            'read' => true,
                            'edit' => true,
                            'send' => true
                        ]
                    ]
                ];

            case 'user':
            default:
                return [
                    'dashboard' => [
                        'access' => true,
                        'actions' => [
                            'read' => true
                        ]
                    ],
                    'licenses' => [
                        'access' => true,
                        'actions' => [
                            'create' => false,
                            'read' => true,
                            'update' => false,
                            'delete' => false,
                            'add_purchase_license' => false,
                            'add_sell_license' => false
                        ]
                    ],
                    'purchase_licenses' => [
                        'access' => true,
                        'actions' => [
                            'read' => true,
                            'update' => false,
                            'delete' => false,
                            'add' => false,
                            'import_csv' => false
                        ]
                    ],
                    'selling_licenses' => [
                        'access' => true,
                        'actions' => [
                            'read' => true,
                            'update' => false,
                            'delete' => false,
                            'add' => false,
                            'import_csv' => false
                        ]
                    ],
                    'clients' => [
                        'access' => true,
                        'actions' => [
                            'create' => false,
                            'read' => true,
                            'update' => false,
                            'delete' => false,
                            'import_csv' => false
                        ]
                    ],
                    'vendors' => [
                        'access' => true,
                        'actions' => [
                            'create' => false,
                            'read' => true,
                            'update' => false,
                            'delete' => false,
                            'import_csv' => false
                        ]
                    ],
                    'reports' => [
                        'access' => true,
                        'actions' => [
                            'read' => true
                        ]
                    ],
                    'settings' => ['access' => false],
                    'notifications' => [
                        'access' => true,
                        'actions' => [
                            'read' => true,
                            'edit' => false,
                            'send' => false
                        ]
                    ]
                ];
        }
    }

    /**
     * Validate permission structure
     * 
     * @param mixed $permissions
     * @return bool
     */
    public static function validatePermissions($permissions) {
        if (!is_array($permissions)) {
            return false;
        }

        // New simplified modules (primary)
        $validModules = ['dashboard', 'licenses', 'purchase_licenses', 'selling_licenses', 'clients', 'vendors', 'reports', 'settings', 'notifications'];
        // Legacy modules (for backward compatibility)
        $legacyModules = ['license_dashboard', 'sales', 'teams'];
        $allValidModules = array_merge($validModules, $legacyModules);
        
        $validActions = ['create', 'read', 'update', 'delete', 'add', 'add_purchase_license', 'add_sell_license', 'edit', 'send', 'import_csv'];

        foreach ($permissions as $module => $value) {
            if (!in_array($module, $allValidModules)) {
                return false;
            }

            if (is_array($value) && isset($value['actions'])) {
                foreach ($value['actions'] as $action => $allowed) {
                    if (!in_array($action, $validActions)) {
                        return false;
                    }
                }
            }
        }

        return true;
    }

    /**
     * Normalize permissions for backward compatibility
     * Comprehensive migration pipeline that prevents privilege loss
     * 
     * @param array $permissions User's permission JSON decoded as array
     * @return array Normalized permissions
     */
    public static function normalizePermissions($permissions) {
        if (empty($permissions) || !is_array($permissions)) {
            return $permissions;
        }

        $schema = self::getPermissionSchema();
        
        // Step 1: Normalize ALL modules against schema (boolean OR array)
        // This ensures all expected action keys exist and no privileges are lost
        $normalized = [];
        foreach ($permissions as $moduleName => $moduleValue) {
            if (isset($schema[$moduleName])) {
                $normalized[$moduleName] = self::normalizeModule($moduleName, $moduleValue, $schema[$moduleName]);
            } else {
                // Unknown module - keep as is but log it
                $normalized[$moduleName] = $moduleValue;
            }
        }
        
        // Step 2: Dashboard Migration (license_dashboard → dashboard)
        $dashboardAccess = false;
        
        if (isset($normalized['license_dashboard']) && isset($normalized['license_dashboard']['access'])) {
            $dashboardAccess = $normalized['license_dashboard']['access'];
        }
        
        if (isset($normalized['dashboard']) && isset($normalized['dashboard']['access'])) {
            // Dashboard takes priority
            $dashboardAccess = $normalized['dashboard']['access'];
        }
        
        // Ensure dashboard exists and has proper read-only structure
        $normalized['dashboard'] = [
            'access' => $dashboardAccess,
            'actions' => ['read' => $dashboardAccess]
        ];
        
        // Step 3: Sales → Licenses Migration with COMPLETE override
        if (isset($normalized['sales']) && $normalized['sales']['access']) {
            $salesActions = $normalized['sales']['actions'] ?? [];
            
            // Ensure licenses module exists
            if (!isset($normalized['licenses'])) {
                $normalized['licenses'] = self::normalizeModule('licenses', false, $schema['licenses']);
            }
            
            // FORCE licenses access to true
            $normalized['licenses']['access'] = true;
            
            // Override licenses actions with sales rights (no privilege loss)
            foreach ($salesActions as $action => $value) {
                if ($value && isset($normalized['licenses']['actions'][$action])) {
                    // Force to true when sales had it (override false/missing)
                    $normalized['licenses']['actions'][$action] = true;
                }
            }
            
            // FORCE critical actions to true for any user with sales access
            $normalized['licenses']['actions']['read'] = true;
            $normalized['licenses']['actions']['update'] = true;
            $normalized['licenses']['actions']['add_purchase_license'] = true;
            $normalized['licenses']['actions']['add_sell_license'] = true;
            
            // Override create and delete if sales had them
            if (isset($salesActions['create']) && $salesActions['create']) {
                $normalized['licenses']['actions']['create'] = true;
            }
            if (isset($salesActions['delete']) && $salesActions['delete']) {
                $normalized['licenses']['actions']['delete'] = true;
            }
        }
        
        // Step 4: Clean up legacy modules - remove them completely
        unset($normalized['license_dashboard']);
        unset($normalized['sales']);
        unset($normalized['teams']);

        return $normalized;
    }
}
