<?php declare(strict_types=1);

namespace Yireo\ModuleDuplicator\Test\Unit\Service;

use PHPUnit\Framework\TestCase;
use Yireo\ModuleDuplicator\Service\TemplateModuleListing;

class TemplateModuleListingTest extends TestCase
{
    public function testEmptyByDefault(): void
    {
        $this->assertSame([], (new TemplateModuleListing())->getAll());
    }

    public function testReturnsInjectedTemplates(): void
    {
        $templates = ['Yireo_Empty' => 'Yireo_Empty', 'foo' => 'Foo_Bar'];

        $this->assertSame($templates, (new TemplateModuleListing($templates))->getAll());
    }
}
