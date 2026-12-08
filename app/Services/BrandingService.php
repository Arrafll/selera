<?php

namespace App\Services;

use App\Models\Restaurant;
use App\Rules\ReadableWithWhiteText;
use App\Support\Branding;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/** Shared by the owner panel and the super admin panel. */
class BrandingService
{
    /** Upload field => column holding its path (relative to public/). */
    private const FILES = ['logo' => 'logo_path', 'favicon' => 'favicon_path'];

    public function rules(): array
    {
        return [
            'primary_color' => ['required', 'string', 'regex:' . Branding::HEX_PATTERN, new ReadableWithWhiteText],
            'meta_title' => ['nullable', 'string', 'max:70'],
            // SVG is left out on purpose: it can carry scripts.
            'logo' => ['nullable', 'image', 'mimes:jpeg,jpg,png,webp', 'max:1024'],
            // The "image" rule does not accept .ico, so only the types are listed.
            'favicon' => ['nullable', 'file', 'mimes:png,ico', 'max:1024'],
        ];
    }

    /** Current values for the form. */
    public function settings(Restaurant $restaurant): array
    {
        return [
            'name' => $restaurant->name,
            'primary_color' => $restaurant->primary_color,
            'meta_title' => $restaurant->meta_title,
            'logo_url' => $restaurant->logo_path ? asset($restaurant->logo_path) : null,
            'favicon_url' => $restaurant->favicon_path ? asset($restaurant->favicon_path) : null,
        ];
    }

    public function update(Restaurant $restaurant, array $validated): void
    {
        $data = [
            'primary_color' => strtolower($validated['primary_color']),
            'meta_title' => $validated['meta_title'] ?? null,
        ];
        $replaced = [];

        foreach (self::FILES as $field => $column) {
            if (isset($validated[$field])) {
                $replaced[] = $restaurant->{$column};
                $data[$column] = $this->store($restaurant, $validated[$field]);
            }
        }

        $restaurant->update($data);
        $this->deleteUploads($replaced);
    }

    /** Validation rule for a logo upload, also used by the super admin info form. */
    public function logoRules(): array
    {
        return $this->rules()['logo'];
    }

    /** Replaces only the logo; the old upload is removed. */
    public function replaceLogo(Restaurant $restaurant, UploadedFile $logo): void
    {
        $old = $restaurant->logo_path;

        $restaurant->update(['logo_path' => $this->store($restaurant, $logo)]);
        $this->deleteUploads([$old]);
    }

    /** Path relative to public/. */
    private function store(Restaurant $restaurant, UploadedFile $file): string
    {
        return 'storage/' . $file->store("restaurants/{$restaurant->id}/branding", 'public');
    }

    /** Only remove uploads, never the files shipped in public/. */
    private function deleteUploads(array $paths): void
    {
        foreach ($paths as $path) {
            if (Str::startsWith((string) $path, 'storage/')) {
                Storage::disk('public')->delete(Str::after($path, 'storage/'));
            }
        }
    }
}
