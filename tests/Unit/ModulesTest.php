<?php

declare(strict_types=1);

namespace Tests\Unit;

use AMS\Modules;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class ModulesTest extends TestCase
{
    public function test_a_sub_path_stands_for_the_same_ams_path_under_the_module(): void
    {
        $this->assertSame('office/treasury/properties/12', Modules::amsPath('treasury', '/properties/12'));
        $this->assertSame('office/treasury/properties/12/invoices', Modules::amsPath('treasury', '/properties/12/invoices/'));
    }

    public function test_without_a_sub_path_the_module_opens_its_landing_page(): void
    {
        $this->assertSame('office/treasury/property_tax', Modules::amsPath('treasury', ''));
        $this->assertSame('office/treasury/property_tax', Modules::amsPath('treasury', '/'));
        $this->assertSame('office/administration', Modules::amsPath('administration', ''));
        $this->assertSame('office/mipg/document_management/archive_files', Modules::amsPath('mipg', ''));
    }

    public function test_an_unknown_module_has_no_path(): void
    {
        $this->assertNull(Modules::amsPath('payroll', '/x'));
        $this->assertNull(Modules::find('payroll'));
    }

    /**
     * @return array<string, array{string}>
     */
    public static function unsafeSubPaths(): array
    {
        return [
            'parent segment' => ['/../administration'],
            'encoded parent segment' => ['/%2e%2e/administration'],
            'encoded slash' => ['/properties%2F..%2F..'],
            'empty segment' => ['/properties//12'],
            'dot segment' => ['/./properties'],
            'backslash' => ['/properties\\12'],
            'scheme' => ['/https://evil.test'],
            'control character' => ["/properties/\n12"],
            'space' => ['/properties/ 12'],
        ];
    }

    #[DataProvider('unsafeSubPaths')]
    public function test_a_sub_path_that_is_not_a_plain_ams_path_is_refused(string $subPath): void
    {
        $this->assertNull(Modules::amsPath('treasury', $subPath));
    }

    public function test_the_sub_path_is_what_follows_the_module_prefix_of_the_request(): void
    {
        $this->assertSame('/properties/12', Modules::subPath('treasury', '/ams-treasury/properties/12?page=2'));
        $this->assertSame('', Modules::subPath('treasury', '/ams-treasury'));
        $this->assertSame('/properties/12', Modules::subPath('treasury', '/financiero/ams-treasury/properties/12', '/financiero'));
        $this->assertSame('', Modules::subPath('treasury', '/other-page'));
    }

    public function test_the_settings_of_mipg_show_the_sidebar_of_parametrizacion(): void
    {
        $this->assertSame('meci', Modules::sidebarCode('mipg', 'office/mipg/document_management/archive_files/2026-1'));
        $this->assertSame('para', Modules::sidebarCode('mipg', 'office/mipg/document_management/retention_schedules/3'));
        $this->assertSame('para', Modules::sidebarCode('mipg', 'office/mipg/document_management/locations'));
        $this->assertSame('para', Modules::sidebarCode('mipg', 'office/mipg/processes/12'));
        $this->assertSame('teso', Modules::sidebarCode('treasury', 'office/treasury/properties/12'));
        $this->assertSame('admin', Modules::sidebarCode('administration', 'office/administration'));
    }

    public function test_every_module_has_its_page_and_its_rewrite_in_both_web_servers(): void
    {
        $root = dirname(__DIR__, 2);
        $pattern = '(' . implode('|', Modules::keys()) . ')(/.*)?$';

        foreach (Modules::keys() as $key) {
            $this->assertStringContainsString("Embed::module('{$key}')", (string) file_get_contents("{$root}/ams-{$key}.php"));
        }
        $this->assertStringContainsString('^/ams-' . $pattern, (string) file_get_contents("{$root}/docker/Caddyfile"));
        $this->assertStringContainsString('^ams-' . $pattern, (string) file_get_contents("{$root}/.htaccess"));
    }

    public function test_every_module_names_the_financiero_module_its_sidebar_shows(): void
    {
        foreach (Modules::keys() as $key) {
            $module = Modules::find($key);

            $this->assertNotNull($module);
            $this->assertNotSame('', $module['code']);
            $this->assertNotSame('', $module['title']);
        }
    }
}
