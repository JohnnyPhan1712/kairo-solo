<?php

namespace Tests\Unit;

use App\Http\Controllers\ViewController;
use PHPUnit\Framework\TestCase;
use ReflectionClass;

class ViewConfigRulesTest extends TestCase
{
    /** validated() bỏ khóa không có luật: mọi khóa của KEYS, NESTED phải có luật trong configRules(). */
    public function test_moi_khoa_config_deu_co_luat_validate(): void
    {
        $ref = new ReflectionClass(ViewController::class);
        $rules = $ref->getMethod('configRules')->invoke($ref->newInstanceWithoutConstructor(), '');
        $keys = $ref->getConstant('KEYS');
        foreach ($ref->getConstant('NESTED') as $parent => $children) {
            foreach ($children as $child) {
                $keys[] = "$parent.$child";
            }
        }

        $missing = array_values(array_filter($keys, fn ($k) => ! array_key_exists("config.$k", $rules)));

        $this->assertSame([], $missing, 'Khóa config thiếu luật trong ViewController::configRules() nên validated() sẽ bỏ: '.implode(', ', $missing));
    }
}
