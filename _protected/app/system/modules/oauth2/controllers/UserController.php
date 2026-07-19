<?php
/**
 * OAuth2 User API Controller
 *
 * Provides user-related API endpoints protected by OAuth2.
 *
 * @package PH7 / OAuth2 / Controller
 */

namespace PH7;

use League\OAuth2\Server\Exception\OAuthServerException;
use PH7\JustHttp\StatusCode;
use PH7\OAuth2\Models\OAuth2ServerFactory;

class UserController extends MainController
{
    protected UserCoreModel $oUserModel;

    public function __construct()
    {
        parent::__construct();
        $this->oUserModel = new UserCoreModel;
    }

    /**
     * GET /oauth2/user/me
     * Get current authenticated user profile
     */
    public function me(): void
    {
        try {
            $sUserId = $this->validateTokenAndGetUserId();

            $oUser = $this->oUserModel->readProfile((int) $sUserId);

            if (empty($oUser->profileId)) {
                $this->jsonResponse(['status' => 'error', 'message' => 'User not found'], StatusCode::NOT_FOUND);
                return;
            }

            $this->jsonResponse([
                'profile_id' => $oUser->profileId,
                'username' => $oUser->username,
                'email' => $oUser->email,
                'first_name' => $oUser->firstName,
                'last_name' => $oUser->lastName,
                'sex' => $oUser->sex,
                'match_sex' => $oUser->matchSex,
                'avatar' => $oUser->avatar,
                'country' => $oUser->country ?? '',
                'city' => $oUser->city ?? '',
                'description' => $oUser->description ?? '',
                'join_date' => $oUser->joinDate,
                'last_activity' => $oUser->lastActivity,
            ]);
        } catch (OAuthServerException $oException) {
            $this->handleOAuthException($oException);
        }
    }

    /**
     * PUT /oauth2/user/update
     * Update current authenticated user profile
     */
    public function updateMe(): void
    {
        try {
            $oRequest = $this->createServerRequest();
            if ($oRequest->getMethod() !== 'PUT') {
                $this->jsonResponse([], StatusCode::METHOD_NOT_ALLOWED);
                return;
            }

            $sUserId = $this->validateTokenAndGetUserId();
            $aData = json_decode((string) $oRequest->getBody(), true);

            $aAllowedFields = ['firstName', 'lastName', 'description', 'sex', 'matchSex'];
            $aUpdateData = [];

            foreach ($aAllowedFields as $sField) {
                if (isset($aData[$sField])) {
                    $aUpdateData[$sField] = $aData[$sField];
                }
            }

            if (empty($aUpdateData)) {
                $this->jsonResponse(['status' => 'error', 'message' => 'No valid fields to update'], StatusCode::BAD_REQUEST);
                return;
            }

            $bUpdated = $this->oUserModel->updateProfile((int) $sUserId, $aUpdateData);

            if ($bUpdated) {
                $oUser = $this->oUserModel->readProfile((int) $sUserId);
                $this->jsonResponse(['status' => 'success', 'profile_id' => $oUser->profileId]);
            } else {
                $this->jsonResponse(['status' => 'error', 'message' => 'Failed to update profile'], StatusCode::INTERNAL_SERVER_ERROR);
            }
        } catch (OAuthServerException $oException) {
            $this->handleOAuthException($oException);
        }
    }

    /**
     * GET /oauth2/user/{id}
     * Get user profile by ID
     */
    public function user(int $iId): void
    {
        try {
            $this->validateTokenAndGetUserId();

            $oUser = $this->oUserModel->readProfile($iId);

            if (empty($oUser->profileId)) {
                $this->jsonResponse(['status' => 'error', 'message' => 'Profile not found'], StatusCode::NOT_FOUND);
                return;
            }

            $this->jsonResponse([
                'profile_id' => $oUser->profileId,
                'username' => $oUser->username,
                'first_name' => $oUser->firstName,
                'last_name' => $oUser->lastName,
                'sex' => $oUser->sex,
                'avatar' => $oUser->avatar,
                'country' => $oUser->country ?? '',
                'city' => $oUser->city ?? '',
                'description' => $oUser->description ?? '',
                'join_date' => $oUser->joinDate,
                'last_activity' => $oUser->lastActivity,
            ]);
        } catch (OAuthServerException $oException) {
            $this->handleOAuthException($oException);
        }
    }

    /**
     * GET /oauth2/users
     * Get all users with pagination
     */
    public function users(
        string $sOrder = SearchCoreModel::LAST_ACTIVITY,
        ?int $iOffset = null,
        ?int $iLimit = null
    ): void {
        try {
            $this->validateTokenAndGetUserId();

            $oUsers = $this->oUserModel->getProfiles($sOrder, $iOffset, $iLimit);

            if (!empty($oUsers)) {
                $this->jsonResponse((array) $oUsers);
            } else {
                $this->jsonResponse(['status' => 'error', 'message' => 'No profiles found'], StatusCode::NOT_FOUND);
            }
        } catch (OAuthServerException $oException) {
            $this->handleOAuthException($oException);
        }
    }

    private function validateTokenAndGetUserId(): string
    {
        $oServer = OAuth2ServerFactory::getResourceServer();
        $oRequest = $this->createServerRequest();
        $oRequest = $oServer->validateAuthenticatedRequest($oRequest);

        return $oRequest->getAttribute('oauth_user_id');
    }
}
