<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Transaction;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class DashboardController extends Controller
{
    /**
     * Дашборд со списком транзакций и фильтрацией по дате и категории.
     *
     * По умолчанию показываются только транзакции текущего пользователя.
     * Если установлен флаг «Все пользователи» — транзакции всех пользователей.
     */
    public function index(Request $request): View
    {
		//Получение текущего пользователя
        $user = $request->user();

        $filters = $this->validatedFilters($request);

		//Для определения режима "Все пользователи"
        $allUsers = (bool) ($filters['all_users'] ?? false);
        $userId = $allUsers ? null : $user->id;

		//Для определения режима "Текущий месяц" (поля «Дата с»/«Дата по» при этом неактивны)
        $currentMonth = (bool) ($filters['current_month'] ?? false);

		//Получение категорий из БД.
		//TODO: Нужно модифицировать.
		//Если снята галочка "Все пользователи", то Нужно не просто забирать все категории текущего пользователя,
		//А забирать только те категории, id которых есть в таблице transactions
		//Тоже самое если галочка "Все пользователи" установлена. Нужно брать НЕ все категории всех пользователей,
		//А только те категории пользователей, которые есть в таблице transactions
		if ($userId) {
			$transactionsByUserId = response()->json([
				Transaction::query()
					->where('user_id', $userId)
					->get(['id', 'category_id'])
			]);
			$transactionsByUserIdArray = (array)$transactionsByUserId->getData(true);
			$transactionsByUserIdArray = array_shift($transactionsByUserIdArray);
			$categoryIdList = array_unique(array_column($transactionsByUserIdArray, 'category_id'));

			$categories = Category::query()
				->with('user')
				->when(
					! $allUsers,
					fn (Builder $query) => $query->where('categories.user_id', $user->id)->whereIn('id', $categoryIdList),
				)
				->orderBy('name')
				->get();
		}else{
			$transactionsByAllUsers = response()->json([
				Transaction::query()
					->get(['category_id'])
			]);
			$transactionsByAllUsersArray = (array)$transactionsByAllUsers->getData(true);
			$transactionsByAllUsersArray = array_shift($transactionsByAllUsersArray);
			$categoryIdList = array_unique(array_column($transactionsByAllUsersArray, 'category_id'));

			$categories = Category::query()
				->with('user')
				->whereIn('id', $categoryIdList)
				->orderBy('name')
				->get();
		}





        $transactions = $this->filteredQuery($userId, $filters)
            ->with('category')
            ->when($allUsers, fn (Builder $query) => $query->with('user'))
            ->orderByDesc('transactions.date')
            ->orderByDesc('transactions.id')
            ->paginate(15)
            ->withQueryString();

        $summary = $this->filteredQuery($userId, $filters)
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
            'allUsers' => $allUsers,
            'currentMonth' => $currentMonth,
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
            'all_users' => ['nullable', 'boolean'],
            'current_month' => ['nullable', 'boolean'],
        ]);

        $filters = array_filter(
            $filters,
            fn ($value) => $value !== null && $value !== '',
        );

        //Если установлен чекбокс «Текущий месяц», поля «Дата с»/«Дата по» деактивированы,
        //поэтому их значения игнорируются и период берётся текущим месяцем.
        if ((bool) ($filters['current_month'] ?? false)) {
            unset($filters['date_from'], $filters['date_to']);
        }

        if (isset($filters['date_from'], $filters['date_to'])
            && Carbon::parse($filters['date_from'])->gt(Carbon::parse($filters['date_to']))) {
            throw ValidationException::withMessages([
                'date_to' => 'Дата «по» не может быть раньше даты «с».',
            ]);
        }

        return $filters;
    }

    /**
     * Запрос транзакций с учётом фильтров.
     *
     * @param  int|null  $userId  null — транзакции всех пользователей.
     * @param  array<string, mixed>  $filters
     */
    private function filteredQuery(?int $userId, array $filters): Builder
    {
        return Transaction::query()
            ->when(
                $userId !== null,
                fn (Builder $query) => $query->where('transactions.user_id', $userId),
            )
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
            )
            ->when(
                $filters['current_month'] ?? null,
                function (Builder $query) {
                    $query
                        ->whereDate('transactions.date', '>=', Carbon::now()->startOfMonth()->toDateString())
                        ->whereDate('transactions.date', '<=', Carbon::now()->endOfMonth()->toDateString());
                },
            );
    }
}
