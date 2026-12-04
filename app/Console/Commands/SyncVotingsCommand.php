<?php

namespace App\Console\Commands;

use App\Services\VotingService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

class SyncVotingsCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'himasi:sync-votings';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Menutup voting yang sudah melewati batas waktu berakhir.';

    /**
     * Execute the console command.
     */
    public function handle(VotingService $votingService): int
    {
        $closed = $votingService->closeExpiredVotings();

        $this->info("Sinkronisasi voting selesai: {$closed} voting ditutup.");

        Log::info('Sinkronisasi status voting selesai.', [
            'closed' => $closed,
        ]);

        return self::SUCCESS;
    }
}
