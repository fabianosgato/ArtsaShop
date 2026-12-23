<?php

namespace Tests\Feature\System;

use App\Models\SysGroup;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Modules\System\Livewire\Form\SysUserForm;
use Tests\TestCase;

class SysUserFormTest extends TestCase
{

    use DatabaseTransactions;

    private int $groupId;

    protected function setUp(): void
    {
        parent::setUp();

        $this->groupId = SysGroup::query()->create([
            'group_name' => 'Administradores',
            'status' => 1,
        ])->group_id;
    }

    /**
     * Retorna as chaves de erro de validação do form
     */
    private function errorKeys(array $mountData, array $fillData): array
    {
        $component = Livewire::test(SysUserForm::class, [
            'data' => $mountData,
            'params' => [],
        ])->fillForm($fillData);

        try {
            $component->instance()->form->getState();
            return [];
        } catch (ValidationException $e) {
            return array_keys($e->errors());
        }
    }

    public function test_password_is_required_on_create(): void
    {
        $errors = $this->errorKeys([], [
            'name' => 'Usuário Teste',
            'email' => 'usuario@exemplo.com',
            'group_id' => $this->groupId,
            'password' => '',
        ]);

        $this->assertContains('data.password', $errors);
    }

    public function test_password_is_optional_on_edit(): void
    {
        $user = User::query()->create([
            'name' => 'Usuário Existente',
            'email' => 'existente@exemplo.com',
            'password' => Hash::make('senha'),
            'group_id' => $this->groupId,
            'status' => true,
        ]);

        $errors = $this->errorKeys($user->toArray(), [
            'password' => '',
        ]);

        $this->assertNotContains('data.password', $errors);
    }


    public function test_form_creates_user(): void
    {
        $email = 'novo-' . uniqid() . '@exemplo.com';

        Livewire::test(SysUserForm::class, ['data' => [], 'params' => []])
            ->fillForm([
                'name' => 'Novo Usuário',
                'email' => $email,
                'group_id' => $this->groupId,
                'password' => 'Senha@123',
                'status' => true,
            ])
            ->call('save');

        $this->assertDatabaseHas('sys_users', ['email' => $email]);
    }

}
