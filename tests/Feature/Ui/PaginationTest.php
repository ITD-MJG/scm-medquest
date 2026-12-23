<?php

use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Blade;

/** @return list<string> the page numbers and gaps between Previous and Next */
function pageNumbers(int $current, int $last): array
{
    $paginator = new LengthAwarePaginator(range(1, 10), $last * 10, 10, $current);
    $html = Blade::render('<x-table-pagination :paginator="$paginator" :per-page="10" />', compact('paginator'));
    preg_match('/<nav.*?<\/nav>/s', $html, $nav);

    return array_values(array_filter(
        preg_split('/\s+/', strip_tags($nav[0]), -1, PREG_SPLIT_NO_EMPTY),
        fn (string $word) => ! in_array($word, ['Previous', 'Next'], true),
    ));
}

it('shows five page numbers before fading', function (int $current, int $last, string $expected) {
    expect(implode(' ', pageNumbers($current, $last)))->toBe($expected);
})->with([
    'first page' => [1, 20, '1 2 3 4 5 … 20'],
    'third page' => [3, 20, '1 2 3 4 5 … 20'],
    'fourth page' => [4, 20, '1 2 3 4 5 6 … 20'],
    'middle' => [10, 20, '1 … 8 9 10 11 12 … 20'],
    'near the end' => [17, 20, '1 … 15 16 17 18 19 20'],
    'last page' => [20, 20, '1 … 16 17 18 19 20'],
    'few pages' => [1, 4, '1 2 3 4'],
    'one past five' => [1, 6, '1 2 3 4 5 6'],
    'two past five' => [1, 7, '1 2 3 4 5 … 7'],
]);
