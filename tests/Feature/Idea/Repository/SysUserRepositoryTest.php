<?php

namespace Tests\Feature\Idea\Repository;

use Idea\Framework\Repository\System\SysUserRepository;
use Tests\TestCase;

class SysUserRepositoryTest extends TestCase
{

    public function test_get_user_by_id_returns_empty_array_when_missing(): void
    {
        // Antes: "Call to a member function toArray() on null"
        $this->assertSame([], SysUserRepository::getUserById(999999));
    }

}
