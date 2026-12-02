<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreTransactionRequest;
use App\Http\Requests\UpdateTransactionRequest;
use App\Models\Transaction;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class TransactionController extends Controller
{
    /**
     * Список транзакций текущего пользователя.
     */
    public function index(Request $request): JsonResponse
    {
        $transactions = $request->user()
            ->transaction()
            ->with('category')
            ->orderByDesc('date')
            ->orderByDesc('id')
            ->get();

        return response()->json(['result' => $transactions]);
    }

    /**
     * Создание транзакции текущего пользователя.
     */
    public function store(StoreTransactionRequest $request): JsonResponse
    {
        $transaction = $request->user()
            ->transaction()
            ->create($request->validated());

        return response()->json([
            'result' => $transaction->load('category'),
        ], 201);
    }

    /**
     * Просмотр конкретной транзакции.
     */
    public function show(Transaction $transaction): JsonResponse
    {
        Gate::authorize('view', $transaction);

        return response()->json([
            'result' => $transaction->load('category'),
        ]);
    }

    /**
     * Обновление транзакции.
     */
    public function update(UpdateTransactionRequest $request, Transaction $transaction): JsonResponse
    {
        $transaction->update($request->validated());

        return response()->json([
            'result' => $transaction->refresh()->load('category'),
        ]);
    }

    /**
     * Удаление транзакции.
     */
    public function destroy(Transaction $transaction): JsonResponse
    {
        Gate::authorize('delete', $transaction);

        $transaction->delete();

        return response()->json(['result' => true]);
    }
}
