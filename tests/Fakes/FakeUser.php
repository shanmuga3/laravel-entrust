<?php

namespace Shanmuga\LaravelEntrust\Tests\Fakes;

use Illuminate\Contracts\Auth\Authenticatable;

/**
 * An in-memory user for tests that do not need a database.
 */
class FakeUser implements Authenticatable
{
    public array $lastAbilityOptions = [];

    public function __construct(public array $roles = [], public array $permissions = [], public int $id = 1)
    {
    }

    public function hasRole($roles, $requireAll = false)
    {
        return $this->check((array) $roles, $this->roles, $requireAll);
    }

    public function hasPermission($permissions, $requireAll = false)
    {
        return $this->check((array) $permissions, $this->permissions, $requireAll);
    }

    public function ability($roles, $permissions, $options = [])
    {
        $this->lastAbilityOptions = $options;
        $results = array_merge(
            array_map(fn ($r) => in_array($r, $this->roles, true), (array) $roles),
            array_map(fn ($p) => in_array($p, $this->permissions, true), (array) $permissions),
        );

        return ($options['validate_all'] ?? false)
            ? ! in_array(false, $results, true)
            : in_array(true, $results, true);
    }

    private function check(array $wanted, array $has, bool $requireAll): bool
    {
        $found = array_intersect($wanted, $has);

        return $requireAll ? count($found) === count($wanted) : count($found) > 0;
    }

    public function getAuthIdentifierName()
    {
        return 'id';
    }

    public function getAuthIdentifier()
    {
        return $this->id;
    }

    public function getAuthPasswordName()
    {
        return 'password';
    }

    public function getAuthPassword()
    {
        return '';
    }

    public function getRememberToken()
    {
        return null;
    }

    public function setRememberToken($value)
    {
    }

    public function getRememberTokenName()
    {
        return 'remember_token';
    }
}
