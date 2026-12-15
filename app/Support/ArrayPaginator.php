<?php

namespace App\Support;

use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;

/**
 * Pages of a list computed in memory (the analytics tabs), with links that keep the filters of the request.
 */
final class ArrayPaginator
{
    /**
     * @template TItem
     *
     * @param  list<TItem>  $items
     * @return LengthAwarePaginator<int, TItem>
     */
    public static function paginate(array $items, int $perPage, Request $request): LengthAwarePaginator
    {
        $lastPage = max(1, (int) ceil(count($items) / $perPage));
        $page = min(max(1, $request->integer('page', 1)), $lastPage);

        return new LengthAwarePaginator(
            array_slice($items, ($page - 1) * $perPage, $perPage),
            count($items),
            $perPage,
            $page,
            ['path' => $request->url(), 'query' => $request->query()],
        );
    }
}
