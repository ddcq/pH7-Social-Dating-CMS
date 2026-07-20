<?php
/**
 * OAuth2 Main Controller
 *
 * Handles OAuth2 authorization, token, and revocation endpoints.
 *
 * @package PH7 / OAuth2 / Controller
 */

namespace PH7;

use League\OAuth2\Server\Exception\OAuthServerException;
use PH7\Framework\Api\AllowCors;
use PH7\JustHttp\StatusCode;
use PH7\OAuth2\Models\OAuth2ServerFactory;

class MainController extends Controller
{
    public function __construct()
    {
        parent::__construct();

        $this->setCorsHeaders();
    }

    protected function jsonResponse(array $aData, int $iStatus = StatusCode::OK): void
    {
        while (ob_get_level()) {
            ob_end_clean();
        }
        http_response_code($iStatus);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($aData, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
        exit;
    }

    /**
     * Handle OAuth2 authorization endpoint.
     * GET: Show authorization page (or redirect to login)
     * POST: Authenticate user and auto-approve authorization
     */
    public function authorize(): void
    {
        try {
            $oServer = OAuth2ServerFactory::getAuthorizationServer();
            $oRequest = $this->createServerRequest();

            $oAuthRequest = $oServer->validateAuthorizationRequest($oRequest);

            // Check if user credentials are provided (POST with email/password)
            $sEmail = $oRequest->getParsedBody()['email'] ?? '';
            $sPassword = $oRequest->getParsedBody()['password'] ?? '';

            if (empty($sEmail) || empty($sPassword)) {
                $this->jsonResponse([
                    'status' => 'login_required',
                    'message' => 'Please provide email and password to authorize.',
                ]);
                return;
            }

            // Authenticate user
            $oUserModel = new UserCoreModel;
            if ($oUserModel->login($sEmail, $sPassword) !== true) {
                $this->jsonResponse([
                    'status' => 'error',
                    'message' => 'Invalid email or password.',
                ], StatusCode::UNAUTHORIZED);
                return;
            }

            // Get user ID
            $iUserId = $oUserModel->getId($sEmail);

            // Set the user ID on the authorization request
            $oAuthRequest->setUser(new \PH7\OAuth2\Entity\User());
            $oAuthRequest->getUser()->setIdentifier((string) $iUserId);

            // Auto-approve (for first-party apps like React Native)
            $oAuthRequest->setAuthorizationApproved(true);

            // Complete the authorization
            $oRedirectResponse = $oServer->completeAuthorizationRequest(
                $oAuthRequest,
                new \GuzzleHttp\Psr7\Response()
            );

            $this->jsonResponse([
                'status' => 'success',
                'redirect_uri' => $oRedirectResponse->getHeaderLine('Location'),
            ]);
        } catch (OAuthServerException $oException) {
            $this->handleOAuthException($oException);
        }
    }

    /**
     * Handle OAuth2 token endpoint.
     * POST: Exchange authorization code for access token
     */
    public function token(): void
    {
        try {
            $oServer = OAuth2ServerFactory::getAuthorizationServer();
            $oRequest = $this->createServerRequest();

            $oResponse = $oServer->respondToAccessTokenRequest(
                $oRequest,
                new \GuzzleHttp\Psr7\Response()
            );

            while (ob_get_level()) {
                ob_end_clean();
            }
            http_response_code($oResponse->getStatusCode());
            header('Content-Type: application/json; charset=utf-8');
            echo (string) $oResponse->getBody();
            exit;
        } catch (OAuthServerException $oException) {
            $this->handleOAuthException($oException);
        }
    }

    /**
     * Handle OAuth2 token revocation endpoint.
     * POST: Revoke an access token or refresh token
     */
    public function revoke(): void
    {
        try {
            $oRequest = $this->createServerRequest();
            $sToken = $oRequest->getParsedBody()['token']
                ?? $oRequest->getQueryParams()['token']
                ?? '';

            if (empty($sToken)) {
                $this->jsonResponse(['status' => 'error', 'message' => 'Missing token parameter'], StatusCode::BAD_REQUEST);
                return;
            }

            $sTokenId = $this->extractJwtId($sToken);

            $oAccessTokenRepo = new \PH7\OAuth2\Models\AccessTokenRepository();
            $oRefreshTokenRepo = new \PH7\OAuth2\Models\RefreshTokenRepository();

            $oAccessTokenRepo->revokeAccessToken($sTokenId);
            $oRefreshTokenRepo->revokeRefreshToken($sTokenId);

            $this->jsonResponse(['status' => 'revoked']);
        } catch (\Exception $oException) {
            $this->jsonResponse(['status' => 'error', 'message' => $oException->getMessage()], StatusCode::INTERNAL_SERVER_ERROR);
        }
    }

    private function extractJwtId(string $sJwt): string
    {
        $aParts = explode('.', $sJwt);
        if (count($aParts) !== 3) {
            return $sJwt;
        }

        $sPayload = base64_decode(strtr($aParts[1], '-_', '+/'), true);
        $aClaims = json_decode($sPayload, true);

        return $aClaims['jti'] ?? $sJwt;
    }

    /**
     * Resource server endpoint: get user info from access token.
     * GET: Return user information based on the access token
     */
    public function api(): void
    {
        try {
            $oServer = OAuth2ServerFactory::getResourceServer();
            $oRequest = $this->createServerRequest();

            $oRequest = $oServer->validateAuthenticatedRequest($oRequest);

            $sUserId = $oRequest->getAttribute('oauth_user_id');

            // Fetch user data from database
            $oUserModel = new UserCoreModel;
            $oUser = $oUserModel->readProfile((int) $sUserId);

            if (empty($oUser->profileId)) {
                $this->jsonResponse(['status' => 'error', 'message' => 'User not found'], StatusCode::NOT_FOUND);
                return;
            }

            $aUserData = [
                'profile_id' => $oUser->profileId,
                'username' => $oUser->username,
                'email' => $oUser->email,
                'first_name' => $oUser->firstName,
                'last_name' => $oUser->lastName,
                'sex' => $oUser->sex,
                'avatar' => $oUser->avatar,
                'join_date' => $oUser->joinDate,
                'last_activity' => $oUser->lastActivity,
            ];

            $this->jsonResponse($aUserData);
        } catch (OAuthServerException $oException) {
            $this->handleOAuthException($oException);
        }
    }

    /**
     * Session-based login for web/mobile clients.
     * POST: Authenticate user and create a session
     */
    public function login(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->jsonResponse(['status' => 'error', 'message' => 'POST required'], StatusCode::METHOD_NOT_ALLOWED);
            return;
        }

        $sBody = file_get_contents('php://input');
        $aData = json_decode($sBody, true) ?? [];
        $sEmail = $aData['email'] ?? '';
        $sPassword = $aData['password'] ?? '';

        if (empty($sEmail) || empty($sPassword)) {
            $this->jsonResponse(['status' => 'failed', 'msg' => 'Email and password are required.'], StatusCode::BAD_REQUEST);
            return;
        }

        $oUserModel = new UserCoreModel;

        if ($oUserModel->login($sEmail, $sPassword) !== true) {
            $this->jsonResponse(['status' => 'failed', 'msg' => 'Invalid email or password.'], StatusCode::UNAUTHORIZED);
            return;
        }

        $iUserId = $oUserModel->getId($sEmail);
        $oUserData = $oUserModel->readProfile($iUserId);

        if (empty($oUserData->profileId)) {
            $this->jsonResponse(['status' => 'failed', 'msg' => 'User profile not found.'], StatusCode::NOT_FOUND);
            return;
        }

        if (empty($oUserData->firstName)) {
            $oUserData->firstName = '';
        }

        $oUser = new UserCore;
        $oSession = new \PH7\Framework\Session\Session;
        $oSecurity = new \PH7\Framework\Mvc\Model\Security;

        $oUser->setAuth($oUserData, $oUserModel, $oSession, $oSecurity);

        $this->jsonResponse([
            'status' => 'success',
            'msg' => 'Login successful.',
            'profile_id' => (int) $oUserData->profileId,
            'username' => $oUserData->username,
        ]);
    }

