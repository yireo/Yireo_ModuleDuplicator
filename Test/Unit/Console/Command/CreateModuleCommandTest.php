<?php declare(strict_types=1);

namespace Yireo\ModuleDuplicator\Test\Unit\Console\Command;

use Exception;
use InvalidArgumentException;
use JsonException;
use Magento\Framework\App\State;
use PHPUnit\Framework\TestCase;
use RuntimeException;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Tester\CommandTester;
use Yireo\ModuleDuplicator\Console\Command\CreateModuleCommand;
use Yireo\ModuleDuplicator\Service\ModuleCreator;

class CreateModuleCommandTest extends TestCase
{
    public function testProductionModeIsRefused(): void
    {
        $moduleCreator = $this->createMock(ModuleCreator::class);
        $moduleCreator->expects($this->never())->method('create');

        $tester = $this->createTester($moduleCreator, State::MODE_PRODUCTION);

        $this->assertSame(Command::FAILURE, $tester->execute(['module' => 'Foo_Bar', 'template' => 'Yireo_Empty']));
        $this->assertStringContainsString('production mode', $tester->getDisplay());
    }

    public function testInvalidInputIsReported(): void
    {
        $moduleCreator = $this->createMock(ModuleCreator::class);
        $moduleCreator->method('create')->willThrowException(new InvalidArgumentException('Invalid module name'));

        $tester = $this->createTester($moduleCreator, State::MODE_DEVELOPER);

        $this->assertSame(Command::FAILURE, $tester->execute(['module' => '../x_Y', 'template' => 'Yireo_Empty']));
        $this->assertStringContainsString('Invalid module name', $tester->getDisplay());
    }

    /**
     * @dataProvider getRuntimeExceptions
     */
    public function testRuntimeErrorIsReported(Exception $exception): void
    {
        $moduleCreator = $this->createMock(ModuleCreator::class);
        $moduleCreator->method('create')->willThrowException($exception);

        $tester = $this->createTester($moduleCreator, State::MODE_DEVELOPER);

        $this->assertSame(Command::FAILURE, $tester->execute(['module' => 'Foo_Bar', 'template' => 'Yireo_Empty']));
        $this->assertStringContainsString($exception->getMessage(), $tester->getDisplay());
    }

    public static function getRuntimeExceptions(): array
    {
        return [
            'runtime exception' => [new RuntimeException('Failed to write file')],
            'json exception' => [new JsonException('Syntax error')],
        ];
    }

    public function testCommandConfiguration(): void
    {
        $command = new CreateModuleCommand($this->createMock(ModuleCreator::class), $this->createMock(State::class));

        $this->assertSame('yireo:module-duplicator:create', $command->getName());
        $this->assertTrue($command->getDefinition()->getArgument('module')->isRequired());
        $this->assertTrue($command->getDefinition()->getArgument('template')->isRequired());
    }

    public function testModuleIsCreated(): void
    {
        $moduleCreator = $this->createMock(ModuleCreator::class);
        $moduleCreator->expects($this->once())->method('create')->with('Foo_Bar', 'Yireo_Empty');

        $tester = $this->createTester($moduleCreator, State::MODE_DEVELOPER);

        $this->assertSame(Command::SUCCESS, $tester->execute(['module' => 'Foo_Bar', 'template' => 'Yireo_Empty']));
    }

    private function createTester(ModuleCreator $moduleCreator, string $mode): CommandTester
    {
        $appState = $this->createMock(State::class);
        $appState->method('getMode')->willReturn($mode);

        return new CommandTester(new CreateModuleCommand($moduleCreator, $appState));
    }
}
