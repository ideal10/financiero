<?php

declare(strict_types=1);

namespace Tests\Unit\Console\Rename;

use App\Console\Rename\PhpRenamer;
use App\Console\Rename\TextRewriter;
use PHPUnit\Framework\TestCase;
use RuntimeException;

final class PhpRenamerTest extends TestCase
{
    private const array FOLDER = [
        'App\Budget\Signatory' => 'App\Pdf\Signatory',
        'App\Budget\SignatoryRepository' => 'Modules\Presupuesto\SignatoryRepository',
        'App\Accounting\Voucher\VoucherStore' => 'Modules\Contabilidad\Comprobante\VoucherStore',
    ];

    private const array NAMES = [
        'Modules\Presupuesto\SignatoryRepository' => 'Modules\Presupuesto\FirmanteRepository',
        'Modules\Contabilidad\Comprobante\VoucherStore' => 'Modules\Contabilidad\Comprobante\ComprobanteStore',
        'Modules\Tesoreria\ReciboCaja\CashReceipt' => 'Modules\Tesoreria\ReciboCaja\ReciboCaja',
    ];

    public function test_a_moved_file_takes_the_new_namespace_and_imports_a_sibling_that_left(): void
    {
        $code = <<<'PHP'
            <?php

            namespace App\Budget;

            use App\Accounting\Voucher\VoucherStore;
            use mysqli;

            final class SignatoryRepository
            {
                public function find(): Signatory
                {
                    return new Signatory(VoucherStore::class);
                }
            }
            PHP;

        $this->assertSame(<<<'PHP'
            <?php

            namespace Modules\Presupuesto;

            use Modules\Contabilidad\Comprobante\VoucherStore;
            use mysqli;
            use App\Pdf\Signatory;

            final class SignatoryRepository
            {
                public function find(): Signatory
                {
                    return new Signatory(VoucherStore::class);
                }
            }
            PHP, (new PhpRenamer(self::FOLDER))->rewrite($code, 'App\Budget\SignatoryRepository'));
    }

    public function test_the_name_step_renames_the_class_its_imports_and_doc_comments_but_not_members(): void
    {
        $code = <<<'PHP'
            <?php

            namespace Modules\Presupuesto;

            use Modules\Contabilidad\Comprobante\VoucherStore;
            use Modules\Tesoreria\ReciboCaja\CashReceipt as Receipt;

            /**
             * Writes through VoucherStore; see Source::VoucherStore and $VoucherStore.
             */
            final class SignatoryRepository
            {
                public function save(VoucherStore $store, Receipt $receipt): void
                {
                    $source = Source::VoucherStore;
                    $store->VoucherStore();
                    named(VoucherStore: 1);
                }
            }
            PHP;

        $this->assertSame(<<<'PHP'
            <?php

            namespace Modules\Presupuesto;

            use Modules\Contabilidad\Comprobante\ComprobanteStore;
            use Modules\Tesoreria\ReciboCaja\ReciboCaja as Receipt;

            /**
             * Writes through ComprobanteStore; see Source::VoucherStore and $VoucherStore.
             */
            final class FirmanteRepository
            {
                public function save(ComprobanteStore $store, Receipt $receipt): void
                {
                    $source = Source::VoucherStore;
                    $store->VoucherStore();
                    named(VoucherStore: 1);
                }
            }
            PHP, (new PhpRenamer(self::NAMES))->rewrite($code, 'Modules\Presupuesto\SignatoryRepository'));
    }

    public function test_an_import_left_pointing_into_the_own_namespace_is_removed(): void
    {
        $code = "<?php\n\nnamespace App\\Pdf;\n\nuse App\\Budget\\Signatory;\nuse TCPDF;\n\nclass DocumentPdf { public function a(Signatory \$s): void {} }\n";

        $this->assertSame(
            "<?php\n\nnamespace App\\Pdf;\n\nuse TCPDF;\n\nclass DocumentPdf { public function a(Signatory \$s): void {} }\n",
            (new PhpRenamer(self::FOLDER))->rewrite($code),
        );
    }

