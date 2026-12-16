<?php

declare(strict_types=1);

namespace Tests\Feature\Http\Controllers\Google;

use App\Models\User;
use Tests\Feature\FeatureTestCase;

final class ConnectGoogleControllerTest extends FeatureTestCase
{
    public function testGuestIsRedirectedToLogin(): void
    {
        // Act
        $actual = $this->get('/auth/google');

        // Assert
        $actual->assertRedirect('/login');
    }

    public function testItRedirectsToGoogleWithTheConfiguredClientAndTheSessionState(): void
    {
        // Arrange
        config([
            'services.google.client_id' => 'client-id',
            'services.google.redirect' => 'http://localhost/auth/google/callback',
        ]);
        $user = User::factory()->createOne();

        // Act
        $actual = $this->actingAs($user)->get('/auth/google');

        // Assert
        $location = (string) $actual->headers->get('Location');
        parse_str((string) parse_url($location, PHP_URL_QUERY), $query);
        $this->assertSame('accounts.google.com', parse_url($location, PHP_URL_HOST));
        $this->assertSame('client-id', $query['client_id']);
        $this->assertSame('http://localhost/auth/google/callback', $query['redirect_uri']);
        $this->assertSame(40, strlen($query['state']));
        $actual->assertSessionHas('google_oauth_state', $query['state']);
    }
}
