# Overview

LicenseHub is an enterprise software license management system designed to track, monitor, and manage software licenses efficiently. It offers features like automated expiry notifications, multi-currency cost tracking, client management, and detailed reporting. The system aims to centralize software procurement, renewal cycles, and compliance tracking to streamline operations and enhance regulatory adherence, ultimately improving regulatory adherence and operational efficiency.

# User Preferences

Preferred communication style: Simple, everyday language.

# System Architecture

## Frontend Architecture
- **Framework**: React 18 with TypeScript.
- **Styling**: Tailwind CSS, supporting dark mode and responsive design.
- **State Management**: React Hooks.
- **Routing**: React Router DOM for SPA navigation.
- **Build Tool**: Vite.

## Backend Architecture
- **Runtime**: PHP 8.2+.
- **Architecture**: RESTful API with JSON responses.
- **Authentication**: Session-based with PHP sessions.
- **Database Driver**: PDO for MySQL interaction.
- **Email Service**: PHPMailer for SMTP, with a fallback to development mode (file logging).

## Data Storage Solutions
- **Primary Database**: MySQL (cPanel hosted).
- **Key Tables**: `users`, `license_purchases`, `clients`, `currencies`, `email_notifications`, `notification_settings`, `vendors`, `tools`, `license_allocations`.

## Authentication & Authorization
- **Authentication**: Email/password with bcrypt hashing.
- **Session Management**: Basic session handling.
- **User Roles**: Supports Admin, Accounts, and User roles with CRUD permission controls.
- **Access Control**: Granular Role-Based Access Control (RBAC) implemented, with server-side and client-side validation of permissions for modules and actions.
- **Permission Architecture**: 
  - Separate `license_dashboard` module for read-only viewing of licenses (navigation and route access)
  - `licenses` module for mutation operations (create, update, delete, add_purchase_license, add_sell_license)
  - `purchase_licenses` and `selling_licenses` modules with granular action control (read, update, delete, add, import_csv)
  - `clients` and `vendors` modules with full CRUD + `import_csv` permission
  - `reports` module with granular read action control
  - Allows granting view-only access without modification permissions
- **Backward Compatibility**: Automatic normalization logic backfills `license_dashboard` read access for legacy users with boolean `licenses: true` permissions, ensuring existing users retain their access rights.
- **Note**: Current authentication mechanism needs upgrade to token-based for production security.

## Notification System Architecture
- **Email Provider**: PHPMailer for SMTP.
- **Trigger Points**: Configurable days before license expiry.
- **Delivery Method**: Professional HTML email templates with urgency-based color coding.
- **Recipients**: Client email addresses with automatic CC to admin.
- **Per-User Settings**: Notification preferences stored in `notification_settings` table.
- **Automated Scheduler**: Runs via cPanel cron job daily.
- **Configuration UI**: Web-based settings interface.
- **Duplicate Prevention**: Database-backed tracking prevents sending duplicate notifications.
- **Hybrid Email System**: Supports development mode (logs to files) and production mode (sends actual emails via SMTP).

## UI/UX Decisions
- **Design Template**: Admin dashboard template.
- **Theming**: Dark mode support via Tailwind CSS.
- **Forms**: Multi-step license form, direct input fields for clients/vendors.
- **Currency Display**: Prioritizes INR display with real-time conversion; includes a dedicated currency management interface.
- **Dashboard Analytics**: Features a two-tab dashboard (Purchase and Sales Analytics) with 2-column grid layouts, donut charts, and enhanced KPI sections.
- **Table Enhancements**: License tables feature smart invoice sorting, reordered columns, and new purchase cost breakdown details in the selling table.
- **Loading Indicators**: Animated loading spinners with text during data fetching.

## Technical Implementations
- **Cross-platform Compatibility**: `cross-env` for environment variables.
- **Automated Client/Vendor Creation**: License form automatically creates client and vendor records if new.
- **Data Validation**: Robust validation for fields (e.g., GST Number, exchange rates).
- **Dynamic API URL Detection**: Uses `window.location.origin` for dynamic API URL detection.
- **Environment Variable Handling**: PHP `load_env.php` for securely loading environment variables from `.env` files.
- **UUID Support**: Database tables are configured to support UUIDs for primary keys.
- **Automatic Invoice Numbering**: Implemented an auto-incrementing invoice number system (e.g., CYB0001) shared across sales and purchases, with intelligent numeric sorting.
- **File Uploads**: Bill/invoice upload capability (PDF, JPG, PNG, DOC, DOCX up to 10MB) to license purchase forms with secure validation, stored in `public/uploads/`.
- **Centralized Database Configuration**: Database connection managed via `api/db_config.php` for cPanel deployment.
- **CSV Import Functionality** (November 2025): Bulk upload capability for licenses, clients, vendors, and sales with CSV templates, progress tracking, error reporting, and tenant-scoped validation to prevent cross-user data access. Separate `import_csv` permission for each module (purchase_licenses, selling_licenses, clients, vendors) allows granular access control.

# External Dependencies

## Core Services
- **cPanel MySQL Database**: Primary database storage.
- **PHP 8.2+**: Backend runtime.
- **PHPMailer**: For SMTP email sending.

## Development & Build Tools
- **Vite**: Frontend build tool and development server.
- **TypeScript**: For static type checking on frontend.
- **ESLint**: Code linting.
- **Tailwind CSS**: Utility-first CSS framework.
- **Concurrently**: For running PHP and React servers simultaneously.

## Frontend Libraries (React)
- **React**: v18.3.1 - UI library.
- **React Router DOM**: v6.22.2 - Client-side routing.
- **Recharts**: v2.12.2 - Data visualization.
- **Lucide React**: v0.344.0 - Icon library.
- **date-fns**: v3.3.1 - Date manipulation.