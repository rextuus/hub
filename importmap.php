<?php

/**
 * Returns the importmap for this application.
 *
 * - "path" is a path inside the asset mapper system. Use the
 *     "debug:asset-map" command to see the full list of paths.
 *
 * - "entrypoint" (JavaScript only) set to true for any module that will
 *     be used as an "entrypoint" (and passed to the importmap() Twig function).
 *
 * The "importmap:require" command can be used to add new entries to this file.
 *
 * @return array<string, array{    // Import name as key, description of the imported file as value
 *     path: string,               // Logical, relative or absolute path to the file
 *     type?: 'js'|'css'|'json',   // Type of the file, defaults to 'js'
 *     entrypoint?: bool,          // Whether the file is an entrypoint, for 'js' only
 * }|array{
 *     version: string,            // Version of the remote package
 *     package_specifier?: string, // Remote "package-name/path" specifier, defaults to the import name
 *     type?: 'js'|'css'|'json',
 *     entrypoint?: bool,
 * }>
 */
return [
    'app' => ['path' => './assets/app.js', 'entrypoint' => true],
    '@hotwired/stimulus' => ['version' => '3.2.2'],
    '@symfony/stimulus-bundle' => ['path' => './vendor/symfony/stimulus-bundle/assets/dist/loader.js'],
    '@hotwired/turbo' => ['version' => '8.0.23'],
    '@symfony/ux-live-component' => ['path' => './vendor/symfony/ux-live-component/assets/dist/live_controller.js'],
    'bootstrap' => ['version' => '5.3.8'],
    '@popperjs/core' => ['version' => '2.11.8'],
    'bootstrap/dist/css/bootstrap.min.css' => ['version' => '5.3.8', 'type' => 'css'],
    'tom-select/dist/css/tom-select.default.min.css' => ['version' => '2.6.2', 'type' => 'css'],
    'tom-select/dist/css/tom-select.default.css' => ['version' => '2.6.2', 'type' => 'css'],
    'tom-select/dist/css/tom-select.bootstrap4.css' => ['version' => '2.6.2', 'type' => 'css'],
    'tom-select/dist/css/tom-select.bootstrap5.css' => ['version' => '2.6.2', 'type' => 'css'],
    'swiper' => ['version' => '14.2.0'],
    'tom-select' => ['version' => '2.6.2'],
    '@orchidjs/sifter' => ['version' => '1.1.0'],
    '@orchidjs/unicode-variants' => ['version' => '1.1.2'],
    'chart.js' => ['version' => '4.5.1'],
    '@kurkle/color' => ['version' => '0.3.4'],
    '@symfony/ux-chartjs' => ['version' => '2.36.2'],
    'katex' => ['path' => './assets/lib/katex/katex.mjs'],
    '@codemirror/state' => ['version' => '6.7.6'],
    '@codemirror/view' => ['version' => '6.44.2'],
    '@codemirror/commands' => ['version' => '6.11.2'],
    '@codemirror/language' => ['version' => '6.13.1'],
    '@codemirror/lang-yaml' => ['version' => '6.1.3'],
    '@codemirror/legacy-modes/mode/shell' => ['version' => '6.5.5'],
    '@codemirror/legacy-modes/mode/properties' => ['version' => '6.5.5'],
    '@codemirror/legacy-modes/mode/dockerfile' => ['version' => '6.5.5'],
    '@lezer/highlight' => ['version' => '1.2.5'],
    '@marijn/find-cluster-break' => ['version' => '1.0.4'],
    'style-mod' => ['version' => '4.1.4'],
    'w3c-keyname' => ['version' => '2.2.8'],
    'crelt' => ['version' => '1.0.7'],
    '@lezer/common' => ['version' => '1.5.3'],
    '@codemirror/streamparser' => ['version' => '6.0.0'],
    '@lezer/yaml' => ['version' => '1.0.4'],
    '@lezer/lr' => ['version' => '1.4.8'],
];
