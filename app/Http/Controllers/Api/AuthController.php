<?php

namespace App\Http\Controllers\Api;

use App\Exceptions\InvalidRefreshTokenException;
use App\Http\Requests\LogoutRequest;
use App\Http\Requests\RefreshTokenRequest;
use App\Services\FcmTokenService;
use App\Services\RefreshTokenService;
use App\Traits\IssuesSanctumTokens;

class AuthController extends BaseController
{
    use IssuesSanctumTokens;

    public function __construct(
        protected FcmTokenService $fcmTokenService,
        protected RefreshTokenService $refreshTokenService,
    ) {}

    public function logout(LogoutRequest $request)
    {
        // Not the cached copy from CacheAuthUser: that one still holds the access
        // token of whichever request filled the cache, so the wrong token would be revoked.
        $user = $request->user();

        // Delete specific FCM token if provided
        if ($request->has('fcm_token')) {
            $this->fcmTokenService->deleteByToken($request->fcm_token);
        }

        // revoke access token
        $token = $user->currentAccessToken();
        $token->delete();

        // revoke refresh tokens for this device only (if identifiers present)
        if ($request->has('device_type') || $request->has('imei')) {
            $this->refreshTokenService->revokeForDevice(
                $user->id,
                $request->device_type,
                $request->imei
            );
        } else {
            // fallback: revoke everything
            $this->refreshTokenService->revokeAllForUser($user->id);
        }

        auth()->guard('web')->logout();

        return $this->apiResponse(message: 'logout successfuly');
    }

    /**
     * Exchange an unexpired refresh token for a new access token.
     */
    public function refresh(RefreshTokenRequest $request)
    {
        try {
            [$refreshToken, $user] = $this->refreshTokenService->rotateByPlain($request->refresh_token);
            $token = $this->generateToken($user);

            return $this->apiResponse([
                'token' => $token,
                'refresh_token' => $refreshToken,
            ], 'token refreshed successfully');
        } catch (InvalidRefreshTokenException $e) {
            return $this->apiErrorResponse($e->getMessage(), 401);
        }
    }
}
