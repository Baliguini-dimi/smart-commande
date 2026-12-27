<?php

namespace App\Http\Controllers\Gerant;

use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Models\Restaurant;
use App\Services\FileUploadService;
use App\Services\SubscriptionService;
use Illuminate\Http\Request;

class RestaurantController extends Controller
{
    public function __construct(private FileUploadService $fileUpload, private SubscriptionService $subscriptions) {}

    public function edit()
    {
        $restaurant = auth()->user()->restaurant;

        return view('gerant.restaurant.edit', [
            'restaurant' => $restaurant,
            'zones' => $restaurant?->deliveryZones()->orderBy('name')->get() ?? collect(),
        ]);
    }

    public function update(Request $request)
    {
        $restaurant = $request->user()->restaurant;
        // Only an owner without a restaurant may create one.
        abort_if(! $restaurant && $request->user()->role !== Role::Owner, 403);

        $data = $request->validate([
            'name' => 'required|string|max:100',
            'phone' => 'nullable|string|max:20',
            'address' => 'nullable|string|max:255',
            'city' => 'nullable|string|max:80',
            'opening_hours' => 'nullable|string|max:150',
            'description' => 'nullable|string|max:300',
            'story' => 'nullable|string|max:3000',
            'logo' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048',
            'cover' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:5120',
        ], [
            'name.required' => 'Le nom du restaurant est obligatoire.',
        ]);

        foreach (['is_taking_orders', 'accepts_takeaway', 'accepts_delivery', 'accepts_reservations'] as $flag) {
            if ($restaurant || $flag !== 'is_taking_orders') {
                $data[$flag] = $request->boolean($flag);
            }
        }

        unset($data['logo'], $data['cover']);
        $replaced = [];

        foreach (['logo' => 'logos', 'cover' => 'covers'] as $field => $folder) {
            if ($request->hasFile($field)) {
                $data[$field] = $this->fileUpload->uploadImage($request->file($field), $folder, $field);
                $replaced[] = $restaurant?->$field;
            }
        }

        if ($restaurant) {
            $restaurant->update($data);
        } else {
            $this->subscriptions->startTrial(Restaurant::create($data + ['user_id' => $request->user()->id]));
        }
        array_walk($replaced, fn (?string $path) => $this->fileUpload->delete($path));

        return redirect()->route('gerant.dashboard')
            ->with('success', 'Restaurant enregistré avec succès.');
    }
}
