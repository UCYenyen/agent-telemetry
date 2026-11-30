<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        // What a master-password login stores (LoginController::store)
        $this->withSession([
            'agent_host.authenticated' => true,
            'agent_host.user' => ['id' => 0, 'name' => 'UCYenyen', 'username' => 'ucyenyen', 'email' => 'bryankunhahaha@gmail.com', 'role' => 'admin'],
        ]);
    }
}
