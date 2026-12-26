<?php

namespace App\Http\Controllers\Client;

use App\Http\Controllers\Controller;
use App\Models\Plan;
use App\Models\Restaurant;
use App\Services\MenuPresenter;

class SiteController extends Controller
{
    public function home()
    {
        $restaurants = Restaurant::openToPublic()->orderBy('id')->take(8)->get();

        return view('public.home', [
            'restaurants' => $restaurants,
            'cover' => $restaurants->first(fn (Restaurant $restaurant) => $restaurant->cover !== null),
            'plans' => Plan::where('is_active', true)->orderBy('price_monthly')->get(),
        ]);
    }

    public function restaurant(string $slug, MenuPresenter $menu)
    {
        $restaurant = Restaurant::openToPublic()->where('slug', $slug)->firstOrFail();
        $categories = $menu->categories($restaurant);
        $dishes = $categories->flatMap->dishes;

        return view('public.restaurant', [
            'restaurant' => $restaurant,
            'categories' => $categories,
            'featured' => $dishes->where('is_featured', true)->whereNotNull('image')->take(8),
            'gallery' => $categories
                ->map(fn ($category) => ['name' => $category->name, 'dishes' => $category->dishes->whereNotNull('image')->take(6)])
                ->filter(fn ($group) => $group['dishes']->isNotEmpty())
                ->values(),
        ]);
    }
}