    public function test_global_code_keeps_the_spelling_of_each_reference(): void
    {
        $code = "<?php\n\$a = new App\\Budget\\Signatory();\n\\App\\Accounting\\Voucher\\VoucherStore::x();\nuse App\\Accounting\\Voucher\\VoucherStore as Store;\nStore::save();\n";

        $this->assertSame(
            "<?php\n\$a = new App\\Pdf\\Signatory();\n\\Modules\\Contabilidad\\Comprobante\\VoucherStore::x();\nuse Modules\\Contabilidad\\Comprobante\\VoucherStore as Store;\nStore::save();\n",
            (new PhpRenamer(self::FOLDER))->rewrite($code),
        );
    }

    public function test_a_moved_test_reaches_the_same_root_from_one_folder_deeper(): void
    {
        $map = ['Tests\Unit\Budget\SignatoryRepositoryTest' => 'Tests\Unit\Modules\Presupuesto\SignatoryRepositoryTest'];
        $code = "<?php\n\nnamespace Tests\\Unit\\Budget;\n\nfinal class SignatoryRepositoryTest { private string \$root = ''; public function r(): string { return dirname(__DIR__, 3).dirname(__FILE__, 3); } }\n";

        $this->assertStringContainsString('dirname(__DIR__, 4).dirname(__FILE__, 3)', (new PhpRenamer($map))->rewrite($code, 'Tests\Unit\Budget\SignatoryRepositoryTest'));
    }

    public function test_a_file_with_several_namespaces_is_rewritten_when_it_does_not_move(): void
    {
        $code = "<?php\n\nnamespace {\n    function helper(): void {}\n}\n\nnamespace Tests\\Unit {\n    use App\\Budget\\Signatory;\n    final class XTest { public function a(Signatory \$s): void {} }\n}\n";

        $this->assertStringContainsString('use App\Pdf\Signatory;', (new PhpRenamer(self::FOLDER))->rewrite($code));
    }

    public function test_a_new_name_that_clashes_with_an_existing_one_stops_the_rewrite(): void
    {
        $code = "<?php\n\nnamespace X;\n\nuse Modules\\Contabilidad\\Comprobante\\VoucherStore;\nuse Other\\ComprobanteStore;\n\nVoucherStore::a();\n";

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('ComprobanteStore is already a name in the file');
        (new PhpRenamer(self::NAMES))->rewrite($code);
    }

    public function test_a_renamed_class_in_a_group_use_stops_the_rewrite(): void
    {
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('group use');
        (new PhpRenamer(self::FOLDER))->rewrite("<?php\n\nnamespace X;\n\nuse App\\Budget\\{Signatory, Other};\n");
    }

    public function test_code_that_does_not_parse_stops_the_rewrite(): void
    {
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('Does not parse');
        (new PhpRenamer(self::FOLDER))->rewrite('<?php class {');
    }

    public function test_the_canonical_form_matches_only_when_nothing_but_names_changed(): void
    {
        $renamer = new PhpRenamer(self::FOLDER);
        $text = new TextRewriter(['App\Budget\Signatory' => 'App\Pdf\Signatory']);
        $before = "<?php\n\nnamespace App\\Budget;\n\n/** Builds a \\App\\Budget\\Signatory. */\nfinal class SignatoryRepository { public function a(): Signatory { return new Signatory('App\\Budget\\Signatory'); } }\n";
        $after = $text->rewrite($renamer->rewrite($before, 'App\Budget\SignatoryRepository'));

        $old = $renamer->canonical($before, true, 'App\Budget\SignatoryRepository', $text);
        $new = $renamer->canonical($after, false);
        $this->assertSame(array_column($old['tokens'], 0), array_column($new['tokens'], 0));
        $this->assertSame(['App\Pdf\Signatory'], array_values(array_diff($new['imports'], $old['imports'])));

        $tampered = $renamer->canonical(str_replace('return new', 'return null ?? new', $after), false);
        $this->assertNotSame(array_column($old['tokens'], 0), array_column($tampered['tokens'], 0));
    }
}
