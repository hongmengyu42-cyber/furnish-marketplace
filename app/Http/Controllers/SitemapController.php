<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\Shop;
use Illuminate\Http\Response;

class SitemapController extends Controller
{
    public function __invoke(): Response
    {
        $staticUrls = [
            route('home'),
            route('products.index'),
            route('shops.index'),
            route('sell.index'),
            route('orders.track'),
            route('about'),
            route('testimonials'),
            route('contact'),
            route('privacy'),
            route('terms'),
        ];

        $products = Product::publiclyVisible()
            ->select(['id', 'updated_at'])
            ->latest('updated_at')
            ->get();

        $shops = Shop::publiclyVisible()
            ->select(['slug', 'updated_at'])
            ->latest('updated_at')
            ->get();

        $xml = view('sitemap.xml', compact('staticUrls', 'products', 'shops'))->render();

        return response($xml, 200, [
            'Content-Type' => 'application/xml; charset=UTF-8',
        ]);
    }
}
