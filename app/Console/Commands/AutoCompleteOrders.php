<?php

namespace App\Console\Commands;

use App\Models\Transaction;
use Illuminate\Console\Command;

class AutoCompleteOrders extends Command
{
    protected $signature = 'orders:auto-complete';
    protected $description = 'Otomatis menyelesaikan pesanan berstatus sampai yang melewati batas 3 hari';

    public function handle(): int
    {
        $count = Transaction::where('status', 'sampai')
            ->whereNotNull('auto_complete_at')
            ->where('auto_complete_at', '<=', now())
            ->update([
                'status' => 'selesai',
                'completed_at' => now(),
                'auto_complete_at' => null,
            ]);

        $this->info("{$count} pesanan otomatis diselesaikan.");

        return self::SUCCESS;
    }
}
