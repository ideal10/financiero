<?php

declare(strict_types=1);

namespace Tests\Unit;

use FilesystemIterator;
use PHPUnit\Framework\TestCase;
use RecursiveCallbackFilterIterator;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use SplFileInfo;

/**
 * A payment that AMS is told of inside a screen's own code is lost, or told
 * twice, when AMS does not answer. It goes through the outbox
 * (Modules\Tesoreria\PuenteAms\SalidasRepository), with the document it tells.
 */
final class OutboxIsTheOnlyMessengerTest extends TestCase
{
    private const array SKIPPED_DIRECTORIES = ['.git', 'vendor', 'node_modules', 'ams-dfu', 'ams', 'docs', 'storage', 'tests'];

    /** The payments of AMS\PropertyTax, and the clients that can send anything. */
    private const string PAYMENTS = '/(->|::)\s*(recordPaymentReceipt|reversePaymentReceipt|reverseInvoicePayment|reverseInvoicePaymentIfRecorded|recordAgreementPayment|reverseAgreementPayment)\s*\(|new\s+\\\\?(AMS\\\\)?Client\s*\(|BridgeClient\b.*->\s*post\s*\(/s';

    /** What may, and why. */
    private const array ALLOWED = [
        'app/Http/Controllers/Administracion/Sistema/AmsBridgeController.php' => 'asks AMS whether it is there',
        'modules/Tesoreria/ImpuestoPredial/Acuerdos/AbonoAcuerdoService.php' => 'agreement payments kept in AMS, which no screen records yet',
        'modules/Tesoreria/ImpuestoPredial/Acuerdos/FacturaVigenciasSaldadas.php' => 'asks for the invoice of the years a payment settles, with its annulment already in the outbox',
        'modules/Tesoreria/PuenteAms/SalidasSender.php' => 'delivers the outbox',
    ];

    public function test_only_the_outbox_tells_ams_of_a_payment(): void
    {
        $root = dirname(__DIR__, 2);
        $directories = new RecursiveCallbackFilterIterator(
            new RecursiveDirectoryIterator($root, FilesystemIterator::SKIP_DOTS),
            static fn (SplFileInfo $file): bool => $file->isDir()
                ? ! in_array($file->getFilename(), self::SKIPPED_DIRECTORIES, true)
                : in_array($file->getExtension(), ['php', 'inc'], true),
        );
        $found = [];
        foreach (new RecursiveIteratorIterator($directories) as $file) {
            if (preg_match(self::PAYMENTS, (string) file_get_contents($file->getPathname())) === 1) {
                $found[] = substr($file->getPathname(), strlen($root) + 1);
            }
        }
        sort($found);

        $this->assertSame(array_keys(self::ALLOWED), $found);
    }

    public function test_it_recognizes_a_payment(): void
    {
        foreach (['$ams->recordPaymentReceipt($amount)', '(new PropertyTax())->reverseInvoicePayment(1)', 'new \AMS\Client()', 'new Client()', '(new BridgeClient())->post($path)', "use AMS\\BridgeClient;\n\$this->ams\n->post(\$path)"] as $code) {
            $this->assertMatchesRegularExpression(self::PAYMENTS, $code);
        }
        $this->assertDoesNotMatchRegularExpression(self::PAYMENTS, 'new PropertyTax()->getDocument(1); new BridgeClient(); new GuzzleClient()');
    }
}
