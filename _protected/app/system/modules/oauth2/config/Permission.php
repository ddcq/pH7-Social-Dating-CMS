<?php
/**
 * OAuth2 Module Permission
 *
 * @package PH7 / OAuth2 / Config
 */

namespace PH7;

defined('PH7') or exit('Restricted access');

class Permission extends PermissionCore
{
    public function __construct()
    {
        parent::__construct();

        // OAuth2 endpoints are public (no API key required)
        // Token validation happens at the controller level
    }
}
