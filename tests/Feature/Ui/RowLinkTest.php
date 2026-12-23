<?php

use Illuminate\Support\Facades\File;

it('links every temperature list row to its view page', function (string $view, string $route) {
    $template = File::get(resource_path("views/livewire/{$view}.blade.php"));

    expect($template)->toMatch('/<tr wire:key="[^\n]+data-row-href="\{\{ route\(\''.preg_quote($route).'\'/');
})->with([
    ['temperature-humidities/index', 'app.temperature-humidities.show'],
    ['temperature-humidities/pending', 'app.temperature-humidities.show'],
    ['temperature-deviations/index', 'app.temperature-deviations.show'],
    ['temperature-deviations/pending', 'app.temperature-deviations.show'],
]);
