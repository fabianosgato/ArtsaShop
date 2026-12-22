<?php

namespace Tests\Feature\Eav;

use Idea\Framework\Repository\Eav\EavAttributeOptionValueRepository;
use Idea\Framework\Repository\Eav\EavEntityAttributeOptionRepository;
use Idea\Framework\Repository\Eav\EavEntityAttributeRepository;
use Modules\Eav\Services\EavAttributeService;
use Tests\TestCase;

class EavAttributeServiceTest extends TestCase
{

    public function test_get_attribute_value_returns_na_when_missing(): void
    {
        $this->assertSame('N/A', EavAttributeService::getAttributeValue(999999, 'nao-existe'));
    }

    public function test_get_attribute_values_returns_empty_when_missing(): void
    {
        $this->assertSame([], EavEntityAttributeRepository::getAttributeValues(999999, 999999));
    }

    public function test_get_option_value_returns_empty_when_missing(): void
    {
        $this->assertSame([], EavEntityAttributeOptionRepository::getAtributeOptionValue(999999, 999999, 'x'));
    }

    public function test_get_options_array_returns_empty_array_when_missing(): void
    {
        $this->assertSame([], EavAttributeOptionValueRepository::getOptionsArray('nao-existe'));
    }

}
