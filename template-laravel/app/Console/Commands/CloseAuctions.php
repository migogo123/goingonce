<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\Auction;
use Illuminate\Support\Facades\DB;

class CloseAuctions extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'auctions:close';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Close expired auction and send the "Ending Soon" notification';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $auctions=Auction::where('status','Active')->where('end_date','<',DB::raw('now()'));
        $auctions->update(['status'=>'Closed']);

        DB::select('SELECT notify_ending_soon()');

    }
}
