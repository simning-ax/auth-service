<?php

declare(strict_types=1);

namespace Tests\Integration\Http\Actions\Auth;

use Slim\Psr7\Factory\ServerRequestFactory;
use Tests\Integration\BaseApiTestCases;

class LogoutEndpointTest extends BaseApiTestCases {
    public function testLogoutReturns200AndClearsCookie() : void {
        $request = (new ServerRequestFactory())
            ->createServerRequest(
                'DELETE',
                '/auth/refresh',
            )
            ->withCookieParams([
                'refreshToken' => 'test-refresh-token',
            ]);

        $response = $this->app->handle($request);

        self::assertSame(
            200,
            $response->getStatusCode(),
        );

        $payload = json_decode(
            (string)$response->getBody(),
            true,
        );

        self::assertIsArray($payload);
        self::assertSame(
            'Utloggad',
            $payload['data']['message'],
        );

        $cookie = $response->getHeaderLine('Set-Cookie');

        self::assertStringContainsString(
            'refreshToken=;',
            $cookie,
        );

        self::assertStringContainsString(
            'Max-Age=0',
            $cookie,
        );

        self::assertStringContainsString(
            'Path=/auth/refresh',
            $cookie,
        );

        self::assertStringContainsString(
            'HttpOnly',
            $cookie,
        );

        self::assertStringContainsString(
            'Secure',
            $cookie,
        );

        self::assertStringContainsString(
            'SameSite=Strict',
            $cookie,
        );

        $this->validateRequest($request);

        $this->validateResponse(
            '/auth/refresh',
            'delete',
            $response,
        );
    }
}
