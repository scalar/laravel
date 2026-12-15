<?php

declare(strict_types=1);

namespace Scalar\Controllers;

use Illuminate\Contracts\View\View as ViewContract;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\View;

class ScalarController extends Controller
{
    public function __invoke(): ViewContract
    {
        if (! app()->environment('local')) {
            abort_unless(Gate::check('viewScalar'), 403);
        }

        return View::make('scalar::reference', [
            'documentLanguage' => $this->documentLanguage(config('scalar.configuration.localization.locale')),
        ]);
    }

    private function documentLanguage(mixed $locale): string
    {
        if (! is_string($locale)) {
            return 'en';
        }

        $tag = str_replace('_', '-', trim($locale));
        $pattern = '/\A(?:[a-z]{2,3}(?:-[a-z]{3}){0,3}|[a-z]{4,8})(?:-[a-z]{4})?(?:-(?:[a-z]{2}|[0-9]{3}))?((?:-(?:[a-z0-9]{5,8}|[0-9][a-z0-9]{3}))*)((?:-[0-9a-wy-z](?:-[a-z0-9]{2,8})+)*)(?:-x(?:-[a-z0-9]{1,8})+)?\z/i';

        if (preg_match($pattern, strtolower($tag), $parts) === 1) {
            $variants = explode('-', $parts[1]);
            preg_match_all('/-[0-9a-wy-z]-/', $parts[2], $extensions);
            if ($variants === array_unique($variants) && $extensions[0] === array_unique($extensions[0])) {
                return $tag;
            }
        }

        // A malformed tag or a POSIX locale can still identify its base language.
        $baseLanguage = substr($tag, 0, strcspn($tag, '-.@'));

        return preg_match($pattern, $baseLanguage) === 1 ? $baseLanguage : 'en';
    }
}
