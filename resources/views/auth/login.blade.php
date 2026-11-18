@extends('layouts.guest')

@section('title', __('ui.login.title'))

@section('content')
    <div class="mb-8 text-center">
        <span class="mx-auto grid h-14 w-14 place-items-center rounded-2xl bg-indigo-600 text-white shadow-float">
            <x-icon name="phone" class="h-7 w-7" />
        </span>
        <h1 class="mt-4 text-2xl font-bold text-gray-900">{{ __('ui.app_name') }}</h1>
        <p class="mt-1 text-sm text-gray-500">{{ __('ui.tagline') }}</p>
    </div>

    <x-card>
        <h2 class="text-base font-semibold text-gray-900">{{ __('ui.login.title') }}</h2>
        <p class="mt-1 text-sm text-gray-500">{{ __('ui.login.subtitle') }}</p>

        <form method="POST" action="{{ route('login.store') }}" class="mt-6 space-y-4" x-data="{ submitting: false }" x-on:submit="submitting = true">
            @csrf

            <div>
                <label for="username" class="label">{{ __('ui.login.username') }}</label>
                <input
                    id="username" name="username" type="text" value="{{ old('username') }}"
                    class="input input-ltr @error('username') input-error @enderror"
                    autocomplete="username" autocapitalize="none" autofocus required
                    x-digits
                >
                @error('username')
                    <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="password" class="label">{{ __('ui.login.password') }}</label>
                <input
                    id="password" name="password" type="password"
                    class="input input-ltr @error('password') input-error @enderror"
                    autocomplete="current-password" required
                >
                @error('password')
                    <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <label class="flex cursor-pointer items-center gap-2 text-sm text-gray-600">
                <input type="checkbox" name="remember" value="1" class="h-4 w-4 rounded border-gray-300 text-indigo-600 focus:ring-indigo-200">
                {{ __('ui.login.remember') }}
            </label>

            <x-button type="submit" class="w-full" size="lg" loading="submitting">
                <span x-show="!submitting">{{ __('ui.actions.login') }}</span>
                <span x-show="submitting" x-cloak>{{ __('ui.login.submitting') }}</span>
            </x-button>
        </form>
    </x-card>
@endsection
