<?php

declare(strict_types=1);

namespace Tests\Unit\Console\Rename;

use App\Console\Rename\Git;
use Illuminate\Filesystem\Filesystem;

/**
 * A throwaway git repository with a tiny `Budget` domain, for the module
 * move tests.
 */
final class TemporaryRepository
{
    public readonly string $root;

    public readonly Git $git;

    public function __construct()
    {
        $this->root = sys_get_temp_dir().'/financiero-rename-'.bin2hex(random_bytes(6));
        mkdir($this->root);
        $this->git = new Git($this->root);
        $this->git->run(['init', '-q']);
        $this->git->run(['config', 'user.email', 'test@example.com']);
        $this->git->run(['config', 'user.name', 'Test']);
        $this->git->run(['config', 'commit.gpgsign', 'false']);
    }

    /**
     * @param  array<string, string>  $files  project-relative path => content
     */
    public function commit(array $files): void
    {
        foreach ($files as $path => $content) {
            if (! is_dir(dirname("{$this->root}/{$path}"))) {
                mkdir(dirname("{$this->root}/{$path}"), 0777, true);
            }
            file_put_contents("{$this->root}/{$path}", $content);
        }
        $this->git->run(['add', '-A']);
        $this->git->run(['commit', '-q', '-m', 'state']);
    }

    public function read(string $path): string
    {
        return (string) file_get_contents("{$this->root}/{$path}");
    }

    public function write(string $path, string $content): void
    {
        file_put_contents("{$this->root}/{$path}", $content);
    }

    public function delete(): void
    {
        (new Filesystem())->deleteDirectory($this->root);
    }

    /**
     * @return array<string, string>
     */
    public static function budgetDomain(): array
    {
        return [
            'app/Budget/Signatory.php' => "<?php\n\nnamespace App\\Budget;\n\nfinal class Signatory\n{\n}\n",
            'app/Budget/SignatoryRepository.php' => "<?php\n\nnamespace App\\Budget;\n\n/** Reads a Signatory. */\nfinal class SignatoryRepository\n{\n    public function find(): Signatory\n    {\n        return new Signatory();\n    }\n}\n",
            'app/Pdf/DocumentPdf.php' => "<?php\n\nnamespace App\\Pdf;\n\nuse App\\Budget\\Signatory;\n\nfinal class DocumentPdf\n{\n    public function sign(Signatory \$signatory): void\n    {\n    }\n}\n",
            'tests/Unit/Budget/SignatoryRepositoryTest.php' => "<?php\n\nnamespace Tests\\Unit\\Budget;\n\nuse App\\Budget\\SignatoryRepository;\n\nfinal class SignatoryRepositoryTest\n{\n    public function root(): string\n    {\n        return dirname(__DIR__, 3).SignatoryRepository::class;\n    }\n}\n",
            'pagina.php' => "<?php\n\$repository = new App\\Budget\\SignatoryRepository();\n",
            'docs/firmas.md' => "Signatures are read by `App\\Budget\\SignatoryRepository` (app/Budget/SignatoryRepository.php).\n",
        ];
    }
}
