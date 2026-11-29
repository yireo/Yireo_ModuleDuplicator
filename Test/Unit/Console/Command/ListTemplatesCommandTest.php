<?php declare(strict_types=1);

namespace Yireo\ModuleDuplicator\Test\Unit\Console\Command;

use PHPUnit\Framework\TestCase;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Tester\CommandTester;
use Yireo\ModuleDuplicator\Console\Command\ListTemplatesCommand;
use Yireo\ModuleDuplicator\Service\TemplateModuleListing;

class ListTemplatesCommandTest extends TestCase
{
    public function testOutputsTemplates(): void
    {
        $tester = $this->createTester(['Yireo_Empty' => 'Yireo_Empty', 'foo' => 'Foo_Bar']);

        $this->assertSame(Command::SUCCESS, $tester->execute([]));
        $this->assertSame('Yireo_Empty = Yireo_Empty' . PHP_EOL . 'foo = Foo_Bar' . PHP_EOL, $tester->getDisplay());
    }

    public function testNoTemplatesOutputsNothing(): void
    {
        $tester = $this->createTester([]);

        $this->assertSame(Command::SUCCESS, $tester->execute([]));
        $this->assertSame('', $tester->getDisplay());
    }

    public function testCommandName(): void
    {
        $command = new ListTemplatesCommand(new TemplateModuleListing());

        $this->assertSame('yireo:module-duplicator:list-templates', $command->getName());
    }

    private function createTester(array $templates): CommandTester
    {
        return new CommandTester(new ListTemplatesCommand(new TemplateModuleListing($templates)));
    }
}