    /**
     * POST /oauth2/logout
     * Destroy the current session and log out the user.
     */
    public function logout(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->jsonResponse(['status' => 'error', 'message' => 'POST required'], StatusCode::METHOD_NOT_ALLOWED);
            return;
        }

        $oSession = new \PH7\Framework\Session\Session;

        // Remove all user session data
        $oSession->remove('member_id');
        $oSession->remove('member_email');
        $oSession->remove('member_username');
        $oSession->remove('member_first_name');
        $oSession->remove('member_sex');
        $oSession->remove('member_group_id');
        $oSession->remove('member_ip');
        $oSession->remove('member_http_user_agent');
        $oSession->remove('member_token');

        // Regenerate session ID
        $oSession->regenerateId();

        $this->jsonResponse(['status' => 'success', 'msg' => 'Logged out successfully.']);
    }

    /**
     * Health check for OAuth2 module.
     */
    public function ping(): void
    {
        $this->jsonResponse(['return' => 'OAuth2 Pong']);
    }

    protected function createServerRequest(): \Psr\Http\Message\ServerRequestInterface
    {
        $oRequest = \GuzzleHttp\Psr7\ServerRequest::fromGlobals();

        $aParsedBody = $oRequest->getParsedBody();
        if (!empty($aParsedBody) && is_array($aParsedBody)) {
            $oRequest = $oRequest->withQueryParams(
                array_merge($oRequest->getQueryParams(), $aParsedBody)
            );
        }

        return $oRequest;
    }

    protected function handleOAuthException(OAuthServerException $oException): void
    {
        $oResponse = $oException->generateHttpResponse(new \GuzzleHttp\Psr7\Response());

        while (ob_get_level()) {
            ob_end_clean();
        }
        http_response_code($oResponse->getStatusCode());
        header('Content-Type: application/json; charset=utf-8');
        echo (string) $oResponse->getBody();
        exit;
    }

    private function setCorsHeaders(): void
    {
        $oCors = new AllowCors();
        $oCors->init();
        unset($oCors);
    }
}
