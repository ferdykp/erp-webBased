<?php

namespace Tests;

use Illuminate\Contracts\Auth\Authenticatable as UserContract;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    public function actingAs(UserContract $user, $guard = null)
    {
        // auth.session (AuthenticateSession) pins the first user's password hash in the session;
        // a test that switches users needs that pin cleared, as a real sign-in would.
        $this->app['session']->forget('password_hash_'.($guard ?? config('auth.defaults.guard')));

        return parent::actingAs($user, $guard);
    }
}
