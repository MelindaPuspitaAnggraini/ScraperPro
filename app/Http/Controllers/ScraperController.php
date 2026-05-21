<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\ScrapedData;

class ScraperController extends Controller
{
    public function index()
    {
        // Menampilkan antarmuka dengan riwayat
        $history = ScrapedData::where('user_id', auth()->id())->latest()->get();
        return view('scraper.index', compact('history'));
    }

    public function scrape(Request $request)
    {
        // Menghindari timeout (Maximum execution time) karena proses scraping level 3 memakan waktu lebih lama
        set_time_limit(0);

        // Jika user melakukan refresh (GET) tanpa URL, kembalikan ke beranda
        if ($request->isMethod('get') && !$request->has('url')) {
            return redirect()->route('scraper.index');
        }

        $request->validate([
            'url' => 'required|url'
        ]);

        $url = $request->input('url');

        try {
            $response = \Illuminate\Support\Facades\Http::timeout(60)
                ->withoutVerifying()
                ->withHeaders([
                    'User-Agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0.0.0 Safari/537.36',
                    'Accept' => 'text/html,application/xhtml+xml,application/xml;q=0.9,application/json;q=0.8,*/*;q=0.8'
                ])->get($url);

            if ($response->successful()) {
                $contentType = $response->header('Content-Type');
                $headers = [];
                $rows = [];
                $isJson = false;

                // 1. DETEKSI JIKA LINK ADALAH JSON API (seperti WebAPI BPS)
                $maxDepth = (int) $request->input('max_depth', 0);
                if (str_contains(strtolower($contentType), 'json') || (is_array($response->json()) && count($response->json()) > 0)) {
                    $isJson = true;
                    $data = $response->json();

                    // Coba cari array utama di dalam JSON (biasanya API membungkus data di dalam 'data', 'result', dll)
                    $targetArray = [];
                    if (is_array($data)) {
                        // Jika array of objects langsung
                        if (isset($data[0]) && is_array($data[0])) {
                            $targetArray = $data;
                        } else {
                            // Cari key pertama yang berisi array (asumsi itu list datanya)
                            foreach ($data as $key => $value) {
                                if (is_array($value) && isset($value[0]) && is_array($value[0])) {
                                    $targetArray = $value;
                                    break;
                                }
                            }
                        }
                    }

                    // Jika target array ditemukan, bentuk jadi header dan baris tabel
                    if (!empty($targetArray)) {
                        $headers = array_keys($targetArray[0]);
                        foreach ($targetArray as $item) {
                            $row = [];
                            foreach ($headers as $head) {
                                $val = $item[$head] ?? '-';
                                $row[] = is_array($val) ? json_encode($val) : $val;
                            }
                            $rows[] = $row;
                        }
                    } else {
                        // Jika JSON tidak berbentuk list, tampilkan JSON mentah
                        $headers = ['Kunci (Key)', 'Nilai (Value)'];
                        foreach ($data as $key => $val) {
                            if (!is_array($val)) {
                                $rows[] = [$key, $val];
                            }
                        }
                    }

                    $this->removeNoColumn($headers, $rows);

                    // SIMPAN KE DATABASE UNTUK RIWAYAT
                    $scrapedRecord = ScrapedData::create([
                        'url' => $url,
                        'data' => [
                            'headers' => $headers,
                            'rows' => $rows,
                            'isJson' => true,
                            'contentType' => 'table'
                        ],
                        'user_id' => auth()->id()
                    ]);

                    if ($request->ajax() || $request->wantsJson()) {
                        return response()->json([
                            'success' => true,
                            'data' => [
                                'headers' => $headers,
                                'rows' => $rows,
                                'isJson' => true,
                                'contentType' => 'table'
                            ],
                            'url' => $url,
                            'record_id' => $scrapedRecord->id,
                            'created_at' => $scrapedRecord->created_at->format('d M Y, H:i')
                        ]);
                    }

                    return view('scraper.index', compact('headers', 'rows', 'url', 'isJson', 'maxDepth'));
                }

                // 2. DETEKSI JIKA LINK ADALAH HTML BIASA
                $contentType = 'table';

                // Cek apakah ada tabel yang signifikan (> 1 baris data)
                $crawler = new \Symfony\Component\DomCrawler\Crawler($response->body());
                $hasTable = $crawler->filter('table tr')->count() > 1;

                if ($hasTable) {
                    if ($maxDepth > 0) {
                        $this->scrapeRecursive($url, 0, $maxDepth, [], $headers, $rows);
                        if (empty($rows)) {
                            $this->extractBasicHtml($response->body(), $headers, $rows);
                        }
                    } else {
                        $this->extractBasicHtml($response->body(), $headers, $rows);
                    }
                } else {
                    // Jika tidak ada tabel, coba ekstrak sebagai ARTIKEL
                    $contentType = 'article';
                    $articleData = $this->extractArticle($response->body(), $url);
                    $headers = ['Article Data']; // Placeholder
                    $rows = $articleData;
                }

                $this->removeNoColumn($headers, $rows);

                // SIMPAN KE DATABASE UNTUK RIWAYAT
                $scrapedRecord = ScrapedData::create([
                    'url' => $url,
                    'data' => [
                        'headers' => $headers,
                        'rows' => $rows,
                        'isJson' => $isJson,
                        'contentType' => $contentType
                    ],
                    'user_id' => auth()->id(),
                    'title' => $contentType === 'article' ? ($rows['title'] ?? null) : null
                ]);

                if ($request->ajax() || $request->wantsJson()) {
                    return response()->json([
                        'success' => true,
                        'data' => [
                            'headers' => $headers,
                            'rows' => $rows,
                            'isJson' => $isJson,
                            'contentType' => $contentType
                        ],
                        'url' => $url,
                        'record_id' => $scrapedRecord->id,
                        'created_at' => $scrapedRecord->created_at->format('d M Y, H:i')
                    ]);
                }

                return view('scraper.index', [
                    'headers' => $headers,
                    'rows' => $rows,
                    'url' => $url,
                    'isJson' => $isJson,
                    'contentType' => $contentType,
                    'maxDepth' => $maxDepth,
                    'history' => ScrapedData::where('user_id', auth()->id())->latest()->get()
                ]);
            }

            return back()->with('error', 'Gagal mengakses URL tersebut. Server web menolak (Mungkin Anti-Bot).');
        } catch (\Exception $e) {
            \Illuminate\Support\Facades\Log::error('Scraper Error: ' . $e->getMessage() . "\n" . $e->getTraceAsString());

            if ($request->ajax() || $request->wantsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Terjadi kesalahan: ' . $e->getMessage()
                ], 500);
            }

