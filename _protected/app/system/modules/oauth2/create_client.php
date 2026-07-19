<?php
/**
 * OAuth2 Client Registration Script
 *
 * Creates an OAuth2 client for testing with React Native.
 * Usage: php _protected/app/system/modules/oauth2/create_client.php
 *
 * @package PH7 / OAuth2
 */

declare(strict_types=1);

// Load DB config from config.ini
$sConfigFile = dirname(__DIR__, 4) . '/app/configs/config.ini';

if (!file_exists($sConfigFile)) {
    echo "Error: config.ini not found at: $sConfigFile\n";
    exit(1);
}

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

try {
    $oDb = new PDO(
        "mysql:host=$sDbHost;dbname=$sDbName;charset=$sDbCharset",
        $sDbUser,
        $sDbPass,
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
    );
} catch (PDOException $e) {
    echo "Error connecting to database: " . $e->getMessage() . "\n";
    exit(1);
}

// Parse CLI arguments
$aArgs = array_slice($argv, 1);
$sClientName = $aArgs[0] ?? 'React Native App';
$sRedirectUri = $aArgs[1] ?? 'ph7cms://oauth2/callback';
$sGrantTypes = $aArgs[2] ?? 'authorization_code,refresh_token';
$bConfidential = in_array('--confidential', $aArgs, true);

// Generate client credentials
$sClientId = bin2hex(random_bytes(16));
$sClientSecret = password_hash(bin2hex(random_bytes(32)), PASSWORD_BCRYPT);

echo "Registering OAuth2 Client...\n\n";
echo "  Name:            $sClientName\n";
echo "  Redirect URI:    $sRedirectUri\n";
echo "  Grant Types:     $sGrantTypes\n";
echo "  Confidential:    " . ($bConfidential ? 'Yes' : 'No (public/PKCE)') . "\n";

$sSql = 'INSERT INTO `oauth2_clients`
    (`client_id`, `client_secret`, `client_name`, `redirect_uris`, `grant_types`, `is_confidential`)
    VALUES (:client_id, :client_secret, :client_name, :redirect_uris, :grant_types, :is_confidential)';

$rStmt = $oDb->prepare($sSql);
$rStmt->execute([
    ':client_id' => $sClientId,
    ':client_secret' => $sClientSecret,
    ':client_name' => $sClientName,
    ':redirect_uris' => $sRedirectUri,
    ':grant_types' => $sGrantTypes,
    ':is_confidential' => $bConfidential ? 1 : 0,
]);

echo "\nClient registered successfully!\n\n";
echo "═══════════════════════════════════════════════════════════════\n";
echo "  OAuth2 Client Credentials (SAVE THESE!)\n";
echo "═══════════════════════════════════════════════════════════════\n";
echo "  Client ID:      $sClientId\n";
echo "  Client Secret:  $sClientSecret\n";
echo "═══════════════════════════════════════════════════════════════\n\n";

echo "Usage with React Native:\n\n";
echo "  1. Authorization URL:\n";
echo "     GET /oauth2/authorize?response_type=code&client_id=$sClientId\n";
echo "                        &redirect_uri=$sRedirectUri\n";
echo "                        &scope=profile email\n";
echo "                        &code_challenge=YOUR_CODE_CHALLENGE\n";
echo "                        &code_challenge_method=S256\n\n";
echo "  2. Token Exchange:\n";
echo "     POST /oauth2/token\n";
echo "     Body: grant_type=authorization_code&code=YOUR_CODE\n";
echo "           &redirect_uri=$sRedirectUri&client_id=$sClientId\n";
echo "           &code_verifier=YOUR_CODE_VERIFIER\n\n";
echo "  3. Refresh Token:\n";
echo "     POST /oauth2/token\n";
echo "     Body: grant_type=refresh_token&refresh_token=YOUR_REFRESH_TOKEN\n";
echo "           &client_id=$sClientId\n\n";
