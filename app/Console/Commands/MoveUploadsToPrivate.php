<?php

namespace App\Console\Commands;

use App\Support\Uploads;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;

/**
 * Moves files saved before uploads became private from public/uploads to
 * storage/app/private/uploads. The database paths stay the same ("uploads/..."), so
 * nothing else changes. Safe to run more than once.
 */
class MoveUploadsToPrivate extends Command
{
    protected $signature = 'uploads:move-private {--dry-run : Only count what would be moved}';

    protected $description = 'Move uploaded files out of the public web folder into private storage';

    public function handle(): int
    {
        $source = public_path('uploads');
        if (!is_dir($source)) {
            $this->info('Nothing to move: public/uploads does not exist.');

            return self::SUCCESS;
        }

        $moved = $skipped = $failed = 0;
        foreach (File::allFiles($source, true) as $file) {
            $relative = 'uploads/' . str_replace('\\', '/', $file->getRelativePathname());
            if (in_array($file->getFilename(), ['.htaccess', '.gitignore'], true) && $file->getRelativePath() === '') {
                continue;
            }

            $target = Uploads::privateRoot() . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $relative);
            if (is_file($target)) {
                $skipped++;
                continue;
            }
            if ($this->option('dry-run')) {
                $moved++;
                continue;
            }

            File::ensureDirectoryExists(dirname($target), 0755);
            if (@rename($file->getPathname(), $target) || (@copy($file->getPathname(), $target) && @unlink($file->getPathname()))) {
                $moved++;
            } else {
                $failed++;
                $this->warn("Could not move {$relative}");
            }
        }

        if (!$this->option('dry-run')) {
            File::ensureDirectoryExists(Uploads::privateRoot(), 0755);
            Uploads::denyWebAccess();
        }

        $verb = $this->option('dry-run') ? 'Would move' : 'Moved';
        $this->info("{$verb} {$moved} file(s); {$skipped} already in private storage; {$failed} failed.");

        return $failed ? self::FAILURE : self::SUCCESS;
    }
}
