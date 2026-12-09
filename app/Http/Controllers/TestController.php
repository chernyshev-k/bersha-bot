<?php

namespace App\Http\Controllers;


use App\Exports\PatentsExport;
use App\Models\Product;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\DomCrawler\Crawler;
use Maatwebsite\Excel\Facades\Excel;
use SapientPro\ImageComparatorLaravel\Facades\Comparator;

ini_set('memory_limit', -1);
set_time_limit(-1);

class TestController extends Controller
{
    public function parse_page_orig($product)
    {
        $url_orig = 'https://stalmetural.ru';

        $request = HTTP::withoutVerifying()->get($url_orig . $product->url);

        $html = $request->body();

        $crawler = new Crawler($html);

        $title = $crawler->filter('h1')->first()->text();
        $description = '';
        if ($crawler->filter('.characteristics-items')->count() > 0) {
            $characteristics = $crawler->filter('.characteristics-items .characteristic-item')->each(function (Crawler $node) {
                return '<div><div>' . $node->filter('.characteristic-name')->text() . '</div><div>' . $node->filter('.characteristic-value')->text() . '</div></div>';
            });
            $description = implode('', $characteristics);
        }
        $cost = filter_var($crawler->filter('.cost-val')->first()->text(), FILTER_SANITIZE_NUMBER_INT);
        $src = $url_orig . $crawler->filter('.product-img-active')->first()->attr('src');
        $tmp = explode('/', $src);
        $name = $tmp[count($tmp) - 1];

        if (!Storage::exists('public/images1/' . $name)) {
            $response = Http::get($src);
            if ($response->successful()) {
                Storage::put('public/images1/' . $name, $response->body());
            }
        }

        $product->update([
            'title1' => $title,
            'cost1' => $cost,
            'description1' => $description,
            'img1' => $name,
            'is_complete1' => true,
        ]);

        unset($crawler);
    }

    public function parse_page_fake($product)
    {
        $url_fake = 'https://smt-group.ru';
        $request = HTTP::withoutVerifying()->get($url_fake . $product->url);

        if ($request->status() !== 200) {
            $product->update([
                'is_complete2' => false,
            ]);

            return;
        }

        $html = $request->body();

        $crawler = new Crawler($html);

        $title = $crawler->filter('h1')->first()->text();
        $description = '';
        if ($crawler->filter('.product__description')->count() > 0) {
            $characteristics = $crawler->filter('.product__description li')->each(function (Crawler $node) {
                return '<div><div>' . $node->filter('p')->eq(0)->text() . '</div><div>' . $node->filter('p')->eq(1)->text() . '</div></div>';
            });
            $description = implode('', $characteristics);
        }
        print_r($url_fake . $product->url);
        $cost = filter_var($crawler->filter('div.product__price-base')->first()->text(), FILTER_SANITIZE_NUMBER_INT);
        $src = $crawler->filter('.product__image img')->first()->attr('src');
        $tmp = explode('/', $src);
        $name = $tmp[count($tmp) - 1];

        if (!Storage::exists('public/images2/' . $name)) {
            $response = Http::get($src);
            if ($response->successful()) {
                Storage::put('public/images2/' . $name, $response->body());
            }
        }

        $product->update([
            'title2' => $title,
            'cost2' => $cost,
            'description2' => $description,
            'img2' => $name,
            'is_complete2' => true,
        ]);
    }

    public function test($product)
    {
        /*$image1 = storage_path('app/public/images1/' . $product->img1);
        $image2 = storage_path('app/public/images2/' . $product->img2);

        print_r("<div>" . md5_file($image1) . "</div>>");
        print_r("<div>" . md5_file($image2) . "</div>>");
        exit();*/
        if ($product->img1 <> '' && $product->img2 <> '') {
            $image1 = storage_path('app/public/images1/' . $product->img1);
            $image2 = storage_path('app/public/images2/' . $product->img2);

            //$similarity = Comparator::compare($image1, $image2);
            $similarity = md5_file($image1) == md5_file($image2);
            if (!$similarity and $product->similarity > 90) {
                print_r($product);
                print_r("<div>" . md5_file($image1) . "</div>");
                print_r("<div>" . md5_file($image2) . "</div>");
                exit();
            }
            $product->update([
                //'title1' => trim(str_replace('в Москве', '', $product->title1)),
                //'similarity1' => $similarity,
                //'similarity2' => false,
                'hash1' => md5_file($image1),
                'hash2' => md5_file($image2)
            ]);
        }
    }

