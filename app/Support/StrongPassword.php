<?php

namespace App\Support;

use Illuminate\Validation\Rules\Password;

/**
 * The one rule for every new or changed password: at least 8 characters with a capital letter, a
 * small letter, a number and a special character. Before, "123456" was accepted. Logging in with an
 * older, weaker password still works; only setting a new one is checked.
 * The pages show the same rules while typing: resources/views/partials/password-rules.blade.php.
 */
class StrongPassword
{
    public static function rule(int $min = 8): Password
    {
        return Password::min($min)->mixedCase()->numbers()->symbols();
    }
}
