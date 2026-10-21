<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\File;
use ParseError;
use Symfony\Component\Finder\SplFileInfo;
use Tests\TestCase;

/**
 * Compiles every application Blade template with the installed Blade compiler and asserts that the
 * generated PHP parses. This catches new framework/package directives that collide with literal
 * "@word" text in templates (e.g. "@context" in JSON-LD) even for views no route test renders,
 * such as e-mail templates and Filament page views.
 */
class BladeTemplatesCompileTest extends TestCase
{
    public function test_every_application_blade_template_compiles_to_valid_php(): void
    {
        $templates = collect(File::allFiles(resource_path('views')))
            ->filter(fn (SplFileInfo $file): bool => str_ends_with($file->getFilename(), '.blade.php'));

        $this->assertNotEmpty($templates, 'No Blade templates were found.');

        $failures = [];

        foreach ($templates as $template) {
            $compiled = Blade::compileString($template->getContents());

            try {
                token_get_all($compiled, TOKEN_PARSE);
            } catch (ParseError $error) {
                $failures[] = "{$template->getRelativePathname()}: {$error->getMessage()} (compiled line {$error->getLine()})";
            }
        }

        $this->assertSame([], $failures, "Blade templates compile to invalid PHP:\n".implode("\n", $failures));
    }
}
