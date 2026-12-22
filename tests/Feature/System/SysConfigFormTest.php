<?php

namespace Tests\Feature\System;

use Idea\Framework\Services\ServiceCache;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Modules\System\Livewire\Form\SysConfigForm;
use ReflectionMethod;
use Tests\TestCase;

class SysConfigFormTest extends TestCase
{

    use DatabaseTransactions;

    private function invokeSaveData(array $data)
    {
        $component = Livewire::test(SysConfigForm::class, ['data' => [], 'params' => []]);

        return (new ReflectionMethod($component->instance(), 'saveData'))
            ->invoke($component->instance(), $data);
    }

    public function test_saves_existing_config_and_clears_cache(): void
    {
        DB::table('sys_config_data')->insert([
            'label' => 'Nome da loja',
            'path' => 'general/store_information/name',
            'value' => 'Antigo',
        ]);

        // Cache usado pelo SysConfigRepository::getConfigs
        $cache = app(ServiceCache::class);
        $cache->remember('sys_config_all', ['store_host'], fn() => ['general/store_information/name' => 'Antigo']);

        $this->invokeSaveData(['general/store_information/name' => 'Novo']);

        $this->assertDatabaseHas('sys_config_data', [
            'path' => 'general/store_information/name',
            'value' => 'Novo',
        ]);

        // Cache invalidado (limpo por tags)
        $this->assertSame(
            ['general/store_information/name' => 'Novo'],
            $cache->remember('sys_config_all', ['store_host'], fn() => ['general/store_information/name' => 'Novo'])
        );
    }

    public function test_creates_new_config_path_with_label(): void
    {
        $this->invokeSaveData(['general/nova_config' => 'valor']);

        $this->assertDatabaseHas('sys_config_data', [
            'path' => 'general/nova_config',
            'label' => 'general/nova_config',
            'value' => 'valor',
        ]);
    }

}
