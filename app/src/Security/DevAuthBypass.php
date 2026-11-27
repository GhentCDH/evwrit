<?php

namespace App\Security;

/**
 * Development-only switch that makes every request public.
 *
 * Turned on by DEV_AUTH_BYPASS=1, but only ever active when APP_ENV=dev: in any
 * other environment the flag is ignored, so it cannot open up a deployed site.
 *
 * Used by DevBypassAuthenticator (logs every request in as a fake dev user with
 * all app roles), StandDownOnDevBypassAuthenticator and DevBypassUserProvider.
 */
final class DevAuthBypass
{
    private readonly bool $enabled;

    public function __construct(string $environment, bool $flag)
    {
        $this->enabled = $flag && 'dev' === $environment;
    }

    public function isEnabled(): bool
    {
        return $this->enabled;
    }
}
