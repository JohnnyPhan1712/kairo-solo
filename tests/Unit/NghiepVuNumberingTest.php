<?php

namespace Tests\Unit;

use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process;
use Tests\TestCase;

/** `tools/danh-so.php`: mã BR, UC của `docs/agent/nghiep-vu/` theo vị trí, chỗ dẫn đi theo. Mã mẫu ghép chuỗi để script không sửa file này. */
class NghiepVuNumberingTest extends TestCase
{
    private string $root;

    protected function setUp(): void
    {
        parent::setUp();
        $this->root = sys_get_temp_dir().'/danh-so-'.uniqid();
        File::makeDirectory("$this->root/docs/agent/nghiep-vu", recursive: true);
        Process::path($this->root)->run('git init -q')->throw();
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->root);
        parent::tearDown();
    }

    public function test_specs_of_this_repository_are_numbered(): void
    {
        $result = Process::path(base_path())->run('php tools/danh-so.php --check');
        $this->assertTrue($result->successful(), $result->errorOutput());
    }

    public function test_new_rule_and_new_module_shift_codes_names_and_references(): void
    {
        // Arrange: module mới (90) chèn giữa, quy tắc mới (.90) chèn đầu module 01
        $this->write('docs/agent/nghiep-vu/README.md', "| [01-a.md](01-a.md) | A | cũ | cũ |\n| [x.md](x.md) | X | | |\n| [02-b.md](02-b.md) | B | | |\n");
        $this->write('docs/agent/nghiep-vu/01-a.md', "- **@01.90. Mới.** xem @02.01\n- **@01.01. Cũ.** c\n### ~01.01. Làm\n");
        $this->write('docs/agent/nghiep-vu/x.md', "- **@90.01. X.** x\n");
        $this->write('docs/agent/nghiep-vu/02-b.md', "- **@02.01. B.** `x.md`, `docs/agent/nghiep-vu/02-b.md`, `max.md`\n");
        $this->write('code.php', '// @01.01, @01.90, @02.01, @90.01, ~01.01');

        $this->renumber()->throw();

        $this->assertSame($this->codes('// @01.02, @01.01, @03.01, @02.01, ~01.01'), File::get("$this->root/code.php"));
        $this->assertSame($this->codes("- **@01.01. Mới.** xem @03.01\n- **@01.02. Cũ.** c\n### ~01.01. Làm\n"), File::get("$this->root/docs/agent/nghiep-vu/01-a.md"));
        $this->assertStringContainsString('`02-x.md`, `docs/agent/nghiep-vu/03-b.md`, `max.md`', File::get("$this->root/docs/agent/nghiep-vu/03-b.md"));
        $this->assertStringContainsString($this->codes('| [01-a.md](01-a.md) | A | ~01.01 | @01.01–@01.02 |'), File::get("$this->root/docs/agent/nghiep-vu/README.md"));
        $this->assertFileExists("$this->root/docs/agent/nghiep-vu/02-x.md");
        $this->assertTrue($this->renumber('--check')->successful());
    }

    public function test_dangling_duplicate_old_and_malformed_codes_change_nothing(): void
    {
        $this->write('docs/agent/nghiep-vu/README.md', "| [01-a.md](01-a.md) | A | | |\n");
        foreach (['xem @01.77' => 'chưa được định nghĩa', 'xem @13' => 'mã kiểu cũ', '- **@01.05. Trùng.**' => 'hai lần', '- **@1.5. Sai.**' => 'sai dạng'] as $line => $error) {
            $this->write('docs/agent/nghiep-vu/01-a.md', $body = "- **@01.05. A.** a\n$line\n");
            $result = $this->renumber();
            $this->assertFalse($result->successful());
            $this->assertStringContainsString($error, $result->errorOutput());
            $this->assertSame($this->codes($body), File::get("$this->root/docs/agent/nghiep-vu/01-a.md"));
        }
    }

    private function codes(string $text): string
    {
        return str_replace(['@', '~'], ['B'.'R', 'U'.'C'], $text);
    }

    private function write(string $path, string $text): void
    {
        File::put("$this->root/$path", $this->codes($text));
    }

    private function renumber(string $flag = '')
    {
        return Process::run('php '.escapeshellarg(base_path('tools/danh-so.php')).' '.escapeshellarg($this->root)." $flag");
    }
}
