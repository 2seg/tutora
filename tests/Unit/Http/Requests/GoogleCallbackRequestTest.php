<?php

declare(strict_types=1);

namespace Tests\Unit\Http\Requests;

use App\Exceptions\CalendarConnectionFailed;
use App\Http\Requests\GoogleCallbackRequest;
use Illuminate\Session\ArraySessionHandler;
use Illuminate\Session\Store;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Unit\UnitTestCase;

final class GoogleCallbackRequestTest extends UnitTestCase
{
    private readonly Store $session;

    protected function setUp(): void
    {
        $this->session = new Store('session', new ArraySessionHandler(10));
        $this->session->put('google_oauth_state', 'expected-state');
    }

    public static function failingQueries(): iterable
    {
        $connectionFailed = 'settings.google.errors.connection_failed';

        yield 'missing state' => [['code' => 'code'], $connectionFailed];
        yield 'wrong state' => [['code' => 'code', 'state' => 'wrong'], $connectionFailed];
        yield 'missing code' => [['state' => 'expected-state'], $connectionFailed];
        yield 'access denied' => [
            ['error' => 'access_denied', 'state' => 'expected-state'],
            'settings.google.errors.access_denied',
        ];
    }

    public function testItReturnsTheAuthorizationCode(): void
    {
        // Arrange
        $request = $this->makeRequest(['code' => 'authorization-code', 'state' => 'expected-state']);

        // Act
        $actual = $request->getAuthorizationCode();

        // Assert
        $this->assertSame('authorization-code', $actual);
    }

    public function testItForgetsTheStateOnceUsed(): void
    {
        // Arrange
        $request = $this->makeRequest(['code' => 'authorization-code', 'state' => 'expected-state']);

        // Act
        $request->getAuthorizationCode();

        // Assert
        $this->assertFalse($this->session->has('google_oauth_state'));
    }

    #[DataProvider('failingQueries')]
    public function testItFailsWithTheMatchingMessage(array $query, string $expected): void
    {
        // Assert
        $this->expectExceptionObject(new CalendarConnectionFailed($expected));

        // Arrange
        $request = $this->makeRequest($query);

        // Act
        $request->getAuthorizationCode();
    }

    public function testItFailsWhenNoConnectionWasStarted(): void
    {
        // Assert
        $this->expectException(CalendarConnectionFailed::class);

        // Arrange
        $this->session->forget('google_oauth_state');
        $request = $this->makeRequest(['code' => 'authorization-code', 'state' => '']);

        // Act
        $request->getAuthorizationCode();
    }

    private function makeRequest(array $query): GoogleCallbackRequest
    {
        $request = new GoogleCallbackRequest($query);
        $request->setLaravelSession($this->session);

        return $request;
    }
}
