<?php

namespace App\Models;

use Database\Factories\CategoryFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Http\Request;
use Illuminate\Notifications\Notifiable;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Schema;
use App\Http\Requests\StoreCategoryRequest;

#[Fillable(['name','type'])]
class Category extends Model
{

	use HasFactory, Notifiable;
	/**
	 * Связь: Категория принадлежит пользователю
	 */
	public function user(): BelongsTo
	{
		return $this->belongsTo(User::class, 'user_id', 'id');
	}

	/**
	 * Связь: у категории много транзакций.
	 */
	public function transaction(): HasMany
	{
		return $this->hasMany(Transaction::class, 'id','id');
	}

	public static function add(StoreCategoryRequest $request)
	{
		$columns = Schema::getColumnListing('categories');
		$keyToDelete = ['id','created_at','updated_at'];

		foreach ($keyToDelete as $key) {
			$index = array_search($key, $columns);
			if ($index !== false) {
				unset($columns[$index]);
			}
		}

		$items = $request->input('items');
		$dataToAdd = [];
		foreach($items as $item){
			foreach ($columns as $column) {
				$itemToAdd[$column] = $item[$column];
			}
			$dataToAdd[] = $itemToAdd;
		}

		$result = Category::insert($dataToAdd);
		return $result;
	}

	/**Список категорий текущего пользователя
	 * @return void
	 */
	public static function index(string $userId): JsonResponse
	{
		//Все категории из таблицы категорий. Без фильтрации
		$allCategories = Category::query()->get();

		//Категории по конкретному пользователю
		$categoriesByUserId = Category::query()
			->where('user_id', $userId)
			->get()
		;

		//Категории с пользователями. Извлекаются данные ещё и по пользователям
		$categoriesWithUsers = Category::query()
			->with('user')
			->get()
		;
		$categoriesWithUsersJson = response()->json([$categoriesWithUsers]);

		$categoriesByUserIdWithUsers = Category::query()
			->with('user')
			->where('user_id', $userId)
			->get()
		;

		$categoriesByUserIdWithUsersJson = response()->json(['result' => $categoriesByUserIdWithUsers]);


		//Получаем все транзакции
		$allTransactions = Transaction::query()->get();

		//Получаем транзакции по ID пользователя
		$transactionsByUserId = response()->json([Transaction::query()
			->where('user_id', $userId)
			->get(['id','category_id'])]);

		$transactionsByUserIdArray = (array) $transactionsByUserId->getData(true);
		$transactionsByUserIdArray = array_shift($transactionsByUserIdArray);
		$categoryIdList = array_unique(array_column($transactionsByUserIdArray,'category_id'));


		//Теперь надо получить только те категории, которые есть в таблице transactions
		$categories = response()->json(Category::query()
			->with('user')
			->where('user_id', $userId)
			->whereIn('id', $categoryIdList)
			->orderBy('name')
			->get())
		;


		return response()->json([
			'result' => Category::query()
				->where('user_id', $userId)
				->get(),
		]);

	}

	public static function updateCategory(StoreCategoryRequest $request): bool
	{
		return true;
	}
}
