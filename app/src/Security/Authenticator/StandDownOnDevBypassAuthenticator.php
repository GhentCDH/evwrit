<?php

namespace App\Security\Authenticator;

use App\Security\DevAuthBypass;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Exception\AuthenticationException;
use Symfony\Component\Security\Http\Authenticator\AuthenticatorInterface;
use Symfony\Component\Security\Http\Authenticator\Passport\Passport;

/**
 * Decorates the Keycloak bearer authenticator so it stands down while the dev
 * auth bypass is on.
 *
 * Symfony keeps running the remaining authenticators after one succeeds without a
 * response, so without this a stale or invalid bearer token would still be
 * rejected with a 403 even though DevBypassAuthenticator already logged the
 * request in.
 */
final class StandDownOnDevBypassAuthenticator implements AuthenticatorInterface
{
    public function __construct(
        private readonly AuthenticatorInterface $inner,
        private readonly DevAuthBypass $bypass,
    ) {
    }

    public function supports(Request $request): ?bool
    {
        return $this->bypass->isEnabled() ? false : $this->inner->supports($request);
    }

    public function authenticate(Request $request): Passport
    {
        return $this->inner->authenticate($request);
    }

    public function createToken(Passport $passport, string $firewallName): TokenInterface
    {
        return $this->inner->createToken($passport, $firewallName);
    }

    public function onAuthenticationSuccess(Request $request, TokenInterface $token, string $firewallName): ?Response
    {
        return $this->inner->onAuthenticationSuccess($request, $token, $firewallName);
    }

    public function onAuthenticationFailure(Request $request, AuthenticationException $exception): ?Response
    {
        return $this->inner->onAuthenticationFailure($request, $exception);
    }
}
