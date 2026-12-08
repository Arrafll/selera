<?php

namespace App\Rules;

use App\Support\Branding;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/** Buttons and headers put white text on the primary colour. */
class ReadableWithWhiteText implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        // The format is checked by its own rule.
        if (! is_string($value) || ! preg_match(Branding::HEX_PATTERN, $value)) {
            return;
        }

        $ratio = Branding::contrastWithWhite($value);

        if ($ratio < Branding::MIN_CONTRAST) {
            // Truncated, not rounded, so a failing 4.498 is never shown as "4.5".
            $shown = number_format(floor($ratio * 100) / 100, 2);

            $fail("Warna terlalu terang: kontras dengan teks putih {$shown}:1, minimal 4.5:1. Pilih warna yang lebih gelap.");
        }
    }
}
