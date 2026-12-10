<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                {{ __('Транзакции') }}
            </h2>

            <span class="text-sm text-gray-500">
                Найдено: <span class="font-semibold text-gray-700">{{ $transactions->total() }}</span>
            </span>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">

            {{-- Итоги по отфильтрованным транзакциям --}}
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
                <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg p-5">
                    <p class="text-sm font-medium text-gray-500">Доходы</p>
                    <p class="mt-2 text-2xl font-semibold text-emerald-600">
                        +{{ number_format($income, 2, ',', ' ') }}
                    </p>
                </div>

                <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg p-5">
                    <p class="text-sm font-medium text-gray-500">Расходы</p>
                    <p class="mt-2 text-2xl font-semibold text-rose-600">
                        −{{ number_format($expense, 2, ',', ' ') }}
                    </p>
                </div>

                <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg p-5">
                    <p class="text-sm font-medium text-gray-500">Баланс</p>
                    <p class="mt-2 text-2xl font-semibold {{ $balance >= 0 ? 'text-gray-900' : 'text-rose-600' }}">
                        {{ $balance >= 0 ? '+' : '−' }}{{ number_format(abs($balance), 2, ',', ' ') }}
                    </p>
                </div>
            </div>

            {{-- Фильтры --}}
            <form method="GET" action="{{ route('dashboard') }}"
                  x-data="{ currentMonth: @js($currentMonth) }"
                  class="bg-white overflow-hidden shadow-sm sm:rounded-lg p-5">
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
                    <div>
                        <label for="date_from" class="block text-sm font-medium text-gray-700">Дата с</label>
                        <input type="date" name="date_from" id="date_from"
                               value="{{ $filters['date_from'] ?? '' }}"
                               :disabled="currentMonth"
                               :class="{ 'bg-gray-100 text-gray-400 cursor-not-allowed': currentMonth }"
                               @disabled($currentMonth)
                               class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm">
                    </div>

                    <div>
                        <label for="date_to" class="block text-sm font-medium text-gray-700">Дата по</label>
                        <input type="date" name="date_to" id="date_to"
                               value="{{ $filters['date_to'] ?? '' }}"
                               :disabled="currentMonth"
                               :class="{ 'bg-gray-100 text-gray-400 cursor-not-allowed': currentMonth }"
                               @disabled($currentMonth)
                               class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm">
                        @error('date_to')
                            <p class="mt-1 text-sm text-rose-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="category_id" class="block text-sm font-medium text-gray-700">Категория</label>
                        <select name="category_id" id="category_id"
                                class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm">
                            <option value="">Все категории</option>
                            @foreach ($categories as $category)
                                <option value="{{ $category->id }}"
                                        @selected((string) ($filters['category_id'] ?? '') === (string) $category->id)>
                                    {{ $category->name }} ({{ $category->type === 'income' ? 'доход' : 'расход' }}){{ $allUsers ? ' — '.($category->user?->name ?? 'без пользователя') : '' }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="flex items-end gap-2">
                        <button type="submit"
                                class="inline-flex items-center px-4 py-2 bg-gray-800 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-gray-700 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2 transition ease-in-out duration-150">
                            Применить
                        </button>

                        @if ($filters !== [])
                            <a href="{{ route('dashboard') }}"
                               class="inline-flex items-center px-4 py-2 bg-white border border-gray-300 rounded-md font-semibold text-xs text-gray-700 uppercase tracking-widest shadow-sm hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2 transition ease-in-out duration-150">
                                Сбросить
                            </a>
                        @endif
                    </div>
                </div>

                <div class="mt-4 flex flex-wrap items-center gap-3 border-t border-gray-100 pt-4">
                    <label for="current_month" class="inline-flex items-center gap-2 text-sm font-medium text-gray-700">
                        <input type="checkbox" name="current_month" id="current_month" value="1"
                               x-model="currentMonth"
                               @checked($currentMonth)
                               class="rounded border-gray-300 text-indigo-600 shadow-sm focus:ring-indigo-500">
                        Текущий месяц
                    </label>

                    <label for="all_users" class="inline-flex items-center gap-2 text-sm font-medium text-gray-700">
                        <input type="checkbox" name="all_users" id="all_users" value="1"
                               @checked($allUsers)
                               class="rounded border-gray-300 text-indigo-600 shadow-sm focus:ring-indigo-500">
                        Все пользователи
                    </label>

                    @if ($allUsers)
                        <span class="inline-flex items-center rounded-full bg-amber-100 px-2.5 py-0.5 text-xs font-medium text-amber-800">
                            Показаны транзакции всех пользователей
                        </span>
                    @endif
                </div>
            </form>

            {{-- Таблица транзакций --}}
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200">
                        <thead class="bg-gray-50">
                            <tr>
                                <th scope="col" class="px-6 py-3 text-left text-xs font-medium uppercase tracking-wider text-gray-500">
                                    Дата
                                </th>
                                @if ($allUsers)
                                    <th scope="col" class="px-6 py-3 text-left text-xs font-medium uppercase tracking-wider text-gray-500">
                                        Пользователь
                                    </th>
                                @endif
                                <th scope="col" class="px-6 py-3 text-left text-xs font-medium uppercase tracking-wider text-gray-500">
                                    Категория
                                </th>
                                <th scope="col" class="px-6 py-3 text-left text-xs font-medium uppercase tracking-wider text-gray-500">
                                    Описание
                                </th>
                                <th scope="col" class="px-6 py-3 text-right text-xs font-medium uppercase tracking-wider text-gray-500">
                                    Сумма
                                </th>
                            </tr>
                        </thead>

                        <tbody class="divide-y divide-gray-100 bg-white">
                            @forelse ($transactions as $transaction)
                                @php
                                    $isIncome = $transaction->category?->type === 'income';
                                @endphp

                                <tr class="hover:bg-gray-50">
                                    <td class="whitespace-nowrap px-6 py-4 text-sm text-gray-900">
                                        {{ \Illuminate\Support\Carbon::parse($transaction->date)->format('d.m.Y') }}
                                    </td>

                                    @if ($allUsers)
                                        <td class="whitespace-nowrap px-6 py-4 text-sm text-gray-600">
                                            {{ $transaction->user?->name ?? '—' }}
                                        </td>
                                    @endif

                                    <td class="whitespace-nowrap px-6 py-4 text-sm">
                                        <span class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-medium {{ $isIncome ? 'bg-emerald-100 text-emerald-800' : 'bg-rose-100 text-rose-800' }}">
                                            {{ $transaction->category?->name ?? 'Без категории' }}
                                        </span>
                                    </td>

                                    <td class="px-6 py-4 text-sm text-gray-600">
                                        {{ $transaction->description ?: '—' }}
                                    </td>

                                    <td class="whitespace-nowrap px-6 py-4 text-right text-sm font-semibold {{ $isIncome ? 'text-emerald-600' : 'text-rose-600' }}">
                                        {{ $isIncome ? '+' : '−' }}{{ number_format((float) $transaction->amount, 2, ',', ' ') }}
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="{{ $allUsers ? 5 : 4 }}" class="px-6 py-12 text-center text-sm text-gray-500">
                                        Транзакций не найдено.
                                        @if ($filters !== [])
                                            <a href="{{ route('dashboard') }}" class="text-indigo-600 hover:text-indigo-800 underline">
                                                Сбросить фильтры
                                            </a>
                                        @endif
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                @if ($transactions->hasPages())
                    <div class="border-t border-gray-200 px-6 py-4">
                        {{ $transactions->links() }}
                    </div>
                @endif
            </div>
        </div>
    </div>
</x-app-layout>
