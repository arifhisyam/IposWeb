<?php

namespace Tests\Concerns;

use App\Models\User;

trait SignsInAsMaster
{
    protected function signIn(): User
    {
        $user = User::factory()->create([
            'is_super_admin' => true,
            'is_active' => true,
        ]);
        $this->actingAs($user);

        return $user;
    }
}
