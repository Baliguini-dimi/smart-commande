<?php

namespace App\Http\Controllers\Gerant;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Dish;
use App\Models\Menu;
use App\Services\FileUploadService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class MenuController extends Controller
{
    public function __construct(private FileUploadService $fileUpload) {}

    public function index()
    {
        $restaurant = auth()->user()->restaurant;

        $menus = Menu::where('restaurant_id', $restaurant->id)
            ->with(['categories.dishes'])
            ->latest()
            ->get();

        return view('gerant.menus.index', compact('menus', 'restaurant'));
    }

    public function create()
    {
        return view('gerant.menus.create');
    }

    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:100',
            'description' => 'nullable|string|max:255',
        ], ['name.required' => 'Le nom du menu est obligatoire.']);

        $this->ensureCanActivateMenu();

        Menu::create([
            'restaurant_id' => auth()->user()->restaurant->id,
            'name' => $request->name,
            'description' => $request->description,
            'is_active' => true,
        ]);

        return redirect()->route('gerant.menus.index')
            ->with('success', 'Menu créé avec succès.');
    }

    public function show(Menu $menu)
    {
        Gate::authorize('update', $menu);
        $menu->load(['categories.dishes']);

        return view('gerant.menus.show', compact('menu'));
    }

    public function update(Request $request, Menu $menu)
    {
        Gate::authorize('update', $menu);

        if (! $menu->is_active) {
            $this->ensureCanActivateMenu();
        }

        $menu->update(['is_active' => ! $menu->is_active]);
        $status = $menu->is_active ? 'activé' : 'désactivé';

        return back()->with('success', "Menu $status.");
    }

    public function destroy(Menu $menu)
    {
        Gate::authorize('update', $menu);
        $images = Dish::whereIn('category_id', $menu->categories()->select('id'))->pluck('image');
        $menu->delete();
        $images->each(fn (?string $image) => $this->fileUpload->delete($image));

        return redirect()->route('gerant.menus.index')
            ->with('success', 'Menu supprimé.');
    }

    public function storeCategory(Request $request, Menu $menu)
    {
        Gate::authorize('update', $menu);
        $request->validate(['name' => 'required|string|max:100', 'icon' => 'nullable|string|max:50']);

        Category::create([
            'menu_id' => $menu->id,
            'name' => $request->name,
            'icon' => $request->icon ?? 'tag',
            'sort_order' => Category::where('menu_id', $menu->id)->count(),
        ]);

        return back()->with('success', 'Catégorie ajoutée.');
    }

    public function destroyCategory(Category $category)
    {
        Gate::authorize('update', $category->menu);
        $images = $category->dishes()->pluck('image');
        $category->delete();
        $images->each(fn (?string $image) => $this->fileUpload->delete($image));

        return back()->with('success', 'Catégorie supprimée.');
    }

    public function storeDish(Request $request, Category $category)
    {
        Gate::authorize('update', $category->menu);

        $request->validate([
            'name' => 'required|string|max:150',
            'description' => 'nullable|string|max:500',
            'price' => 'required|integer|min:0|max:10000000',
            'image' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:3048',
        ]);

        $imagePath = null;
        if ($request->hasFile('image')) {
            try {
                $imagePath = $this->fileUpload->uploadImage(
                    $request->file('image'), 'dishes'
                );
            } catch (\Exception $e) {
                return back()->withErrors(['image' => $e->getMessage()]);
            }
        }

        Dish::create([
            'category_id' => $category->id,
            'name' => $request->name,
            'description' => $request->description,
            'price' => $request->price,
            'image' => $imagePath,
            'is_available' => true,
            'sort_order' => Dish::where('category_id', $category->id)->count(),
        ]);

        return back()->with('success', 'Plat ajouté.');
    }

    public function toggleDish(Dish $dish)
    {
        Gate::authorize('update', $dish->category->menu);
        $dish->update(['is_available' => ! $dish->is_available]);
        $status = $dish->is_available ? 'disponible' : 'indisponible';

        return back()->with('success', "Plat marqué $status.");
    }

    public function destroyDish(Dish $dish)
    {
        Gate::authorize('update', $dish->category->menu);
        if ($dish->image) {
            $this->fileUpload->delete($dish->image);
        }
        $dish->delete();

        return back()->with('success', 'Plat supprimé.');
    }

    private function ensureCanActivateMenu(): void
    {
        $restaurant = auth()->user()->restaurant;
        $limit = $restaurant->plan?->max_menus;

        if ($limit !== null && $restaurant->menus()->where('is_active', true)->count() >= $limit) {
            throw ValidationException::withMessages([
                'name' => "Votre forfait est limité à $limit menu(s) actif(s).",
            ]);
        }
    }
}
