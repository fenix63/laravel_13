<?php

namespace App\Http\Controllers;

use App\Http\Requests\UpdateCategoryRequest;
use App\Models\Category;
use App\Models\Transaction;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use App\Http\Requests\StoreCategoryRequest;
use Illuminate\View\View;

class CategoryController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(string $userid)
    {
		return Category::index($userid);
    }

	public function getCurrentUserCategories(Request $request): JsonResponse
	{
		return Category::index((string) $request->user()->id);
	}

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {

    }

    /**
	 * Создание записи в БД
     * Store a newly created resource in storage.
     */
    public function store(StoreCategoryRequest $request)
    {
		$recordId = Category::add($request);
		return response()->json(['result' => $recordId]);
    }

    /**
     * Display the specified resource.
     */
    public function show(string $id)
    {
        //
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(string $id)
    {
        //
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(UpdateCategoryRequest $request, Category $category)
    {
		// Сюда код доходит ТОЛЬКО если:
		// 1. authorize() вернул true (иначе 403)
		// 2. Валидация прошла (иначе редирект назад с ошибками)

		//$result = Category::updateCategory($request);
		$updateResult = $category->update($request->validated());
		return response()->json(['result' => $updateResult]);
    }

    /**
     * Remove the specified resource from storage.
     *
     * Категорию, к которой привязаны транзакции, удалять запрещено:
     * иначе операции останутся без категории. В этом случае возвращаем
     * 409 Conflict и количество связанных транзакций.
     */
    public function destroy(Request $request, string $id = '')
    {
        // POST /api/categories/delete/ присылает id в теле запроса,
        // DELETE /api/categories/{category} — в параметре маршрута.
        $id = $id !== '' ? $id : (string) $request->integer('id');

        $category = Category::find($id);

        if (! $category) {
            return response()->json(['message' => 'Категория не найдена'], 404);
        }

        $user = $request->user();

        if (! $user || $user->cannot('delete', $category)) {
            return response()->json(['message' => 'Нет прав на удаление этой категории'], 403);
        }

        // Связь Category::transaction() в модели настроена неверно,
        // поэтому считаем транзакции по внешнему ключу напрямую.
        $transactionsCount = Transaction::query()
            ->where('category_id', $category->id)
            ->count();

        if ($transactionsCount > 0) {
            return response()->json([
                'message' => "Нельзя удалить категорию: с ней связано транзакций — {$transactionsCount}. Сначала удалите или перенесите их.",
                'transactions_count' => $transactionsCount,
            ], 409);
        }

        $category->delete();

        return response()->json(['result' => true]);
    }
}
