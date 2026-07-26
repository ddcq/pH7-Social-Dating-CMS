<?php
/**
 * OAuth2 Tables Migration for pH7CMS
 *
 * @package PH7 / Data / Install / Sql
 */

defined('PH7') or exit('Restricted access');

/**
 * OAuth2 Clients table
 * Stores registered OAuth2 client applications (React Native app, web app, etc.)
 */
$sOAuth2Client = 'CREATE TABLE IF NOT EXISTS [DB_PREFIX]oauth2_clients (
    client_id VARCHAR(80) NOT NULL,
    client_secret VARCHAR(255) DEFAULT NULL,
    client_name VARCHAR(255) NOT NULL,
    redirect_uris TEXT NOT NULL,
    grant_types TEXT NOT NULL DEFAULT \'authorization_code\',
    scopes TEXT NOT NULL DEFAULT \'profile\',
    is_confidential TINYINT(1) NOT NULL DEFAULT 0,
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (client_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;';

/**
 * OAuth2 Access Tokens table
 */
$sOAuth2AccessToken = 'CREATE TABLE IF NOT EXISTS [DB_PREFIX]oauth2_access_tokens (
    token_id VARCHAR(80) NOT NULL,
    client_id VARCHAR(80) NOT NULL,
    user_id INT(10) UNSIGNED DEFAULT NULL,
    expires_at DATETIME NOT NULL,
    scopes TEXT NOT NULL,
    is_revoked TINYINT(1) NOT NULL DEFAULT 0,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (token_id),
    KEY idx_client_id (client_id),
    KEY idx_user_id (user_id),
    KEY idx_expires_at (expires_at),
    CONSTRAINT fk_oauth2_token_client FOREIGN KEY (client_id) REFERENCES [DB_PREFIX]oauth2_clients(client_id) ON DELETE CASCADE,
    CONSTRAINT fk_oauth2_token_user FOREIGN KEY (user_id) REFERENCES [DB_PREFIX]members(profileId) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;';

/**
 * OAuth2 Refresh Tokens table
 */
$sOAuth2RefreshToken = 'CREATE TABLE IF NOT EXISTS [DB_PREFIX]oauth2_refresh_tokens (
    token_id VARCHAR(80) NOT NULL,
    access_token_id VARCHAR(80) NOT NULL,
    client_id VARCHAR(80) NOT NULL,
    user_id INT(10) UNSIGNED DEFAULT NULL,
    expires_at DATETIME NOT NULL,
    is_revoked TINYINT(1) NOT NULL DEFAULT 0,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (token_id),
    KEY idx_access_token_id (access_token_id),
    KEY idx_client_id (client_id),
    KEY idx_user_id (user_id),
    CONSTRAINT fk_oauth2_refresh_access FOREIGN KEY (access_token_id) REFERENCES [DB_PREFIX]oauth2_access_tokens(token_id) ON DELETE CASCADE,
    CONSTRAINT fk_oauth2_refresh_client FOREIGN KEY (client_id) REFERENCES [DB_PREFIX]oauth2_clients(client_id) ON DELETE CASCADE,
    CONSTRAINT fk_oauth2_refresh_user FOREIGN KEY (user_id) REFERENCES [DB_PREFIX]members(profileId) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;';

/**
 * OAuth2 Auth Codes table (for Authorization Code flow)
 */
$sOAuth2AuthCode = 'CREATE TABLE IF NOT EXISTS [DB_PREFIX]oauth2_auth_codes (
    code_id VARCHAR(80) NOT NULL,
    client_id VARCHAR(80) NOT NULL,
    user_id INT(10) UNSIGNED DEFAULT NULL,
    redirect_uri TEXT DEFAULT NULL,
    expires_at DATETIME NOT NULL,
    scopes TEXT NOT NULL,
    code_challenge VARCHAR(255) DEFAULT NULL,
    code_challenge_method VARCHAR(10) DEFAULT NULL,
    is_revoked TINYINT(1) NOT NULL DEFAULT 0,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (code_id),
    KEY idx_client_id (client_id),
    KEY idx_user_id (user_id),
    CONSTRAINT fk_oauth2_authcode_client FOREIGN KEY (client_id) REFERENCES [DB_PREFIX]oauth2_clients(client_id) ON DELETE CASCADE,
    CONSTRAINT fk_oauth2_authcode_user FOREIGN KEY (user_id) REFERENCES [DB_PREFIX]members(profileId) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;';

/**
 * OAuth2 Scopes table
 */
$sOAuth2Scope = 'CREATE TABLE IF NOT EXISTS [DB_PREFIX]oauth2_scopes (
    scope_id VARCHAR(80) NOT NULL,
    description TEXT NOT NULL,
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    PRIMARY KEY (scope_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;';
