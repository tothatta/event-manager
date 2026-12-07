<?php

namespace App\Services\Auth;

use App\Models\User;
use Http\Discovery\Psr17FactoryDiscovery;
use Illuminate\Auth\AuthenticationException;
use Laravel\Passport\AccessToken;
use Laravel\Passport\Passport;
use League\OAuth2\Server\AuthorizationServer;
use League\OAuth2\Server\Exception\OAuthServerException;
use RuntimeException;

/**
 * Issues OAuth 2.0 tokens with Laravel Passport.
 *
 * The SPA never talks to /oauth/token directly. This service performs the
 * password / refresh_token grants on its behalf, so the OAuth client details
 * stay on the backend and the API exposes one simple auth contract.
 */
class AuthService
{
    public function __construct(private readonly AuthorizationServer $server) {}

    /**
     * Authenticate a user with e-mail and password (OAuth 2.0 password grant).
     *
     * @param  array{email: string, password: string}  $credentials
     * @return array{access_token: string, refresh_token: string, token_type: string, expires_in: int}
     *
     * @throws AuthenticationException
     */
    public function login(array $credentials): array
    {
        return $this->requestToken([
            'grant_type' => 'password',
            'username' => $credentials['email'],
            'password' => $credentials['password'],
            'scope' => '',
        ]);
    }

    /**
     * Exchange a refresh token for a new access token / refresh token pair.
     * The used refresh token and its access token are revoked.
     *
     * @return array{access_token: string, refresh_token: string, token_type: string, expires_in: int}
     *
     * @throws AuthenticationException
     */
    public function refresh(string $refreshToken): array
    {
        return $this->requestToken([
            'grant_type' => 'refresh_token',
            'refresh_token' => $refreshToken,
            'scope' => '',
        ]);
    }

    /**
     * Revoke the access token used for the current request and its refresh token.
     */
    public function logout(User $user): void
    {
        /** @var AccessToken|null $token */
        $token = $user->token();
        $tokenId = $token?->oauth_access_token_id;

        if (! $tokenId) {
            return;
        }

        Passport::token()->newQuery()->whereKey($tokenId)->update(['revoked' => true]);

        Passport::refreshToken()->newQuery()
            ->where('access_token_id', $tokenId)
            ->update(['revoked' => true]);
    }

    /**
     * @param  array<string, string>  $params
     * @return array{access_token: string, refresh_token: string, token_type: string, expires_in: int}
     *
     * @throws AuthenticationException
     */
    private function requestToken(array $params): array
    {
        $clientId = config('auth.passport.password_client_id');

        if (! $clientId) {
            throw new RuntimeException(
                'PASSPORT_PASSWORD_CLIENT_ID is not set. Create a client with '
                .'"php artisan passport:client --password --public --provider=users".'
            );
        }

        $request = Psr17FactoryDiscovery::findServerRequestFactory()
            ->createServerRequest('POST', '/oauth/token')
            ->withParsedBody($params + ['client_id' => $clientId]);

        $response = Psr17FactoryDiscovery::findResponseFactory()->createResponse();

        try {
            $response = $this->server->respondToAccessTokenRequest($request, $response);
        } catch (OAuthServerException $e) {
            // Wrong credentials, or an invalid / expired / revoked refresh token.
            if (in_array($e->getErrorType(), ['invalid_grant', 'invalid_request', 'invalid_credentials'], true)) {
                throw new AuthenticationException('Invalid credentials.');
            }

            throw $e;
        }

        $payload = json_decode((string) $response->getBody(), true);

        return [
            'access_token' => $payload['access_token'],
            'refresh_token' => $payload['refresh_token'],
            'token_type' => 'bearer',
            'expires_in' => (int) $payload['expires_in'],
        ];
    }
}
