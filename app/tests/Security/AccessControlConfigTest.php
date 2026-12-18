<?php

namespace App\Tests\Security;

use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Security\Core\Authorization\Voter\AuthenticatedVoter;
use Symfony\Component\Yaml\Yaml;

/**
 * Guards access_control against attributes that no voter supports.
 *
 * An unsupported attribute (e.g. the Symfony 5 IS_AUTHENTICATED_ANONYMOUSLY) is
 * not an error: every voter abstains and the request is silently denied. The
 * allowed IS_* attributes are read from the installed AuthenticatedVoter, so the
 * check follows Symfony upgrades.
 */
class AccessControlConfigTest extends KernelTestCase
{
    public function testAccessControlOnlyUsesSupportedAttributes(): void
    {
        $supported = array_values((new \ReflectionClass(AuthenticatedVoter::class))->getConstants());
        $container = static::getContainer();

        $config = Yaml::parseFile(static::$kernel->getProjectDir() . '/config/packages/security.yaml');
        $rules = $config['security']['access_control'] ?? [];
        $this->assertNotEmpty($rules);

        foreach ($rules as $rule) {
            foreach ((array) ($rule['roles'] ?? []) as $role) {
                if (preg_match('/^%(.+)%$/', $role, $m)) {
                    $role = $container->getParameter($m[1]);
                }

                $this->assertTrue(
                    str_starts_with($role, 'ROLE_') || in_array($role, $supported, true),
                    sprintf('access_control rule for "%s" uses "%s", which no voter supports; requests would be denied.', $rule['path'] ?? '?', $role)
                );
            }
        }
    }
}
