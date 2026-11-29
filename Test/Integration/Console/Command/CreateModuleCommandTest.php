<?php declare(strict_types=1);

namespace Yireo\ModuleDuplicator\Test\Integration\Console\Command;

use Magento\Framework\App\Filesystem\DirectoryList;
use Magento\Framework\Component\ComponentRegistrar;
use Magento\Framework\Console\CommandListInterface;
use Magento\Framework\Filesystem\Driver\File;
use Magento\TestFramework\Helper\Bootstrap;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Tester\CommandTester;
use Yireo\ModuleDuplicator\Console\Command\CreateModuleCommand;
use Yireo\ModuleDuplicator\Service\ModuleCreator;
use Yireo\ModuleDuplicator\Service\TemplateModuleListing;

class CreateModuleCommandTest extends TestCase
{
    private string $tmpDir;
    private string $templateName;
    private string $targetVendor;
    private string $targetPath;

    protected function setUp(): void
    {
        $suffix = strtr(uniqid(), '0123456789', 'ghijklmnop');
        $this->tmpDir = sys_get_temp_dir() . '/yireo-module-duplicator-' . $suffix;
        $this->templateName = 'YireoTpl' . $suffix . '_Empty';
        $this->targetVendor = 'YireoTarget' . $suffix;

        mkdir($this->tmpDir . '/etc', 0755, true);
        file_put_contents($this->tmpDir . '/registration.php', "<?php\n'" . $this->templateName . "';\n");
        file_put_contents($this->tmpDir . '/etc/module.xml', '<module name="' . $this->templateName . '"/>');
        ComponentRegistrar::register(ComponentRegistrar::MODULE, $this->templateName, $this->tmpDir);

        $root = Bootstrap::getObjectManager()->get(DirectoryList::class)->getRoot();
        $this->targetPath = $root . '/app/code/' . $this->targetVendor . '/Created';
    }

    protected function tearDown(): void
    {
        $file = new File();
        foreach ([$this->tmpDir, dirname($this->targetPath)] as $folder) {
            if (is_dir($folder)) {
                $file->deleteDirectory($folder);
            }
        }
    }

    public function testCommandIsRegistered(): void
    {
        $commands = Bootstrap::getObjectManager()->get(CommandListInterface::class)->getCommands();
        $this->assertArrayHasKey('Yireo_ModuleDuplicator::createModule', $commands);
        $this->assertInstanceOf(CreateModuleCommand::class, $commands['Yireo_ModuleDuplicator::createModule']);
    }

    public function testCreatesModule(): void
    {
        $tester = $this->createTester();

        $result = $tester->execute(['module' => $this->targetVendor . '_Created', 'template' => $this->templateName]);

        $this->assertSame(Command::SUCCESS, $result, $tester->getDisplay());
        $this->assertStringContainsString(
            "'" . $this->targetVendor . "_Created'",
            (string)file_get_contents($this->targetPath . '/registration.php')
        );
        $this->assertSame(
            '<module name="' . $this->targetVendor . '_Created"/>',
            file_get_contents($this->targetPath . '/etc/module.xml')
        );
    }

    public function testUnknownTemplateFails(): void
    {
        $tester = $this->createTester();

        $result = $tester->execute(['module' => $this->targetVendor . '_Created', 'template' => 'Magento_Catalog']);

        $this->assertSame(Command::FAILURE, $result);
        $this->assertStringContainsString('does not exist', $tester->getDisplay());
        $this->assertDirectoryDoesNotExist($this->targetPath);
    }

    private function createTester(): CommandTester
    {
        $objectManager = Bootstrap::getObjectManager();
        $moduleCreator = $objectManager->create(ModuleCreator::class, [
            'templateModuleListing' => new TemplateModuleListing([$this->templateName => $this->templateName]),
        ]);

        return new CommandTester($objectManager->create(CreateModuleCommand::class, [
            'moduleCreator' => $moduleCreator,
        ]));
    }
}
