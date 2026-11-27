<?php

namespace App\Security\Authenticator;

use App\Security\DevAuthBypass;
use App\Security\User\DevBypassUserProvider;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Exception\AuthenticationException;
use Symfony\Component\Security\Http\Authenticator\AbstractAuthenticator;
use Symfony\Component\Security\Http\Authenticator\Passport\Badge\UserBadge;
use Symfony\Component\Security\Http\Authenticator\Passport\Passport;
use Symfony\Component\Security\Http\Authenticator\Passport\SelfValidatingPassport;

/**
 * While the dev auth bypass is on, logs every request in as the fake "dev" user.
 *
 * Listed first in each firewall, so it also wins over a stale or invalid bearer
 * token that the frontend may still send. Does nothing when the bypass is off.
 */
final class DevBypassAuthenticator extends AbstractAuthenticator
{
    public function __construct(
        private readonly DevAuthBypass $bypass,
        private readonly DevBypassUserProvider $userProvider,
    ) {
    }

    public function supports(Request $request): ?bool
    {
        return $this->bypass->isEnabled();
    }

    public function authenticate(Request $request): Passport
    {
        return new SelfValidatingPassport(
            new UserBadge(DevBypassUserProvider::USERNAME, $this->userProvider->loadUserByIdentifier(...))
        );
    }

    public function onAuthenticationSuccess(Request $request, TokenInterface $token, string $firewallName): ?Response
    {
        return null;
    }

    public function onAuthenticationFailure(Request $request, AuthenticationException $exception): ?Response
    {
        return null;
    }
}
