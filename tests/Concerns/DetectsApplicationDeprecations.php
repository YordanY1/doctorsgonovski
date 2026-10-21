<?php

namespace Tests\Concerns;

/**
 * Laravel swallows PHP deprecations (they only reach the "deprecations" log channel), so code that
 * will break on the next PHP release goes unnoticed. This helper records deprecations raised by
 * application code (app/, routes/, config/, resources/views) while ignoring vendor packages, whose
 * deprecations the application cannot fix and which differ between the 8.3 (prod) and 8.5 (dev) runtimes.
 */
trait DetectsApplicationDeprecations
{
    /**
     * @return list<string>
     */
    protected function collectApplicationDeprecations(callable $callback): array
    {
        $deprecations = [];

        $previousHandler = set_error_handler(
            function (int $level, string $message, string $file = '', int $line = 0) use (&$deprecations, &$previousHandler): bool {
                if (! in_array($level, [E_DEPRECATED, E_USER_DEPRECATED], true)) {
                    return $previousHandler !== null ? (bool) $previousHandler($level, $message, $file, $line) : false;
                }

                $origin = $this->resolveDeprecationOrigin($file);

                if (! $this->isVendorPath($origin)) {
                    $deprecations[] = "{$message} in {$origin}:{$line}";
                }

                return true;
            },
        );

        try {
            $callback();
        } finally {
            restore_error_handler();
        }

        return array_values(array_unique($deprecations));
    }

    /**
     * Compiled Blade views live in storage/framework/views; map them back to their source template.
     */
    private function resolveDeprecationOrigin(string $file): string
    {
        $normalizedFile = str_replace('\\', '/', $file);
        $compiledViewDirectory = str_replace('\\', '/', (string) config('view.compiled'));

        if ($compiledViewDirectory !== '' && str_starts_with($normalizedFile, $compiledViewDirectory) && is_file($file)) {
            if (preg_match('#/\*\*PATH (.+?) ENDPATH\*\*/#', (string) file_get_contents($file), $matches) === 1) {
                return str_replace('\\', '/', $matches[1]);
            }
        }

        return $normalizedFile;
    }

    private function isVendorPath(string $path): bool
    {
        return str_starts_with($path, str_replace('\\', '/', base_path('vendor')).'/');
    }
}
