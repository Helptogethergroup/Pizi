<?php

namespace App\Console\Commands;

use App\Models\FrontierAccount;
use App\Services\Frontier\FrontierManager;
use Illuminate\Console\Command;

/** Once a day (Frontier asks for the property and meter lists no more often): refresh every owner's meters. */
class FrontierSync extends Command
{
    protected $signature = 'frontier:sync {--account= : Only this Frontier account id}';
    protected $description = "Refresh every owner's Frontier electricity meters (balance, usage, status)";

    public function handle(FrontierManager $frontier): int
    {
        $accounts = FrontierAccount::query()->when($this->option('account'), fn ($q, $id) => $q->whereKey($id))->get();
        $ok = $failed = 0;
        foreach ($accounts as $account) {
            if ($frontier->sync($account)) {
                $ok++;
            } else {
                $failed++;
                $this->warn("account {$account->id} ({$account->username}): " . $account->refresh()->last_error);
            }
        }
        $this->info("Frontier accounts: {$ok} updated, {$failed} failed.");

        return self::SUCCESS;
    }
}
