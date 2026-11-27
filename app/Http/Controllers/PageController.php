<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Product;
use App\Models\Review;
use App\Models\Shop;
use App\Services\StoreSettingsService;
use Illuminate\View\View;

class PageController extends Controller
{
    public function __construct(private StoreSettingsService $settings) {}

    /**
     * Display the About Us story backed by Admin settings and live marketplace metrics.
     */
    public function about(): View
    {
        $aboutSettings = $this->settings->all();
        $verifiedShopsCount = Shop::publiclyVisible()->count();
        $cityCount = Shop::publiclyVisible()->distinct('city')->count('city');
        $productCount = Product::publiclyVisible()->count();
        $collectionsCount = Category::count();

        return view('pages.about', compact(
            'aboutSettings',
            'verifiedShopsCount',
            'cityCount',
            'productCount',
            'collectionsCount',
        ));
    }

    /**
     * Display genuine customer reviews alongside curated verified showroom stories.
     */
    public function testimonials(): View
    {
        $reviews = Review::with(['user', 'product.shop'])
            ->where('rating', '>=', 4)
            ->latest()
            ->paginate(6);

        $curatedTestimonials = [
            [
                'quote' => 'Every joint on our solid oak armchair feels built to outlast trends. Being able to inspect the linen finish at the Phnom Penh studio first sealed the decision.',
                'author' => 'Sokunthea Meas',
                'meta' => 'Living Room Collection · Phnom Penh',
                'rating' => 5,
            ],
            [
                'quote' => 'Crisp joinery without fragile veneer shortcuts. Delivery from Kampong Cham arrived two days ahead of schedule in protective crating.',
                'author' => 'Vanna Chea',
                'meta' => 'Mekong Craft Partner Order · Kampong Cham',
                'rating' => 5,
            ],
            [
                'quote' => 'Our boutique hotel outfitted four suites through Furnish. Tracking orders from the Siem Reap workshop made coordination completely painless.',
                'author' => 'Rithy Seng',
                'meta' => 'Hospitality Suite Order · Siem Reap',
                'rating' => 5,
            ],
            [
                'quote' => 'The matte steel floor lamp transformed our reading corner immediately. Subtle warm diffusion and rock-solid base weight.',
                'author' => 'Bopha Keo',
                'meta' => 'Home Lighting · Phnom Penh',
                'rating' => 5,
            ],
            [
                'quote' => 'We picked up our nightstand directly from the Kampong Cham riverfront showroom the next afternoon—zero packaging waste and helpful staff.',
                'author' => 'Kosal Phan',
                'meta' => 'Showroom Pickup · Kampong Cham',
                'rating' => 5,
            ],
            [
                'quote' => 'Transparent stock counts per finish and honest dimensions on every product card saved us hours of guesswork while furnishing our home.',
                'author' => 'Nary Chhim',
                'meta' => 'Full Residence Setup · Siem Reap',
                'rating' => 5,
            ],
        ];

        return view('pages.testimonials', compact('reviews', 'curatedTestimonials'));
    }
}
