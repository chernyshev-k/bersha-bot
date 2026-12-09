<?php

namespace App\Console\Commands;

use App\Exports\PatentsExport;
use Carbon\Carbon;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\DomCrawler\Crawler;

class ExportPatents extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'app:export-patents';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Command description';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        for ($i = 1, $_rows = []; $i < 96; $i++) {
            $request = HTTP::withoutVerifying()
                ->get('https://rospatent.gov.ru/ru/patent-attorneys/search/page/' . $i);

            $html = $request->body();

            $crawler = new Crawler($html);

            $rows = $crawler->filter('.search-results-list li a')->each(function (Crawler $node) {
                return $node->attr('href');
            });

            for ($j = 0; $j < count($rows); $j++) {
                $request = HTTP::withoutVerifying()->get('https://rospatent.gov.ru' . $rows[$j]);
                $html = $request->body();

                $crawler = new Crawler($html);

                $row = $crawler->filter('.attorney-info-table dd')->each(function (Crawler $node) {
                    return $node->text();
                });

                $_rows[] = $row;

            }

            sleep(2);
        }

        $filename = 'patents_' . date('Y-m-d_H-i-s') . '.xlsx';
        $path = storage_path('app/exports/' . $filename);

        if (!file_exists(dirname($path))) {
            mkdir(dirname($path), 0755, true);
        }
        
        return Excel::store(new PatentsExport($_rows), 'exports/' . $filename);
    }
}
