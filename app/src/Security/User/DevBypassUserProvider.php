<?php

namespace App\Security\User;

use App\Security\DevAuthBypass;
use Symfony\Component\Security\Core\Exception\UnsupportedUserException;
use Symfony\Component\Security\Core\Exception\UserNotFoundException;
use Symfony\Component\Security\Core\User\UserInterface;
use Symfony\Component\Security\Core\User\UserProviderInterface;

/**
 * Supplies the fake "dev" user while the dev auth bypass is on.
 *
 * Chained after the Keycloak provider on the stateful main firewall so the
 * session can refresh the dev user. Once the bypass is switched off, refreshing
 * fails and the session falls back to the normal Keycloak login.
 */
final class DevBypassUserProvider implements UserProviderInterface
{
    public const USERNAME = 'dev';
    private const ROLES = ['ROLE_USER', 'ROLE_EDITOR', 'ROLE_ADMIN'];

    public function __construct(private readonly DevAuthBypass $bypass)
    {
    }

    public function loadUserByIdentifier(string $identifier): UserInterface
    {
        if (!$this->bypass->isEnabled() || self::USERNAME !== $identifier) {
            throw new UserNotFoundException();
        }

        return new DevUser(self::USERNAME, self::ROLES);
    }

    public function refreshUser(UserInterface $user): UserInterface
    {
        if (!$user instanceof DevUser) {
            throw new UnsupportedUserException(sprintf('Instances of "%s" are not supported.', get_debug_type($user)));
        }

        return $this->loadUserByIdentifier($user->getUserIdentifier());
    }

    public function supportsClass(string $class): bool
    {
        return DevUser::class === $class;
    }
}
