<?php

namespace App\Http\Controllers;

use App\Models\Transaction;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class DashboardController extends Controller
{
    /**
     * Дашборд со списком транзакций текущего пользователя
     * и фильтрацией по дате и категории.
     */
    public function index(Request $request): View
    {
        $user = $request->user();

        $filters = $this->validatedFilters($request);

        $categories = $user->category()
            ->orderBy('name')
            ->get();

        $transactions = $this->filteredQuery($user->id, $filters)
            ->with('category')
            ->orderByDesc('transactions.date')
            ->orderByDesc('transactions.id')
            ->paginate(15)
            ->withQueryString();

        $summary = $this->filteredQuery($user->id, $filters)
            ->join('categories', 'categories.id', '=', 'transactions.category_id')
            ->selectRaw("COALESCE(SUM(CASE WHEN categories.type = 'income' THEN transactions.amount ELSE 0 END), 0) as income")
            ->selectRaw("COALESCE(SUM(CASE WHEN categories.type = 'expense' THEN transactions.amount ELSE 0 END), 0) as expense")
            ->first();

        $income = (float) ($summary->income ?? 0);
        $expense = (float) ($summary->expense ?? 0);

        return view('dashboard', [
            'transactions' => $transactions,
            'categories' => $categories,
            'filters' => $filters,
            'income' => $income,
            'expense' => $expense,
            'balance' => $income - $expense,
        ]);
    }

    /**
     * Валидация фильтров из строки запроса.
     *
     * @return array<string, mixed>
     */
    private function validatedFilters(Request $request): array
    {
        $filters = $request->validate([
            'date_from' => ['nullable', 'date'],
            'date_to' => ['nullable', 'date'],
            'category_id' => ['nullable', 'integer'],
        ]);

        $filters = array_filter(
            $filters,
            fn ($value) => $value !== null && $value !== '',
        );

        if (isset($filters['date_from'], $filters['date_to'])
            && Carbon::parse($filters['date_from'])->gt(Carbon::parse($filters['date_to']))) {
            throw ValidationException::withMessages([
                'date_to' => 'Дата «по» не может быть раньше даты «с».',
            ]);
        }

        return $filters;
    }

    /**
     * Запрос транзакций пользователя с учётом фильтров.
     *
     * @param  array<string, mixed>  $filters
     */
    private function filteredQuery(int $userId, array $filters): Builder
    {
        return Transaction::query()
            ->where('transactions.user_id', $userId)
            ->when(
                $filters['date_from'] ?? null,
                fn (Builder $query, string $date) => $query->whereDate('transactions.date', '>=', $date),
            )
            ->when(
                $filters['date_to'] ?? null,
                fn (Builder $query, string $date) => $query->whereDate('transactions.date', '<=', $date),
            )
            ->when(
                $filters['category_id'] ?? null,
                fn (Builder $query, int|string $categoryId) => $query->where('transactions.category_id', $categoryId),
            );
    }
}
