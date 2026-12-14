<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Film;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class FilmController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $filters = $request->validate([
            'page' => ['sometimes', 'integer', 'min:1'],
            'size' => ['sometimes', 'integer', 'min:1'],
            'sortBy' => ['sometimes', 'string', 'in:name,year,rating'],
            'sortDir' => ['sometimes', 'string', 'in:asc,desc'],
            'category' => ['sometimes', 'integer', 'min:0'],
            'country' => ['sometimes', 'integer', 'min:0'],
            'search' => ['nullable', 'string'],
        ]);

        $page = (int) ($filters['page'] ?? 1);
        $requestedSize = (int) ($filters['size'] ?? 10);
        $sortDir = $filters['sortDir'] ?? 'asc';

        $query = $this->catalogQuery();

        if (($categoryId = (int) ($filters['category'] ?? 0)) > 0) {
            $query->whereHas('categories', fn ($q) => $q->where('categories.id', $categoryId));
        }

        if (($countryId = (int) ($filters['country'] ?? 0)) > 0) {
            $query->where('country_id', $countryId);
        }

        if (isset($filters['search'])) {
            $search = strtr($filters['search'], ['!' => '!!', '%' => '!%', '_' => '!_']);
            $query->whereRaw("name LIKE ? ESCAPE '!'", ['%'.$search.'%']);
        }

        match ($filters['sortBy'] ?? 'name') {
            'year' => $query->orderBy('year_of_issue', $sortDir),
            'rating' => $query->orderBy('api_rating_avg', $sortDir),
            default => $query->orderBy('name', $sortDir),
        };

        $total = (clone $query)->count();
        $lastPage = intdiv(max(0, $total - 1), $requestedSize) + 1;
        $films = $page <= $lastPage
            ? $query->orderBy('id')->forPage($page, $requestedSize)->get()
            : collect();

        return response()->json([
            'page' => $page,
            'size' => $films->count(),
            'total' => $total,
            'films' => $films->map(fn (Film $film) => $this->formatFilm($film))->values(),
        ], 200);
    }

    public function show(int $id): JsonResponse
    {
        $film = $this->catalogQuery()->find($id);

        if (! $film) {
            return response()->json(['message' => 'Film not found'], 404);
        }

        return response()->json($this->formatFilm($film), 200);
    }

    private function catalogQuery(): Builder
    {
        return Film::with(['country', 'categories'])
            ->withAvg('ratings as api_rating_avg', DB::raw('CASE WHEN ratings.ball < 2 THEN 1.0 ELSE ratings.ball / 2.0 END'))
            ->withCount('reviews');
    }

    private function formatFilm(Film $film): array
    {
        return [
            'id' => $film->id,
            'name' => $film->name,
            'duration' => (int) $film->duration,
            'year_of_issue' => (int) $film->year_of_issue,
            'age' => (int) $film->age,
            'link_img' => $film->link_img,
            'link_kinopoisk' => $film->link_kinopoisk,
            'link_video' => $film->link_video,
            'created_at' => $film->created_at
                ? Carbon::parse($film->created_at)->utc()->format('Y-m-d\TH:i:s.000\Z')
                : null,
            'country' => $film->country ? [
                'id' => $film->country->id,
                'name' => $film->country->name,
            ] : null,
            'categories' => $film->categories->sortBy('id')->map(fn ($cat) => [
                'id' => $cat->id,
                'name' => $cat->name,
            ])->values(),
            'ratingAvg' => $film->api_rating_avg !== null ? round((float) $film->api_rating_avg, 2) : 0,
            'reviewCount' => (int) ($film->reviews_count ?? 0),
        ];
    }
}
