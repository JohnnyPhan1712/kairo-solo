<?php

namespace Tests\Unit;

use App\Services\ViewService;
use PHPUnit\Framework\TestCase;

class ViewConfigRulesTest extends TestCase
{
    /** validated() bỏ khóa không có luật: mọi khóa của KEYS, NESTED phải có luật trong ViewService::configRules(). */
    public function test_moi_khoa_config_deu_co_luat_validate(): void
    {
        $rules = ViewService::configRules('');
        $keys = ViewService::KEYS;
        foreach (ViewService::NESTED as $parent => $children) {
            foreach ($children as $child) {
                $keys[] = "$parent.$child";
            }
        }

        $missing = array_values(array_filter($keys, fn ($k) => ! array_key_exists("config.$k", $rules)));

        $this->assertSame([], $missing, 'Khóa config thiếu luật trong ViewService::configRules() nên validated() sẽ bỏ: '.implode(', ', $missing));
    }
}
