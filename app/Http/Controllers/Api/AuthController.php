<?php

namespace App\Http\Controllers\Api;

use App\DTOs\UserLoginDTO;
use App\Http\Requests\LoginRequest;
use App\Http\Requests\LogoutRequest;
use App\Http\Requests\RefreshTokenRequest;
use App\Services\FcmTokenService;
use App\Services\QrCodeCredentialsService;
use App\Services\RefreshTokenService;
use App\Services\UserService;
use App\Traits\IssuesSanctumTokens;

class AuthController extends BaseController
{
    use IssuesSanctumTokens;

    public function __construct(
        protected UserService $userService,
        protected FcmTokenService $fcmTokenService,
        protected RefreshTokenService $refreshTokenService,
        protected QrCodeCredentialsService $qrCodeCredentialsService,
    ) {}

    public function login(LoginRequest $request)
    {
        try {
            $credentials = collect($this->qrCodeCredentialsService->decode($request->qr_code));

            // SSO-linked accounts must use /api/auth/sso/login instead.
            if ($this->userService->requiresSsoLogin((string) $credentials->get('membership_code'))) {
                return $this->apiErrorResponse(trans('messages.sso_login_required'), 403);
            }

            $input = new UserLoginDTO(...$credentials->only(
                'membership_code',
                'name',
                'groups',
                // 'password',
                // 'email',
            ));

            $user = $this->userService->updateOrcreate($input);
            $user->load([
                'roles:id,name',
                'media',
                'groups' => function ($q) {
                    $q->where('group_id', '!=', 1);
                },
            ]);

            return $this->completeMobileLogin($request, $user);
        } catch (\InvalidArgumentException $e) {
            // Thrown only for user-facing QR problems (invalid, expired, already used).
            return $this->apiErrorResponse($e->getMessage(), 400);
        } catch (\Exception $e) {
            report($e);

            return $this->apiErrorResponse(__('messages.error_occurred'), 400);
        }
    }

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
        } catch (\RuntimeException $e) {
            return $this->apiErrorResponse($e->getMessage(), 401);
        }
    }
}
