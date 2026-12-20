<?php

namespace App\Http\Controllers;

use App\Models\Auction;
use App\Models\AuctionImage;
use App\Models\Category;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class SearchController extends Controller
{
    // Quantos leilões aparecem em cada página.
    private const AUCTIONS_PER_PAGE = 12;

    private const SORT_OPTIONS = [
        'relevance' => 'Relevance',
        'price_asc' => 'Price: low to high',
        'price_desc' => 'Price: high to low',
        'ending_soon' => 'Ending soon',
        'newest' => 'Newest',
    ];

    public function index(Request $request): View
    {
        // Aqui o q é opcional; as regras dos filtros estão em rules()
        $validated = $request->validate($this->rules($request, 'nullable'));

        // ' exemplo ' = 'exemplo'; tira os espaços
        $q = trim($validated['q'] ?? '');
        // exact=1 → pesquisa exata (US03); sem exact → full-text (US05)
        $exact = $request->boolean('exact');

        $filters = $this->filters($validated);

        $auctions = $this->search($q, $exact, $filters)
            // Traz só 12 leilões, mas também conta quantos há no total
            ->paginate(self::AUCTIONS_PER_PAGE)
            ->withQueryString();

        return view('pages.search', [
            'auctions' => $auctions,
            'q' => $q,
            'exact' => $exact,
            'filters' => $filters,
            'sortOptions' => self::SORT_OPTIONS,
            'categories' => Category::whereNull('id_parent')->with('children')->orderBy('name')->get(),
        ]);
    }

    //R402: os mesmos resultados em JSON, para o AJAX ir buscar enquanto se escreve.
    public function api(Request $request): JsonResponse
    {
        // Se faltar o q, o validate() responde 422 em JSON (message + errors).
        $validated = $request->validate($this->rules($request, 'required'));

        $auctions = $this->search(trim($validated['q']), $request->boolean('exact'), $this->filters($validated))
            ->paginate(self::AUCTIONS_PER_PAGE);

        //campos definidos no AuctionSummary do A7
        return response()->json([
            'total' => $auctions->total(),
            'page' => $auctions->currentPage(),
            'per_page' => $auctions->perPage(),
            'auctions' => $auctions->getCollection()->map(fn(Auction $auction) => [
                'id' => $auction->id,
                'title' => $auction->title,
                'current_price' => $auction->displayPrice(),
                //converte de datetime para texto, JSON não tem tipo de data
                'end_date' => $auction->end_date?->toIso8601String(),
                'category' => $auction->category?->name,
                'image' => $auction->cover_image,
                'bid_count' => $auction->bids_count,
            ])->values(),
        ]);
    }

    // R403 (US08): auctions of a category and its subcategories
    public function category(Request $request, Category $category): View
    {
        $validated = $request->validate($this->rules($request, 'nullable'));

        $filters = $this->filters($validated);
        $filters['category'] = $category->id;

        $auctions = $this->search('', false, $filters)
            ->paginate(self::AUCTIONS_PER_PAGE)
            ->withQueryString();

        return view('pages.category', [
            'category' => $category->load('parent', 'children'),
            'auctions' => $auctions,
            'filters' => $filters,
            'sortOptions' => self::SORT_OPTIONS,
        ]);
    }

    private function rules(Request $request, string $qRule): array
    {
        return [
            'q' => [$qRule, 'string', 'max:100'],
            'exact' => ['nullable', 'boolean'],
            'category' => ['nullable', 'integer', 'exists:category,id'],
            'min_price' => ['nullable', 'integer', 'min:0'],
            'max_price' => ['nullable', 'integer', 'min:0', Rule::when($request->filled('min_price'), 'gte:min_price')],
            'condition' => ['nullable', 'in:New,Used'],
            'status' => ['nullable', 'in:Active,Closed'],
            'seller' => ['nullable', 'string', 'max:100'],
            'sort' => ['nullable', Rule::in(array_keys(self::SORT_OPTIONS))],
            'page' => ['nullable', 'integer', 'min:1'],
        ];
    }

    private function filters(array $validated): array
    {
        return [
            'category' => $validated['category'] ?? null,
            'min_price' => $validated['min_price'] ?? null,
            'max_price' => $validated['max_price'] ?? null,
            'condition' => $validated['condition'] ?? null,
            'status' => $validated['status'] ?? 'Active',
            'seller' => $validated['seller'] ?? null,
            'sort' => $validated['sort'] ?? null,
        ];
    }

    // Monta a query dos leilões (Active por omissão): junta a categoria, conta os lances e vai buscar a primeira imagem.
    // Se houver texto, filtra pelo título exato (US03) ou por full-text (US05).
    private function search(string $q, bool $exact, array $filters): Builder
    {
        $query = Auction::query()
            ->select('auction.*')
            ->where('status', $filters['status'])
            ->with('category')
            ->withCount('bids')                      // cria $auction->bids_count
            ->addSelect([
                'cover_image' => AuctionImage::select('path')
                    ->whereColumn('id_auction', 'auction.id')
                    ->orderBy('id')
                    ->limit(1)
            ]);                   // cria $auction->cover_image

        $this->applyFilters($query, $filters);

        $tsquery = null;

        // US03
        if ($q !== '' && $exact) {
            $query->whereRaw('lower(title) = lower(?)', [$q]);
        }

        // US05
        if ($q !== '' && !$exact) {
            $tsquery = $this->prefixTsquery($q);

            if ($tsquery === null) {
                return $query->whereRaw('false');
            }

            $query->whereRaw("tsvectors @@ to_tsquery('english', ?)", [$tsquery]);
        }

        return $this->applySort($query, $filters['sort'], $tsquery);
    }

    // US07: sem sort escolhido, a pesquisa full-text ordena por relevância e o resto pelo fim mais próximo.
    // A relevância vem do ts_rank, e no tsvectors o título pesa mais do que a descrição.
    // O id no fim desempata, para a paginação não repetir nem saltar leilões.
    private function applySort(Builder $query, ?string $sort, ?string $tsquery): Builder
    {
        $sort ??= $tsquery !== null ? 'relevance' : 'ending_soon';

        match ($sort) {
            'relevance' => $tsquery === null
                ? $query->orderBy('end_date')
                : $query->orderByRaw("ts_rank(tsvectors, to_tsquery('english', ?)) DESC", [$tsquery])->orderBy('end_date'),
            'price_asc' => $query->orderByRaw('COALESCE(current_price, starting_price)')->orderBy('end_date'),
            'price_desc' => $query->orderByRaw('COALESCE(current_price, starting_price) DESC')->orderBy('end_date'),
            'newest' => $query->orderByDesc('start_date'),
            default => $query->orderBy('end_date'),
        };

        return $query->orderBy('auction.id');
    }

    // US06: a categoria inclui as subcategorias; o preço é o atual ou, sem lances, o inicial
    private function applyFilters(Builder $query, array $filters): void
    {
        if ($filters['category'] !== null) {
            $query->whereIn('id_category', Category::select('id')
                ->where('id', $filters['category'])
                ->orWhere('id_parent', $filters['category']));
        }

        if ($filters['min_price'] !== null) {
            $query->whereRaw('COALESCE(current_price, starting_price) >= ?', [$filters['min_price']]);
        }

        if ($filters['max_price'] !== null) {
            $query->whereRaw('COALESCE(current_price, starting_price) <= ?', [$filters['max_price']]);
        }

        if ($filters['condition'] !== null) {
            $query->where('item_condition', $filters['condition']);
        }

        // US58: o vendedor é o dono do leilão; contas apagadas ficam de fora
        if ($filters['seller'] !== null) {
            $query->whereHas('owner', function (Builder $owner) use ($filters) {
                $owner->where('is_deleted', false)
                    ->where('name', 'ILIKE', '%' . addcslashes($filters['seller'], '%_\\') . '%');
            });
        }
    }

    // 'nikon camera!' = 'nikon:* & camera:*'; tira os símbolos e cada palavra conta como início de palavra
    private function prefixTsquery(string $q): ?string
    {
        // Separa a string em palavras; o L separa caracteres com acento e o N separa números
        preg_match_all('/[\p{L}\p{N}]+/u', $q, $matches);

        if (empty($matches[0])) {
            return null;
        }

        //array_map junta :* a cada palavra; implode adiciona & entre elas
        return implode(' & ', array_map(fn($word) => $word . ':*', $matches[0]));
    }
}

