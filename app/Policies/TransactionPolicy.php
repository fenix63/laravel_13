<?php

namespace App\Policies;

use App\Models\Transaction;
use App\Models\User;

class TransactionPolicy
{
    /**
     * Список транзакций всегда ограничен текущим пользователем.
     */
    public function viewAny(User $user): bool
    {
        return true;
    }

    /**
     * Просматривать транзакцию может только её владелец.
     */
    public function view(User $user, Transaction $transaction): bool
    {
        return $user->id === $transaction->user_id;
    }

    /**
     * Создавать транзакции может любой аутентифицированный пользователь.
     */
    public function create(User $user): bool
    {
        return true;
    }

    /**
     * Обновлять транзакцию может только её владелец.
     */
    public function update(User $user, Transaction $transaction): bool
    {
        return $user->id === $transaction->user_id;
    }

    /**
     * Удалять транзакцию может только её владелец.
     */
    public function delete(User $user, Transaction $transaction): bool
    {
        return $user->id === $transaction->user_id;
    }
}
