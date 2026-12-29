<?php

namespace App\Console\Commands;

use App\Models\Imrad;
use Illuminate\Console\Command;

class MakeThesisFilesPrivate extends Command
{
    protected $signature = 'thesis:make-private';

    protected $description = 'Move thesis PDFs out of the public folder';

    public function handle()
    {
        $target = Imrad::pdfDirectory();

        if (!is_dir($target)) {
            mkdir($target, 0755, true);
        }

        $moved = 0;

        foreach (glob(public_path('assets/pdf/*.pdf')) as $file) {
            $destination = $target . basename($file);

            if (file_exists($destination)) {
                $this->warn('Skipped, already exists: ' . basename($file));
                continue;
            }

            rename($file, $destination);
            $moved++;
        }

        $this->info("Moved $moved file(s) to $target");
    }
}
