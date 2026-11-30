<?php

declare(strict_types=1);

namespace OpenColibri\Starter\DevKit\Tests\Unit\Tui;

use OpenColibri\Starter\DevKit\Manifest;
use OpenColibri\Starter\DevKit\Tui\DevKitTui;
use OpenColibri\Starter\DevKit\Tui\ShopState;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(DevKitTui::class)]
final class DevKitTuiTest extends TestCase
{
    public function testItOpensOnTheOverviewTheSidebarFocused(): void
    {
        $screen = self::screen();

        static::assertStringContainsString('┏━ Views 4 ━', $screen);
        static::assertStringContainsString('▸ Overview', $screen);
        static::assertStringContainsString('╭─ Overview ─', $screen);
        static::assertStringContainsString('↑/↓ move · enter open · / filter · tab Overview', $screen);
    }

    public function testEnterOpensTheViewUnderTheCursorAndGivesItTheKeys(): void
    {
        $screen = self::screen(["\e[B", "\r"]);

        static::assertStringContainsString('╭─ Views 4 ─', $screen);
        static::assertStringContainsString('┏━ Theme ━', $screen);
        static::assertStringContainsString('m menu place', $screen);
        static::assertStringContainsString('tab views', $screen);
    }

    public function testEscapeGivesTheKeysBackToTheSidebar(): void
    {
        $screen = self::screen(["\e[B", "\r", "\e"]);

        static::assertStringContainsString('┏━ Views 4 ━', $screen);
        static::assertStringContainsString('╭─ Theme ─', $screen);
    }

    public function testTheFilterKeepsTheMatchingViews(): void
    {
        $screen = self::screen(['/', 'c', 'a']);

        static::assertStringContainsString('Views 1', $screen);
        static::assertStringContainsString('/ ca', $screen);
        static::assertStringContainsString('type filter · enter done · esc clear', $screen);

        $screen = self::screen(['/', 'c', 'a', "\r", "\r"]);

        static::assertStringContainsString('┏━ Catalog ━', $screen);
    }

    public function testANarrowTerminalListsThePlanAmongTheViews(): void
    {
        $screen = self::screen(["\e[B", "\e[B", "\e[B", "\e[B", "\r"], columns: 100);

        static::assertStringContainsString('Views 5', $screen);
        static::assertStringContainsString('┏━ Plan ━', $screen);
    }

    /**
     * @param list<string> $keys
     */
    private static function screen(array $keys = [], int $columns = 160): string
    {
        $current = new Manifest(name: 'Web store', dataset: 'video-games', theme: 'arena', locale: 'en_US', locales: ['en_US'], currencies: ['EUR'], plugins: ['refund', 'seo']);
        $state = new ShopState($current, $current, static fn(Manifest $manifest): array => [], ShopStateTest::catalog(), []);
        $html = (new DevKitTui($state, sys_get_temp_dir() . '/starter-tui-test.yaml'))->snapshot($columns, 44, $keys);

        return html_entity_decode(strip_tags($html));
    }
}
