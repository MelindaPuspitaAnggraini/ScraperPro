<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

use App\Models\ScrapedData;
use Illuminate\Support\Facades\Http;
use Symfony\Component\DomCrawler\Crawler;

class ScraperController extends Controller
{
    public function index()
    {
        $history = ScrapedData::latest()->get();
        return view('scraper', compact('history'));
    }

    public function scrape(Request $request)
    {
        $request->validate([
            'url' => 'required|url',
        ]);

        $url = $request->url;

        try {
            $response = Http::get($url);
            
            if ($response->successful()) {
                $html = $response->body();
                $crawler = new Crawler($html);
                
                // Simple scrape logic: try to find tables first, then lists, then just paragraphs
                $scrapedData = [];
                $headers = [];
                
                $crawler->filter('table')->each(function (Crawler $table, $i) use (&$scrapedData, &$headers) {
                    $tableHeaders = [];
                    $table->filter('th')->each(function (Crawler $th) use (&$tableHeaders) {
                        $tableHeaders[] = trim($th->text());
                    });
                    
                    if (!empty($tableHeaders) && empty($headers)) {
                        $headers = $tableHeaders;
                    }
                    
                    $table->filter('tr')->each(function (Crawler $tr, $i) use (&$scrapedData, $tableHeaders) {
                        $row = [];
                        $tr->filter('td')->each(function (Crawler $td, $j) use (&$row, $tableHeaders) {
                            $key = isset($tableHeaders[$j]) ? $tableHeaders[$j] : "col_$j";
                            $row[$key] = trim($td->text());
                        });
                        if (!empty($row)) {
                            $scrapedData[] = $row;
                        }
                    });
                });
                
                if (empty($scrapedData)) {
                    // Try getting h1, h2, p tags if no table
                    $crawler->filter('h1, h2, h3, p')->each(function (Crawler $node) use (&$scrapedData) {
                        $text = trim($node->text());
                        if (!empty($text)) {
                            $scrapedData[] = ['type' => $node->nodeName(), 'content' => $text];
                        }
                    });
                    $headers = ['type', 'content'];
                }

                // Save to DB
                $record = ScrapedData::create([
                    'url' => $url,
                    'data' => [
                        'headers' => $headers,
                        'rows' => $scrapedData
                    ]
                ]);

                return response()->json([
                    'success' => true,
                    'message' => 'Scraping berhasil',
                    'data' => $record->data,
                    'url' => $url,
                    'id' => $record->id
                ]);
            } else {
                 return response()->json(['success' => false, 'message' => 'Gagal mengambil halaman']);
            }

        } catch (\Exception $e) {
            return response()->json(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
        }
    }
}
