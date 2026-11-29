<?php

/**
 * Regression guard: no wire:model (or wire:model.live etc.) binding in a Livewire
 * blade view may target a property that is marked #[Locked] in its component class.
 *
 * #[Locked] is for server-set IDs the user must never alter.  If a property is
 * user input (shown in a form select/input), it must NOT be locked — it should be
 * validated on the server instead.
 */
test('no wire:model binding targets a #[Locked] property of its component', function (): void {
    $violations = [];

    // ── 1. Build { FQCN => [locked property names] } from all Livewire PHP files ──

    $lockedByClass = [];

    $phpIterator = new RecursiveIteratorIterator(
        new RecursiveDirectoryIterator(app_path('Livewire'))
    );
    foreach ($phpIterator as $phpFile) {
        if (! $phpFile->isFile() || $phpFile->getExtension() !== 'php') {
            continue;
        }
        $src = file_get_contents($phpFile->getPathname());
        if (! str_contains($src, '#[Locked]')) {
            continue;
        }
        if (! preg_match('/^namespace\s+([^;]+)/m', $src, $nsM)) {
            continue;
        }
        if (! preg_match('/^class\s+(\w+)/m', $src, $clsM)) {
            continue;
        }
        $fqcn = trim($nsM[1]).'\\'.trim($clsM[1]);

        // Match "#[Locked]" followed (possibly with whitespace) by a public property declaration
        preg_match_all('/#\[Locked\]\s+public[^$]*\$(\w+)/s', $src, $propM);
        if (! empty($propM[1])) {
            $lockedByClass[$fqcn] = $propM[1];
        }
    }

    // ── 2. For each component with locked properties, find its blade view and ──
    //       any @include'd partials, then check wire:model targets.             ──

    foreach ($lockedByClass as $fqcn => $lockedProps) {
        // Derive the Livewire view name from the class name:
        //   App\Livewire\Foo\BarBaz  →  livewire/foo/bar-baz
        //   App\Livewire\Foo\Index   →  livewire/foo/index
        $classPath = str_replace('App\\Livewire\\', '', $fqcn);
        $viewRelPath = strtolower(
            preg_replace(
                '/(?<=[a-z])([A-Z])/',
                '-$1',
                str_replace('\\', '/', $classPath)
            )
        );
        $viewFile = resource_path("views/livewire/{$viewRelPath}.blade.php");

        if (! file_exists($viewFile)) {
            continue;
        }

        // Collect the main view + all @include'd partial files
        $filesToCheck = [$viewFile];
        $viewSrc = file_get_contents($viewFile);

        preg_match_all("/@include\(['\"]([^'\"]+)['\"]\)/", $viewSrc, $incM);
        foreach ($incM[1] as $dotPath) {
            $incFile = resource_path('views/'.str_replace('.', '/', $dotPath).'.blade.php');
            if (file_exists($incFile)) {
                $filesToCheck[] = $incFile;
            }
        }

        // Check every collected file for wire:model bindings on locked properties
        foreach ($filesToCheck as $checkFile) {
            $checkSrc = file_get_contents($checkFile);
            preg_match_all('/wire:model(?:\.[a-z.]+)*="([^"]+)"/', $checkSrc, $wmM);

            foreach ($wmM[1] as $binding) {
                // Strip array/dot notation: "items.0.quantity" → "items"
                $baseProp = explode('.', $binding)[0];

                if (in_array($baseProp, $lockedProps, strict: true)) {
                    $rel = str_replace(
                        resource_path('views/livewire').DIRECTORY_SEPARATOR,
                        '',
                        $checkFile
                    );
                    $violations[] = "{$rel}: wire:model=\"{$binding}\" is #[Locked] in {$fqcn}";
                }
            }
        }
    }

    expect($violations)->toBeEmpty(
        "Found wire:model bindings on #[Locked] properties:\n".implode("\n", $violations)
    );
});
