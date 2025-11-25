// Permission Helper for Frontend
// Handles granular permission checking for modules and actions

export interface ModulePermissions {
  access: boolean;
  actions?: {
    create?: boolean;
    read?: boolean;
    update?: boolean;
    delete?: boolean;
    add?: boolean;
    add_purchase_license?: boolean;
    add_sell_license?: boolean;
    edit?: boolean;
    send?: boolean;
    import_csv?: boolean;
  };
}

export interface UserPermissions {
  dashboard?: ModulePermissions | boolean;
  licenses?: ModulePermissions | boolean;
  purchase_licenses?: ModulePermissions | boolean;
  selling_licenses?: ModulePermissions | boolean;
  clients?: ModulePermissions | boolean;
  vendors?: ModulePermissions | boolean;
  reports?: ModulePermissions | boolean;
  settings?: ModulePermissions | boolean;
  notifications?: ModulePermissions | boolean;
  
  // Legacy fields for backward compatibility - will be auto-migrated
  license_dashboard?: ModulePermissions | boolean;
  sales?: ModulePermissions | boolean;
  teams?: ModulePermissions | boolean;
}

/**
 * Check if user has permission for a specific module and action
 */
export function hasPermission(
  permissions: UserPermissions | null | undefined,
  module: keyof UserPermissions,
  action?: 'create' | 'read' | 'update' | 'delete' | 'add_purchase_license' | 'add_sell_license' | 'add' | 'edit' | 'send' | 'import_csv'
): boolean {
  if (!permissions) return false;

  const modulePerms = permissions[module];

  // Handle old boolean format (backward compatibility)
  if (typeof modulePerms === 'boolean') {
    return modulePerms;
  }

  // Check if module permission object exists
  if (!modulePerms || typeof modulePerms !== 'object') {
    return false;
  }

  // Check module access
  if (!modulePerms.access) {
    return false;
  }

  // If no specific action requested, just check module access
  if (!action) {
    return true;
  }

  // Check specific action permission
  if (modulePerms.actions && typeof modulePerms.actions[action] === 'boolean') {
    return modulePerms.actions[action];
  }

  // Default: if actions not defined, grant access (for modules without actions)
  return true;
}

/**
 * Get user permissions from session storage with defensive handling
 */
export function getUserPermissions(): UserPermissions | null {
  try {
    const sessionData = localStorage.getItem('auth_session');
    if (!sessionData) return null;

    const session = JSON.parse(sessionData);
    
    // If permissions exist and are valid, return them
    if (session.permissions && typeof session.permissions === 'object') {
      return session.permissions as UserPermissions;
    }

    // Security: If permissions are missing, force re-login instead of falling back
    // This prevents potential privilege escalation from default role permissions
    console.warn('Session missing permissions - user needs to re-login');
    return null;
  } catch (error) {
    console.error('Error getting user permissions:', error);
    return null;
  }
}

/**
 * Get default permissions for a role
 */
export function getDefaultPermissions(role: string): UserPermissions {
  const defaultPerms: Record<string, UserPermissions> = {
    admin: {
      // Dashboard - Purchase Analytics & Sales Analytics (Read Only)
      dashboard: { 
        access: true,
        actions: { read: true }
      },
      // Licenses - Legacy (kept for backward compatibility)
      licenses: {
        access: true,
        actions: { 
          create: true,
          read: true, 
          update: true, 
          delete: true,
          add_purchase_license: true,
          add_sell_license: true
        }
      },
      // Purchase Licenses - Separate module
      purchase_licenses: {
        access: true,
        actions: {
          read: true,
          update: true,
          delete: true,
          add: true,
          import_csv: true
        }
      },
      // Selling Licenses - Separate module
      selling_licenses: {
        access: true,
        actions: {
          read: true,
          update: true,
          delete: true,
          add: true,
          import_csv: true
        }
      },
      // Clients - Full CRUD
      clients: {
        access: true,
        actions: { 
          create: true, 
          read: true, 
          update: true, 
          delete: true,
          import_csv: true
        }
      },
      // Vendors - Full CRUD
      vendors: {
        access: true,
        actions: { 
          create: true, 
          read: true, 
          update: true, 
          delete: true,
          import_csv: true
        }
      },
      // Reports - Read Only (same as dashboard)
      reports: {
        access: true,
        actions: { read: true }
      },
      // Settings - Access Control
      settings: { access: true },
      // Notifications - Read, Edit, Send
      notifications: { 
        access: true,
        actions: {
          read: true,
          edit: true,
          send: true
        }
      }
    },
    accounts: {
      dashboard: { 
        access: true,
        actions: { read: true }
      },
      licenses: {
        access: true,
        actions: { 
          create: true,
          read: true, 
          update: true, 
          delete: false,
          add_purchase_license: true,
          add_sell_license: true
        }
      },
      purchase_licenses: {
        access: true,
        actions: {
          read: true,
          update: true,
          delete: false,
          add: true,
          import_csv: true
        }
      },
      selling_licenses: {
        access: true,
        actions: {
          read: true,
          update: true,
          delete: false,
          add: true,
          import_csv: true
        }
      },
      clients: {
        access: true,
        actions: { create: true, read: true, update: true, delete: false, import_csv: true }
      },
      vendors: {
        access: true,
        actions: { create: true, read: true, update: true, delete: false, import_csv: true }
      },
      reports: {
        access: true,
        actions: { read: true }
      },
      settings: { access: false },
      notifications: { 
        access: true,
        actions: {
          read: true,
          edit: true,
          send: true
        }
      }
    },
    user: {
      dashboard: { 
        access: true,
        actions: { read: true }
      },
      licenses: {
        access: true,
        actions: { 
          create: false,
          read: true, 
          update: false, 
          delete: false,
          add_purchase_license: false,
          add_sell_license: false
        }
      },
      purchase_licenses: {
        access: true,
        actions: {
          read: true,
          update: false,
          delete: false,
          add: false,
          import_csv: false
        }
      },
      selling_licenses: {
        access: true,
        actions: {
          read: true,
          update: false,
          delete: false,
          add: false,
          import_csv: false
        }
      },
      clients: {
        access: true,
        actions: { create: false, read: true, update: false, delete: false, import_csv: false }
      },
      vendors: {
        access: true,
        actions: { create: false, read: true, update: false, delete: false, import_csv: false }
      },
      reports: {
        access: true,
        actions: { read: true }
      },
      settings: { access: false },
      notifications: { 
        access: true,
        actions: {
          read: true,
          edit: false,
          send: false
        }
      }
    }
  };

  return defaultPerms[role] || defaultPerms['user'];
}

/**
 * Check multiple permissions at once
 */
export function hasAnyPermission(
  permissions: UserPermissions | null | undefined,
  checks: Array<{ module: keyof UserPermissions; action?: 'create' | 'read' | 'update' | 'delete' | 'add' | 'add_purchase_license' | 'add_sell_license' | 'edit' | 'send' | 'import_csv' }>
): boolean {
  return checks.some(check => hasPermission(permissions, check.module, check.action));
}

/**
 * Check all permissions
 */
export function hasAllPermissions(
  permissions: UserPermissions | null | undefined,
  checks: Array<{ module: keyof UserPermissions; action?: 'create' | 'read' | 'update' | 'delete' | 'add' | 'add_purchase_license' | 'add_sell_license' | 'edit' | 'send' | 'import_csv' }>
): boolean {
  return checks.every(check => hasPermission(permissions, check.module, check.action));
}
