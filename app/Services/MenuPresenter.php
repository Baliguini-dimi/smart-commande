<?php

namespace App\Services;

use App\Models\Category;
use App\Models\Dish;
use App\Models\Restaurant;
use Illuminate\Support\Collection;

/** Shapes the active menus for the pages that let someone compose an order. */
class MenuPresenter
{
    /** @return Collection<int, Category> Categories with at least one dish, in menu order. */
    public function categories(Restaurant $restaurant, bool $withUnavailable = false): Collection
    {
        return Category::query()
            ->whereHas('menu', fn ($menu) => $menu->where('restaurant_id', $restaurant->id)->where('is_active', true))
            ->with(['dishes' => fn ($dishes) => $dishes
                ->when(! $withUnavailable, fn ($query) => $query->where('is_available', true))
                ->orderBy('sort_order')
                ->with(['optionGroups.options' => fn ($options) => $options->where('is_available', true)])])
            ->orderBy('menu_id')
            ->orderBy('sort_order')
            ->get()
            ->filter(fn (Category $category) => $category->dishes->isNotEmpty())
            ->values();
    }

    /** Plain data for the cart script. */
    public function forCart(Collection $categories): array
    {
        return $categories->flatMap->dishes->mapWithKeys(fn (Dish $dish) => [$dish->id => [
            'id' => $dish->id,
            'name' => $dish->name,
            'description' => $dish->description,
            'price' => (int) $dish->price,
            'image' => $dish->smallImageUrl(),
            'groups' => $dish->optionGroups->map(fn ($group) => [
                'id' => $group->id,
                'name' => $group->name,
                'min' => $group->min_choices,
                'max' => $group->max_choices,
                'options' => $group->options->map->only('id', 'name', 'extra_price')->values(),
            ])->values(),
        ]])->all();
    }
}