            return back()->withInput()->with('error', 'Terjadi kesalahan eksekusi: ' . $e->getMessage());
        }
    }

    private function extractBasicHtml($html, &$headers, &$rows)
    {
        $crawler = new \Symfony\Component\DomCrawler\Crawler($html);

        $crawler->filter('table thead tr th')->each(function ($node) use (&$headers) {
            $headers[] = trim($node->text());
        });

        if (empty($headers)) {
            $crawler->filter('table tr')->first()->filter('th, td')->each(function ($node) use (&$headers) {
                $headers[] = trim($node->text());
            });
        }

        $crawler->filter('table tbody tr')->each(function ($node) use (&$rows) {
            $rowData = [];
            $node->filter('td')->each(function ($cell) use (&$rowData) {
                $rowData[] = trim($cell->text());
            });
            if (!empty($rowData)) {
                $rows[] = $rowData;
            }
        });

        if (empty($rows)) {
            $headers = ['Tipe Data', 'Teks Terdeteksi', 'Link / URL (Jika ada)'];

            $crawler->filter('h1, h2, h3')->each(function ($node) use (&$rows) {
                $text = trim($node->text());
                if (!empty($text)) {
                    $rows[] = ['Judul (Heading)', $text, '-'];
                }
            });

            $crawler->filter('a')->each(function ($node) use (&$rows) {
                $text = trim($node->text());
                $href = $node->attr('href');
                if (!empty($text) && !empty($href) && !str_starts_with($href, '#')) {
                    $rows[] = ['Tautan (Link)', $text, $href];
                }
            });
        }
    }

    private function scrapeRecursive($url, $currentDepth, $maxDepth, $breadcrumbs, &$headers, &$rows)
    {
        if ($currentDepth > $maxDepth) {
            return;
        }

        try {
            $response = \Illuminate\Support\Facades\Http::timeout(60)
                ->withoutVerifying()
                ->withHeaders([
                    'User-Agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36',
                    'Accept' => 'text/html,application/xhtml+xml,application/xml;q=0.9,*/*;q=0.8'
                ])->get($url);

            if (!$response->successful()) {
                return;
            }

            $crawler = new \Symfony\Component\DomCrawler\Crawler($response->body());

            // Inisialisasi headers jika belum ada
            if (empty($headers)) {
                $crawler->filter('table thead tr th')->each(function ($node) use (&$headers) {
                    $headers[] = trim($node->text());
                });
                if (empty($headers)) {
                    $crawler->filter('table tr')->first()->filter('th, td')->each(function ($node) use (&$headers) {
                        $headers[] = trim($node->text());
                    });
                }
                if (!empty($headers)) {
                    array_unshift($headers, 'Hirarki Wilayah');
                }
            }

            $crawler->filter('table tbody tr')->each(function ($node) use ($currentDepth, $maxDepth, $breadcrumbs, &$headers, &$rows, $url) {
                $links = $node->filter('a');

                if ($links->count() > 0 && $currentDepth < $maxDepth) {
                    $linkNode = $links->first();
                    $href = $linkNode->attr('href');
                    $text = trim($linkNode->text());

                    if (empty($href) || str_starts_with($href, '#') || str_starts_with(strtolower($href), 'javascript')) {
                        return;
                    }

                    $nextUrl = $this->normalizeUrl($url, $href);
                    $newBreadcrumbs = array_merge($breadcrumbs, [$text]);

                    // Jeda sedikit
                    usleep(200000);

                    $this->scrapeRecursive($nextUrl, $currentDepth + 1, $maxDepth, $newBreadcrumbs, $headers, $rows);
                } else {
                    $rowData = [];
                    $node->filter('td')->each(function ($cell) use (&$rowData) {
                        $rowData[] = trim($cell->text());
                    });

                    $rowData = array_filter($rowData, function ($val) {
                        return $val !== '' && $val !== null;
                    });

                    if (!empty($rowData)) {
                        $hirarki = implode(' > ', $breadcrumbs);

                        // Sesuaikan panjang data dengan header jika perlu
                        if (!empty($hirarki) || !empty($breadcrumbs)) {
                            array_unshift($rowData, $hirarki);
                        } else if (isset($headers[0]) && $headers[0] === 'Hirarki Wilayah') {
                            array_unshift($rowData, '-');
                        }

                        // Fix array keys
                        $rows[] = array_values($rowData);
                    }
                }
            });
        } catch (\Exception $e) {
            \Illuminate\Support\Facades\Log::error("Recursive Scrape Error at $url: " . $e->getMessage());
        }
    }

    private function removeNoColumn(&$headers, &$rows)
    {
        if (empty($headers)) {
            return;
        }

        $noIndex = -1;
        foreach ($headers as $index => $header) {
            $h = strtolower(trim($header));
            if ($h === 'no' || $h === 'no.' || $h === 'nomor') {
                $noIndex = $index;
                break;
            }
        }

        if ($noIndex !== -1) {
            array_splice($headers, $noIndex, 1);
            foreach ($rows as &$row) {
                if (array_key_exists($noIndex, $row)) {
                    array_splice($row, $noIndex, 1);
                }
            }
        }
    }

    private function normalizeUrl($baseUrl, $href)
    {
        if (str_starts_with($href, 'http')) {
            return $href;
        }

        if (str_starts_with($href, '/')) {
            $parsed = parse_url($baseUrl);
            $root = $parsed['scheme'] . '://' . $parsed['host'];
            if (isset($parsed['port'])) {
                $root .= ':' . $parsed['port'];
            }
            return $root . $href;
        }

        $baseParts = explode('/', $baseUrl);
        array_pop($baseParts);
        $newBase = implode('/', $baseParts);

        return $newBase . '/' . ltrim($href, './');
    }

    public function download(Request $request)
    {
        $headers = json_decode($request->input('headers'), true) ?? [];
        $rows = json_decode($request->input('rows'), true) ?? [];
        $format = $request->input('format');
        $filename = 'scraped_data_' . date('Ymd_His');

        if (empty($rows)) {
            return back()->with('error', 'Tidak ada data untuk didownload.');
        }

        if ($format === 'csv') {
            $callback = function () use ($headers, $rows) {
                $file = fopen('php://output', 'w');
                // Add BOM for UTF-8 compatibility in Excel
                fputs($file, "\xEF\xBB\xBF");

                if (!empty($headers)) {
                    fputcsv($file, $headers);
                }
                foreach ($rows as $row) {
                    fputcsv($file, $row);
                }
                fclose($file);
            };

            return response()->stream($callback, 200, [
                'Content-Type' => 'text/csv; charset=UTF-8',
                'Content-Disposition' => 'attachment; filename="' . $filename . '.csv"',
            ]);

        } elseif ($format === 'sql') {
            $tableName = 'scraped_' . date('Ymd_His');
            $sql = "CREATE TABLE IF NOT EXISTS `$tableName` (\n";
            $sql .= "  `id` INT AUTO_INCREMENT PRIMARY KEY,\n";

            $dbHeaders = [];
            if (!empty($headers)) {
                foreach ($headers as $i => $h) {
                    // Sanitize column name for SQL
                    $col = preg_replace('/[^a-zA-Z0-9_]/', '_', strtolower(trim($h)));
                    $col = empty($col) ? 'col_' . $i : $col;
                    // Ensure column names are unique
                    if (in_array($col, $dbHeaders)) {
                        $col .= '_' . $i;
                    }
                    $dbHeaders[] = $col;
                    $sql .= "  `$col` TEXT NULL,\n";
                }
            } else {
                for ($i = 0; $i < count($rows[0]); $i++) {
                    $col = 'col_' . $i;
                    $dbHeaders[] = $col;
                    $sql .= "  `$col` TEXT NULL,\n";
                }
            }
            $sql = rtrim($sql, ",\n") . "\n);\n\n";

            foreach ($rows as $row) {
                $values = array_map(function ($v) {
                    return "'" . addslashes((string) $v) . "'";
                }, $row);

                // If row size doesn't match header size, adjust it
                if (count($values) < count($dbHeaders)) {
                    $values = array_pad($values, count($dbHeaders), "''");
                } elseif (count($values) > count($dbHeaders)) {
                    $values = array_slice($values, 0, count($dbHeaders));
                }

                $sql .= "INSERT INTO `$tableName` (" . implode(', ', array_map(fn($h) => "`$h`", $dbHeaders)) . ") VALUES (" . implode(', ', $values) . ");\n";
            }

            return response($sql, 200, [
                'Content-Type' => 'application/sql',
                'Content-Disposition' => 'attachment; filename="' . $filename . '.sql"',
            ]);

        } elseif ($format === 'xlsx') {
            // Using HTML table format for basic Excel compatibility without package
            $html = '<html><head><meta charset="UTF-8"></head><body><table border="1">';
            if (!empty($headers)) {
                $html .= '<tr>';
                foreach ($headers as $h) {
                    $html .= '<th style="background-color: #f2f2f2;">' . htmlspecialchars((string) $h) . '</th>';
                }
                $html .= '</tr>';
            }
            foreach ($rows as $row) {
                $html .= '<tr>';
                foreach ($row as $cell) {
                    $html .= '<td>' . htmlspecialchars((string) $cell) . '</td>';
                }
                $html .= '</tr>';
            }
            $html .= '</table></body></html>';

            return response($html, 200, [
                'Content-Type' => 'application/vnd.ms-excel',
                'Content-Disposition' => 'attachment; filename="' . $filename . '.xls"',
            ]);
        }

        return back()->with('error', 'Format tidak didukung');
    }
    public function update(Request $request, ScrapedData $scrapedData)
    {
        $request->validate([
            'title' => 'required|string|max:255'
        ]);

        $scrapedData->update([
            'title' => $request->input('title')
        ]);

        return response()->json([
            'success' => true,
            'title' => $scrapedData->title
        ]);
    }

    public function destroy(ScrapedData $scrapedData)
    {
        $scrapedData->delete();
        return response()->json(['success' => true]);
    }

    private function extractArticle($html, $url)
    {
        $crawler = new \Symfony\Component\DomCrawler\Crawler($html);

        // Judul
        $title = '';
        $titleCandidates = ['h1', '.entry-title', '.post-title', '.article-title', '[itemprop="headline"]'];
        foreach ($titleCandidates as $selector) {
            if ($crawler->filter($selector)->count() > 0) {
                $title = trim($crawler->filter($selector)->first()->text());
                break;
            }
        }

        // Tanggal
        $date = '';
        $dateCandidates = [
            'meta[property="article:published_time"]',
            'meta[name="pubdate"]',
            'meta[itemprop="datePublished"]',
            'time',
            '.date',
            '.entry-date',
            '.post-date',
            '.published',
            '[itemprop="datePublished"]',
            '.read__time'
        ];
        foreach ($dateCandidates as $selector) {
            if ($crawler->filter($selector)->count() > 0) {
                $node = $crawler->filter($selector)->first();
                $rawDate = $node->nodeName() === 'meta' ? $node->attr('content') : $node->text();

                if (empty(trim($rawDate)))
                    continue;

                // Bersihkan enter dan spasi berlebih
                $rawDate = preg_replace('/\s+/', ' ', trim($rawDate));
                // Hilangkan kata awalan yang tidak perlu
                $dateStr = trim(str_ireplace(['Published:', 'Published on', 'Tanggal:', 'Diperbarui:', 'Update:', 'Diterbitkan:', '|', 'WIB'], '', $rawDate));

                // Format tanggal dan jam (HH.MM)
                $parsed = strtotime($dateStr);
                if ($parsed !== false) {
                    // Jika format dimengerti sistem (seperti ISO 2024-05-11T14:00Z)
                    // Cek apakah aslinya punya info jam
                    if (preg_match('/\d{2}:\d{2}/', $dateStr) || str_contains($dateStr, 'T')) {
                        $date = date('Y-m-d \ \ H.i', $parsed); // Hasil: 2024-05-11 - 14.30
                    } else {
                        $date = date('Y-m-d', $parsed);
                    }
                } else {
                    // Jika format lokal (misal: 11 Mei 2024 15:30 WIB)
                    if (preg_match('/(\d{1,2})[:\.](\d{2})(?::\d{2})?/', $dateStr, $matches)) {
                        $hour = str_pad($matches[1], 2, '0', STR_PAD_LEFT);
                        $minute = $matches[2];
                        $timeStr = $hour . '.' . $minute;

                        // Ambil hanya teks tanggal (potong bagian jam dan sisanya)
                        $dateOnly = preg_replace('/\s*\d{1,2}[:\.]\d{2}(:\d{2})?.*/', '', $dateStr);
                        $dateOnly = trim($dateOnly, " ,|-");

                        // Gabungkan dengan jarak ( - )
                        $date = empty($dateOnly) ? $timeStr : $dateOnly . ' - ' . $timeStr;
                    } else {
                        $date = trim($dateStr, " ,|-");
                    }
                }

                break;
            }
        }

        // Author
        $author = '';
        $authorCandidates = [
            'meta[name="author"]',
            'meta[property="article:author"]',
            '.author',
            '.entry-author',
            '[itemprop="author"]',
            '.byline',
            '.penulis',
            '.detail__author',
            '.read__author_name',
            '.author-name',
            '.reporter'
        ];
        foreach ($authorCandidates as $selector) {
            if ($crawler->filter($selector)->count() > 0) {
                $node = $crawler->filter($selector)->first();
                $rawAuthor = $node->nodeName() === 'meta' ? $node->attr('content') : $node->text();

                if (empty(trim($rawAuthor)))
                    continue;

                // Bersihkan enter dan spasi berlebih
                $rawAuthor = preg_replace('/\s+/', ' ', trim($rawAuthor));
                // Hilangkan awalan "Oleh", "By", "Penulis", dll
                $rawAuthor = trim(preg_replace('/^(Oleh|By|Penulis|Author|Reporter|Editor)\s*[:\-]?\s*/i', '', $rawAuthor));

                // Pastikan yang terambil masuk akal (bukan seluruh paragraf)
                if (strlen($rawAuthor) <= 60 && strlen($rawAuthor) > 2) {
                    $author = ucwords(strtolower($rawAuthor));
                    break;
                }
            }
        }

        // Konten Utama (Paragraf)
        $paragraphs = [];
        $contentSelectors = ['article', '.entry-content', '.post-content', '.article-body', '.content'];
        $foundContent = false;
        foreach ($contentSelectors as $selector) {
            if ($crawler->filter($selector)->count() > 0) {
                $crawler->filter($selector . ' p')->each(function ($node) use (&$paragraphs) {
                    $text = trim($node->text());
                    if (strlen($text) > 20) {
                        $paragraphs[] = $text;
                    }
                });
                if (!empty($paragraphs)) {
                    $foundContent = true;
                    break;
                }
            }
        }

        if (!$foundContent) {
            $crawler->filter('p')->each(function ($node) use (&$paragraphs) {
                $text = trim($node->text());
                if (strlen($text) > 50) { // Lebih ketat jika global p
                    $paragraphs[] = $text;
                }
            });
        }

        return [
            'title' => $title ?: 'Judul Tidak Terdeteksi',
            'date' => $date ?: 'Tanggal Tidak Tersedia',
            'author' => $author ?: 'Penulis Anonim',
            'content' => array_slice($paragraphs, 0, 15), // Batasi 15 paragraf awal
            'url' => $url
        ];
    }
}
