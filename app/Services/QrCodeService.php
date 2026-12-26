<?php

namespace App\Services;

use App\Models\Restaurant;
use App\Models\RestaurantTable;
use BaconQrCode\Common\ErrorCorrectionLevel;
use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class QrCodeService
{
    /** Draws a new code for a table. The previous one, printed or photographed, stops working. */
    public function storeForTable(RestaurantTable $table, Restaurant $restaurant): void
    {
        $table->access_code = Str::lower(Str::random(10));
        $url = route('client.menu', [$restaurant->slug, $table->number, $table->access_code]);
        $path = "qrcodes/{$restaurant->id}/table-{$table->id}.svg";
        Storage::disk('public')->put($path, $this->svg($url));
        $table->update(['qr_code_path' => $path]);
    }

    public function svg(string $content, int $size = 300, int $margin = 2): string
    {
        $renderer = new ImageRenderer(new RendererStyle($size, $margin), new SvgImageBackEnd);

        return (new Writer($renderer))->writeString($content, 'UTF-8', ErrorCorrectionLevel::H());
    }
}
