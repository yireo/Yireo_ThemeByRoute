<?php
declare(strict_types=1);

namespace Yireo\ThemeByRoute\Test\Integration;

use Magento\Framework\App\Filesystem\DirectoryList;
use Magento\Framework\Filesystem\Driver\File;
use Magento\TestFramework\Helper\Bootstrap;
use Yireo\ThemeByRoute\Config\Config;

class ThemeMapFile
{
    private ?string $backup = null;

    public function __construct(
        private readonly File $file,
        private readonly string $path
    ) {
    }

    public static function create(): self
    {
        $objectManager = Bootstrap::getObjectManager();
        $root = $objectManager->get(DirectoryList::class)->getRoot();

        $themeMapFile = new self($objectManager->get(File::class), $root.'/app/etc/theme-by-route.json');
        $themeMapFile->backup();

        return $themeMapFile;
    }

    public function write(array|string $data): void
    {
        $this->file->filePutContents($this->path, is_string($data) ? $data : json_encode($data));
        Bootstrap::getObjectManager()->removeSharedInstance(Config::class);
    }

    public function delete(): void
    {
        if ($this->file->isExists($this->path)) {
            $this->file->deleteFile($this->path);
        }

        Bootstrap::getObjectManager()->removeSharedInstance(Config::class);
    }

    public function restore(): void
    {
        if ($this->backup !== null) {
            $this->file->filePutContents($this->path, $this->backup);
            Bootstrap::getObjectManager()->removeSharedInstance(Config::class);
            return;
        }

        $this->delete();
    }

    private function backup(): void
    {
        if ($this->file->isExists($this->path)) {
            $this->backup = $this->file->fileGetContents($this->path);
        }
    }
}