    public function similar1($product)
    {
        if ($product->img1 <> '' && $product->img2 <> '' && $product->similarity1 == 0) {
            $image1 = storage_path('app/public/images1/' . $product->img1);
            $image2 = storage_path('app/public/images2/' . $product->img2);
            $similarity = Comparator::compare($image1, $image2);

            $product->update([
                'similarity1' => $similarity,
            ]);
        }
    }

    public function similar2($product)
    {
        if ($product->img1 <> '' && $product->img2 <> '') {
            $image1 = storage_path('app/public/images1/' . $product->img1);
            $image2 = storage_path('app/public/images2/' . $product->img2);

            $product->update([
                'similarity2' => md5_file($image1) === md5_file($image2),
            ]);
        }
    }

    public function report()
    {
        $content = '';

        $url_orig = 'https://stalmetural.ru';
        $url_fake = 'https://smt-group.ru';

        //$products = Product::where('is_complete1', true)->where('is_complete2', true)->where('similarity1', '<', 100)->orderBy('id')->get();
        $products = Product::where('is_complete1', true)->where('is_complete2', true)->limit(1000)->orderBy('id')->get();
        $i = 0;
        foreach ($products as $product) {
            $i++;

            $content .= "
                <tr>
                    <td style='border-bottom: 2px solid #000;' rowspan='2'>" . ($i + 1) . "</td>
                    <td>" . $url_orig . "</td>
                    <td style='border-bottom: 2px solid #000;' rowspan='2'>" . $product->url . "</td>
                    <td>" . trim(str_replace('в Москве', '', $product->title1)) . "</td>
                    <td>" . $product->cost1 . "</td>
                    <td>" . $product->img1 . "</td>
                    <td style='border-bottom: 2px solid #000; text-align: center;' rowspan='2'><img height='50px' src='/storage/images1/" . $product->img1 . "' /></td>
                    <td style='border-bottom: 2px solid #000; text-align: center;' rowspan='2'><img height='50px' src='/storage/images2/" . $product->img2 . "' /></td>
                    <td style='border-bottom: 2px solid #000; text-align: center;' rowspan='2'>" . $product->description1 . "</td>
                    <td style='border-bottom: 2px solid #000; text-align: center;' rowspan='2'>" . $product->description2 . "</td>
                    <td rowspan='2' " . (($product->similarity1 > 90) ? "style='background-color: green; color: #fff; text-align: center;'" : "") . ">" . $product->similarity1 . "</td>
                    <td rowspan='2' " . (($product->similarity2) ? "style='background-color: green; color: #fff; text-align: center;'" : "") . ">" . (($product->similarity2) ? "Да" : "Нет") . "</td>
                </tr>
                <tr>
                    <td style='border-bottom: 2px solid #000;'>" . $url_fake . "</td>
                    <td style='border-bottom: 2px solid #000;'>" . $product->title2 . "</td>
                    <td style='border-bottom: 2px solid #000;'>" . $product->cost2 . "</td>
                    <td style='border-bottom: 2px solid #000;'>" . $product->img2 . "</td>
                </tr>
            ";
        }

        print_r("
            <table width='100%;' style='font-size: 12px;'>
                <tr>
                    <th>№</th>
                    <th>Сайт</th>
                    <th>Ссылка</th>
                    <th>Название</th>
                    <th>Цена</th>
                    <th>Картинка</th>
                    <th>Картинка<br>" . $url_orig . "</th>
                    <th>Картинка<br>" . $url_fake . "</th>
                    <th style='width: 200px;'>Описание<br>" . $url_orig . "</th>
                    <th style='width: 200px;'>Описание<br>" . $url_fake . "</th>
                    <th>pHash</th>
                    <th>MD5</th>
                </tr>
                " . $content . "
            </table>
        ");
    }

    public function index()
    {
        /*$catalog_url = 'https://stalmetural.ru/catalog/';

        $request = HTTP::withoutVerifying()->get($catalog_url);

        $html = $request->body();

        $crawler = new Crawler($html);

        $rows = $crawler->filter('.product-card-title a')->each(function (Crawler $node) {
            return $node->attr('href');
        });

        foreach ($rows as $row) {
            $request = HTTP::withoutVerifying()->get('https://stalmetural.ru' . $row);

            $html = $request->body();

            $crawler = new Crawler($html);

            $rows2 = $crawler->filter('.product-card-title a')->each(function (Crawler $node) {
                return $node->attr('href');
            });

            foreach ($rows2 as $row2) {

                $products = [];

                $request = HTTP::withoutVerifying()->get('https://stalmetural.ru' . $row2);

                $html = $request->body();

                $crawler = new Crawler($html);

                if ($crawler->filter('.product-card-title a')->count() > 0) {

                    $rows3 = $crawler->filter('.product-card-title a')->each(function (Crawler $node) {
                        return $node->attr('href');
                    });

                    foreach ($rows3 as $row3) {
                        $request = HTTP::withoutVerifying()->get('https://stalmetural.ru' . $row3);

                        $html = $request->body();

                        $crawler = new Crawler($html);

                        $items = $crawler->filter('.catalog-product-card-item .card-item-name a')->each(function (Crawler $node) {
                            return $node->attr('href');
                        });

                        $products = array_merge($products, $items);

                        if ($crawler->filter('.pagination')->count() > 0) {

                            $count_page = trim($crawler->filter('a.page-item')->last()->text());

                            for ($i = 2; $i <= $count_page; $i++) {
                                $request = HTTP::withoutVerifying()->get('https://stalmetural.ru' . $row3 . '?PAGEN_1=' . $i);

                                $html = $request->body();

                                $crawler = new Crawler($html);

                                $items = $crawler->filter('.catalog-product-card-item .card-item-name a')->each(function (Crawler $node) {
                                    return $node->attr('href');
                                });

                                $products = array_merge($products, $items);
                            }
                        }

                        unset($crawler);
                        gc_collect_cycles();

                    }

                } else {
                    $items = $crawler->filter('.catalog-product-card-item a')->each(function (Crawler $node) {
                        return $node->attr('href');
                    });

                    $products = array_merge($products, $items);

                    if ($crawler->filter('.pagination')->count() > 0) {

                        $count_page = trim($crawler->filter('a.page-item')->last()->text());

                        for ($i = 2; $i <= $count_page; $i++) {
                            $request = HTTP::withoutVerifying()->get('https://stalmetural.ru' . $row3 . '?PAGEN_1=' . $i);

                            $html = $request->body();

                            $crawler = new Crawler($html);

                            $items = $crawler->filter('.catalog-product-card-item .card-item-name a')->each(function (Crawler $node) {
                                return $node->attr('href');
                            });

                            $products = array_merge($products, $items);
                        }
                    }

                    unset($crawler);
                    gc_collect_cycles();
                }

                for ($i = 0; $i < count($products); $i++) {
                    $product = Product::where('url', $products[$i])->first();
                    if (!$product) {
                        Product::create([
                            'url' => $products[$i],
                        ]);
                    }
                }
            }

        }
        exit();*/

        /*$products = Product::whereNull('is_complete1')->orderBy('id')->get();
        foreach ($products as $product) {
            $this->parse_page_orig($product);
        }
        exit();

        $products = Product::whereNull('is_complete2')->orderBy('id')->get();
        foreach ($products as $product) {
            $this->parse_page_fake($product);
        }
        exit();*/

        /*$products = Product::where('is_complete1', true)->where('is_complete2', true)->where('similarity1', 0)->orderBy('id')->get();
        foreach ($products as $product) {
            $this->similar1($product);
        }*/

        /*$products = Product::where('is_complete1', true)->where('is_complete2', true)->whereNull('similarity2')->orderBy('id')->get();
        foreach ($products as $product) {
            $this->similar2($product);
        }*/

        /*$products = Product::where('is_complete1', true)->where('is_complete2', true)->orderBy('id')->get();
        foreach ($products as $product) {
            $this->test($product);
        }*/

        //$this->report();

        exit();



        $links = [
            '/catalog/alyuminievyy-list/1185377-alyuminievyy-list-1-2kh3-1-5-amtsm/',
            '/catalog/krug-alyuminievyy/1315980-krug-alyuminievyy-d16t-d8-kh3/',
        ];


        exit();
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

        return Excel::download(new PatentsExport($_rows), 'patents.xlsx');
    }
}
