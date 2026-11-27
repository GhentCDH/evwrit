<?php

namespace App\Security\User;

use Symfony\Component\Security\Core\User\UserInterface;

/**
 * The fake user that every request runs as while the dev auth bypass is on.
 *
 * Exposes the KeycloakUser getters the templates use (e.g. getDisplayName() in
 * base.html.twig), so pages render as they do for a real logged-in user.
 */
final class DevUser implements UserInterface
{
    /** @param string[] $roles */
    public function __construct(
        private readonly string $identifier,
        private readonly array $roles,
    ) {
    }

    public function getUserIdentifier(): string
    {
        return $this->identifier;
    }

    public function getRoles(): array
    {
        return $this->roles;
    }

    public function getId(): string
    {
        return $this->identifier;
    }

    public function getDisplayName(): string
    {
        return 'Dev (auth bypass)';
    }

    public function getEmail(): ?string
    {
        return null;
    }

    public function eraseCredentials(): void
    {
    }

    public function __toString(): string
    {
        return $this->identifier;
    }
}
