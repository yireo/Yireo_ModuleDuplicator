<?php declare(strict_types=1);

namespace Yireo\ModuleDuplicator\Test\Integration\Console\Command;

use Magento\Framework\Console\CommandListInterface;
use Magento\TestFramework\Helper\Bootstrap;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Tester\CommandTester;
use Yireo\ModuleDuplicator\Console\Command\ListTemplatesCommand;

class ListTemplatesCommandTest extends TestCase
{
    public function testCommandIsRegistered(): void
    {
        $commands = Bootstrap::getObjectManager()->get(CommandListInterface::class)->getCommands();
        $this->assertArrayHasKey('Yireo_ModuleDuplicator::listTemplates', $commands);
        $this->assertInstanceOf(ListTemplatesCommand::class, $commands['Yireo_ModuleDuplicator::listTemplates']);
    }

    public function testDefaultTemplatesFromDi(): void
    {
        $tester = new CommandTester(Bootstrap::getObjectManager()->create(ListTemplatesCommand::class));

        $this->assertSame(Command::SUCCESS, $tester->execute([]));
        $this->assertStringContainsString('Yireo_Empty = Yireo_Empty', $tester->getDisplay());
        $this->assertStringContainsString('YireoTraining_Empty = YireoTraining_Empty', $tester->getDisplay());
    }
}
