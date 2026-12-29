<?php

namespace App\Console\Commands;

use App\Support\PrivateFiles;
use App\Support\SafeHtml;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;

/**
 * Run once after a deploy (safe to run again):
 *  - puts the guard files (.htaccess) in the upload folder, also when uploads live outside the code
 *    folder (PUBLIC_DISK_ROOT): no script runs from uploads, and tenant KYC folders refuse direct links
 *  - cleans the HTML of blog posts saved before blog HTML was cleaned
 */
class SecureStorage extends Command
{
    protected $signature = 'pizi:secure-storage {--dry-run : Only show what would change}';

    protected $description = 'Put the upload-folder guard files in place and clean old blog HTML';

    public function handle(): int
    {
        $dry = (bool) $this->option('dry-run');
        $disk = Storage::disk('public');
        $this->line('Upload folder: ' . $disk->path(''));

        $guards = array_merge(['.htaccess'], array_map(fn ($f) => $f . '.htaccess', PrivateFiles::FOLDERS));
        foreach ($guards as $file) {
            $source = storage_path('app/public/' . $file);
            if (!is_file($source)) {
                $this->error("missing in the code: storage/app/public/{$file}");

                return self::FAILURE;
            }
            $want = file_get_contents($source);
            if ($disk->exists($file) && $disk->get($file) === $want) {
                $this->line("  ok       {$file}");
                continue;
            }
            if (!$dry) {
                $disk->put($file, $want);
            }
            $this->info("  written  {$file}");
        }

        if (Schema::hasTable('blogs')) {
            $changed = 0;
            DB::table('blogs')->select('id', 'content')->orderBy('id')->chunkById(100, function ($blogs) use (&$changed, $dry) {
                foreach ($blogs as $blog) {
                    $clean = SafeHtml::clean($blog->content);
                    if ($clean !== (string) $blog->content) {
                        $changed++;
                        if (!$dry) {
                            DB::table('blogs')->where('id', $blog->id)->update(['content' => $clean]);
                        }
                    }
                }
            });
            $this->line("Blog posts cleaned: {$changed}" . ($dry ? ' (dry run, nothing saved)' : ''));
        }

        return self::SUCCESS;
    }
}
