<?php

namespace Tests;

use App\Http\Middleware\EnsureAdminTwoFactor;
use App\Models\User;
use Illuminate\Contracts\Auth\Authenticatable as UserContract;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    /**
     * Admin di test dianggap sudah lolos tantangan 2FA (factory admin() memiliki 2FA aktif).
     * Test khusus 2FA memakai actingAsWithoutTwoFactor().
     */
    public function actingAs(UserContract $user, $guard = null)
    {
        parent::actingAs($user, $guard);

        if ($user instanceof User && $user->isAdmin()) {
            $this->withSession([EnsureAdminTwoFactor::SESSION_KEY => $user->id]);
        }

        return $this;
    }

    public function actingAsWithoutTwoFactor(UserContract $user, $guard = null)
    {
        return parent::actingAs($user, $guard);
    }
}
