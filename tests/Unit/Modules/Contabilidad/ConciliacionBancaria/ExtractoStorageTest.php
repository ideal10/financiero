<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Contabilidad\ConciliacionBancaria;

use App\Storage;
use App\Storage\StorageException;
use Modules\Contabilidad\ConciliacionBancaria\ExtractoStorage;
use PHPUnit\Framework\Attributes\RunInSeparateProcess;
use PHPUnit\Framework\TestCase;

/**
 * Each case runs in its own process: Storage::fake() and the tenancy switch
 * hold for the rest of the process. Tenancy is off, so the uploads zone is
 * the (faked) app root, as on the legacy clones; the tenant roots work the
 * same way below storage/<tenant>/uploads/.
 */
final class ExtractoStorageTest extends TestCase
{
    private string $root;

    protected function setUp(): void
    {
        putenv('TENANCY_ENABLED=false');
        $_ENV['TENANCY_ENABLED'] = $_SERVER['TENANCY_ENABLED'] = 'false';
        $_SERVER['DOCUMENT_ROOT'] = dirname(__DIR__, 5);
        $this->root = Storage::fake();
        ini_set('error_log', '/dev/null');
    }

    #[RunInSeparateProcess]
    public function test_a_statement_is_stored_under_the_domain_code_with_its_name(): void
    {
        $stored = (new ExtractoStorage(Storage::uploads(), '02'))->store($this->upload('extracto marzo.pdf', 'pdf'));

        $this->assertSame('extracto marzo.pdf', $stored);
        $this->assertSame('pdf', Storage::uploads()->get('informacion/extractos/02/extracto marzo.pdf'));
    }

    #[RunInSeparateProcess]
    public function test_without_a_domain_code_it_is_stored_in_the_plain_folder(): void
    {
        $stored = (new ExtractoStorage(Storage::uploads(), null))->store($this->upload('extracto.pdf', 'pdf'));

        $this->assertSame('extracto.pdf', $stored);
        $this->assertTrue(Storage::uploads()->exists('informacion/extractos/extracto.pdf'));
    }

    /** Deliberate difference: the legacy screen overwrote the file. */
    #[RunInSeparateProcess]
    public function test_a_taken_name_gets_a_numbered_suffix_instead_of_overwriting(): void
    {
        $statements = new ExtractoStorage(Storage::uploads(), '02');

        $this->assertSame('extracto.pdf', $statements->store($this->upload('extracto.pdf', 'enero')));
        $this->assertSame('extracto-2.pdf', $statements->store($this->upload('extracto.pdf', 'febrero')));
        $this->assertSame('extracto-3.pdf', $statements->store($this->upload('extracto.pdf', 'marzo')));

        $this->assertSame('enero', Storage::uploads()->get('informacion/extractos/02/extracto.pdf'));
        $this->assertSame('febrero', Storage::uploads()->get('informacion/extractos/02/extracto-2.pdf'));
        $this->assertSame('marzo', Storage::uploads()->get('informacion/extractos/02/extracto-3.pdf'));
    }

    #[RunInSeparateProcess]
    public function test_the_client_name_is_made_safe(): void
    {
        $stored = (new ExtractoStorage(Storage::uploads(), null))->store($this->upload('../../banco/extracto.pdf', 'pdf'));

        $this->assertSame('extracto.pdf', $stored);
        $this->assertTrue(Storage::uploads()->exists('informacion/extractos/extracto.pdf'));
    }

    #[RunInSeparateProcess]
    public function test_an_executable_is_refused(): void
    {
        $this->expectException(StorageException::class);

        (new ExtractoStorage(Storage::uploads(), null))->store($this->upload('extracto.php', '<?php'));
    }

    #[RunInSeparateProcess]
    public function test_the_link_points_at_the_domain_code_file(): void
    {
        Storage::uploads()->put('informacion/extractos/02/e.pdf', 'pdf');

        $url = (new ExtractoStorage(Storage::uploads(), '02'))->url('e.pdf');

        $this->assertSame(Storage::uploads()->url('informacion/extractos/02/e.pdf'), $url);
    }

    /** A clone that had no domain code when the file was uploaded left it in the plain folder. */
    #[RunInSeparateProcess]
    public function test_the_link_falls_back_to_the_plain_folder(): void
    {
        Storage::uploads()->put('informacion/extractos/e.pdf', 'pdf');

        $url = (new ExtractoStorage(Storage::uploads(), '02'))->url('e.pdf');

        $this->assertSame(Storage::uploads()->url('informacion/extractos/e.pdf'), $url);
    }

    #[RunInSeparateProcess]
    public function test_another_entity_statement_is_not_linked(): void
    {
        Storage::uploads()->put('informacion/extractos/07/e.pdf', 'pdf');

        $this->assertNull((new ExtractoStorage(Storage::uploads(), '02'))->url('e.pdf'));
        $this->assertNull((new ExtractoStorage(Storage::uploads(), null))->url('e.pdf'));
    }

    #[RunInSeparateProcess]
    public function test_a_missing_or_empty_file_has_no_link(): void
    {
        $statements = new ExtractoStorage(Storage::uploads(), '02');

        $this->assertNull($statements->url('no-existe.pdf'));
        $this->assertNull($statements->url(''));
    }

    #[RunInSeparateProcess]
    public function test_a_stored_file_name_cannot_leave_the_folder(): void
    {
        Storage::uploads()->put('informacion/otro.pdf', 'pdf');

        $this->assertNull((new ExtractoStorage(Storage::uploads(), null))->url('../otro.pdf'));
    }

    /**
     * An entry of $_FILES for a temporary file holding $contents.
     *
     * @return array{name: string, tmp_name: string, error: int}
     */
    private function upload(string $name, string $contents): array
    {
        $tmp = tempnam(sys_get_temp_dir(), 'extracto');
        file_put_contents($tmp, $contents);

        return ['name' => $name, 'tmp_name' => $tmp, 'error' => UPLOAD_ERR_OK];
    }
}
