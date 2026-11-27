<?php

namespace App\Tests\Security;

use App\Security\Authenticator\DevBypassAuthenticator;
use App\Security\Authenticator\StandDownOnDevBypassAuthenticator;
use App\Security\DevAuthBypass;
use App\Security\User\DevBypassUserProvider;
use App\Security\User\DevUser;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Security\Core\Exception\UnsupportedUserException;
use Symfony\Component\Security\Core\Exception\UserNotFoundException;
use Symfony\Component\Security\Core\User\UserInterface;
use Symfony\Component\Security\Http\Authenticator\AuthenticatorInterface;
use Symfony\Component\Security\Http\Authenticator\Passport\Badge\UserBadge;
use Symfony\Component\Security\Http\Authenticator\Passport\SelfValidatingPassport;

class DevAuthBypassTest extends TestCase
{
    private static function on(): DevAuthBypass
    {
        return new DevAuthBypass('dev', true);
    }

    private static function off(): DevAuthBypass
    {
        return new DevAuthBypass('dev', false);
    }

    // --- the switch itself ---------------------------------------------------

    public function testEnabledOnlyInDevWithFlagSet(): void
    {
        $this->assertTrue((new DevAuthBypass('dev', true))->isEnabled());
        $this->assertFalse((new DevAuthBypass('dev', false))->isEnabled());
    }

    /** @dataProvider nonDevEnvironments */
    public function testNeverEnabledOutsideDev(string $env): void
    {
        $this->assertFalse((new DevAuthBypass($env, true))->isEnabled());
    }

    public static function nonDevEnvironments(): array
    {
        return [['prod'], ['qas'], ['test'], ['']];
    }

    // --- authenticator -------------------------------------------------------

    public function testAuthenticatorIgnoresRequestsWhenOff(): void
    {
        $authenticator = new DevBypassAuthenticator(self::off(), new DevBypassUserProvider(self::off()));
        $this->assertFalse($authenticator->supports(new Request()));
    }

    public function testAuthenticatorTakesEveryRequestWhenOn(): void
    {
        $authenticator = new DevBypassAuthenticator(self::on(), new DevBypassUserProvider(self::on()));

        $withStaleToken = new Request();
        $withStaleToken->headers->set('Authorization', 'Bearer expired.jwt.token');

        $this->assertTrue($authenticator->supports(new Request()));
        $this->assertTrue($authenticator->supports($withStaleToken));
    }

    public function testAuthenticatorLogsInDevUserWithAllAppRoles(): void
    {
        $authenticator = new DevBypassAuthenticator(self::on(), new DevBypassUserProvider(self::on()));

        $user = $authenticator->authenticate(new Request())->getUser();

        $this->assertInstanceOf(DevUser::class, $user);
        $this->assertSame(DevBypassUserProvider::USERNAME, $user->getUserIdentifier());
        // base.html.twig renders app.user.getDisplayName(), like a KeycloakUser
        $this->assertSame('Dev (auth bypass)', $user->getDisplayName());
        $this->assertEqualsCanonicalizing(
            ['ROLE_USER', 'ROLE_EDITOR', 'ROLE_ADMIN'],
            $user->getRoles()
        );
    }

    public function testAuthenticatorLetsTheRequestContinue(): void
    {
        $authenticator = new DevBypassAuthenticator(self::on(), new DevBypassUserProvider(self::on()));
        $request = new Request();
        $token = $authenticator->createToken($authenticator->authenticate($request), 'main');

        $this->assertNull($authenticator->onAuthenticationSuccess($request, $token, 'main'));
    }

    // --- Keycloak bearer authenticator decorator --------------------------

    public function testKeycloakBearerStandsDownWhileOn(): void
    {
        // Symfony keeps running later authenticators after a success without a
        // response, so a stale bearer token would otherwise still fail with 403.
        $inner = $this->createMock(AuthenticatorInterface::class);
        $inner->expects($this->never())->method('supports');

        $request = new Request();
        $request->headers->set('Authorization', 'Bearer expired.jwt.token');

        $this->assertFalse((new StandDownOnDevBypassAuthenticator($inner, self::on()))->supports($request));
    }

    public function testKeycloakBearerWorksNormallyWhenOff(): void
    {
        $inner = $this->createMock(AuthenticatorInterface::class);
        $inner->method('supports')->willReturn(true);
        $passport = new SelfValidatingPassport(new UserBadge('someone'));
        $inner->method('authenticate')->willReturn($passport);

        $decorated = new StandDownOnDevBypassAuthenticator($inner, self::off());

        $this->assertTrue($decorated->supports(new Request()));
        $this->assertSame($passport, $decorated->authenticate(new Request()));
    }

    // --- user provider (session refresh on the stateful main firewall) -------

    public function testProviderRefreshesDevUserWhileOn(): void
    {
        $provider = new DevBypassUserProvider(self::on());
        $user = $provider->loadUserByIdentifier(DevBypassUserProvider::USERNAME);

        $this->assertSame(DevBypassUserProvider::USERNAME, $provider->refreshUser($user)->getUserIdentifier());
    }

    public function testProviderDropsDevUserFromSessionOnceOff(): void
    {
        // A session created while the bypass was on must not keep you logged in.
        $user = (new DevBypassUserProvider(self::on()))->loadUserByIdentifier(DevBypassUserProvider::USERNAME);

        $this->expectException(UserNotFoundException::class);
        (new DevBypassUserProvider(self::off()))->refreshUser($user);
    }

    public function testProviderCannotLoadUsersWhenOff(): void
    {
        $this->expectException(UserNotFoundException::class);
        (new DevBypassUserProvider(self::off()))->loadUserByIdentifier(DevBypassUserProvider::USERNAME);
    }

    public function testProviderOnlyHandlesDevUsers(): void
    {
        $provider = new DevBypassUserProvider(self::on());

        $this->assertTrue($provider->supportsClass(DevUser::class));
        $this->assertFalse($provider->supportsClass(UserInterface::class));

        $this->expectException(UnsupportedUserException::class);
        $provider->refreshUser($this->createMock(UserInterface::class));
    }
}
