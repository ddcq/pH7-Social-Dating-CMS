<?php
/**
 * OAuth2 Tables Installation Script
 *
 * Run this script to create the OAuth2 database tables.
 * Usage: php _protected/app/system/modules/oauth2/install.php
 *
 * @package PH7 / OAuth2
 */

declare(strict_types=1);

// Load the config to get DB credentials
$sConfigFile = dirname(__DIR__, 4) . '/app/configs/config.ini';

if (!file_exists($sConfigFile)) {
    echo "Error: config.ini not found at: $sConfigFile\n";
    echo "Make sure pH7CMS is installed.\n";
    exit(1);
}

// Parse DB config from config.ini
$aConfig = parse_ini_file($sConfigFile, true);

if (!$aConfig || !isset($aConfig['database'])) {
    echo "Error: Could not parse database configuration.\n";
    exit(1);
}

$sDbHost = $aConfig['database']['hostname'] ?? 'localhost';
$sDbName = $aConfig['database']['name'] ?? 'ph7cms';
$sDbUser = $aConfig['database']['username'] ?? 'root';
$sDbPass = $aConfig['database']['password'] ?? '';
$sDbCharset = $aConfig['database']['charset'] ?? 'utf8mb4';

echo "Connecting to database: $sDbName @ $sDbHost ...\n";

try {
    $oDb = new PDO(
        "mysql:host=$sDbHost;dbname=$sDbName;charset=$sDbCharset",
        $sDbUser,
        $sDbPass,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]
    );
    echo "Database connection successful.\n\n";
} catch (PDOException $e) {
    echo "Error connecting to database: " . $e->getMessage() . "\n";
    exit(1);
}

// SQL statements for OAuth2 tables
$aSql = [
    'CREATE TABLE IF NOT EXISTS `ph7_oauth2_clients` (
        `client_id` VARCHAR(80) NOT NULL,
        `client_secret` VARCHAR(255) DEFAULT NULL,
        `client_name` VARCHAR(255) NOT NULL,
        `redirect_uris` VARCHAR(2048) NOT NULL,
        `grant_types` VARCHAR(255) NOT NULL DEFAULT "authorization_code",
        `scopes` VARCHAR(255) NOT NULL DEFAULT "profile",
        `is_confidential` TINYINT(1) NOT NULL DEFAULT 0,
        `is_active` TINYINT(1) NOT NULL DEFAULT 1,
        `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        PRIMARY KEY (`client_id`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci',

    'CREATE TABLE IF NOT EXISTS `ph7_oauth2_access_tokens` (
        `token_id` VARCHAR(80) NOT NULL,
        `client_id` VARCHAR(80) NOT NULL,
        `user_id` INT(10) UNSIGNED DEFAULT NULL,
        `expires_at` DATETIME NOT NULL,
        `scopes` TEXT NOT NULL,
        `is_revoked` TINYINT(1) NOT NULL DEFAULT 0,
        `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (`token_id`),
        KEY `idx_client_id` (`client_id`),
        KEY `idx_user_id` (`user_id`),
        KEY `idx_expires_at` (`expires_at`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci',

    'CREATE TABLE IF NOT EXISTS `ph7_oauth2_refresh_tokens` (
        `token_id` VARCHAR(80) NOT NULL,
        `access_token_id` VARCHAR(80) NOT NULL,
        `client_id` VARCHAR(80) NOT NULL,
        `user_id` INT(10) UNSIGNED DEFAULT NULL,
        `expires_at` DATETIME NOT NULL,
        `is_revoked` TINYINT(1) NOT NULL DEFAULT 0,
        `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (`token_id`),
        KEY `idx_access_token_id` (`access_token_id`),
        KEY `idx_client_id` (`client_id`),
        KEY `idx_user_id` (`user_id`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci',

    'CREATE TABLE IF NOT EXISTS `ph7_oauth2_auth_codes` (
        `code_id` VARCHAR(80) NOT NULL,
        `client_id` VARCHAR(80) NOT NULL,
        `user_id` INT(10) UNSIGNED DEFAULT NULL,
        `redirect_uri` TEXT DEFAULT NULL,
        `expires_at` DATETIME NOT NULL,
        `scopes` TEXT NOT NULL,
        `is_revoked` TINYINT(1) NOT NULL DEFAULT 0,
        `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (`code_id`),
        KEY `idx_client_id` (`client_id`),
        KEY `idx_user_id` (`user_id`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci',

    'CREATE TABLE IF NOT EXISTS `ph7_oauth2_scopes` (
        `scope_id` VARCHAR(80) NOT NULL,
        `description` TEXT NOT NULL,
        `is_active` TINYINT(1) NOT NULL DEFAULT 1,
        PRIMARY KEY (`scope_id`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci',
];

// Default scopes
$sInsertScopes = 'INSERT INTO `ph7_oauth2_scopes` (`scope_id`, `description`, `is_active`) VALUES
    ("profile", "Access your basic profile information", 1),
    ("profile:read", "Read your profile information", 1),
    ("profile:write", "Update your profile information", 1),
    ("email", "Access your email address", 1),
    ("offline_access", "Access your data when you are not present", 1)
    ON DUPLICATE KEY UPDATE `description` = VALUES(`description`)';

try {
    foreach ($aSql as $i => $sQuery) {
        echo "Creating table " . ($i + 1) . "/5 ... ";
        $oDb->exec($sQuery);
        echo "OK\n";
    }

    echo "Inserting default scopes ... ";
    $oDb->exec($sInsertScopes);
    echo "OK\n";

    echo "\nAll OAuth2 tables created successfully!\n";

    // Show created tables
    $aTables = $oDb->query("SHOW TABLES LIKE 'ph7_oauth2_%'")->fetchAll();
    echo "\nCreated tables:\n";
    foreach ($aTables as $aTable) {
        echo "  - " . reset($aTable) . "\n";
    }

    // Show scopes
    $aScopes = $oDb->query("SELECT * FROM ph7_oauth2_scopes")->fetchAll();
    echo "\nDefault scopes:\n";
    foreach ($aScopes as $aScope) {
        echo "  - " . $aScope['scope_id'] . ": " . $aScope['description'] . "\n";
    }
} catch (Throwable $e) {
    echo "\nError: " . $e->getMessage() . "\n";
    exit(1);
}
