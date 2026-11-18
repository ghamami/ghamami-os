@extends('layouts.guest')

@section('title', __('ui.errors.page_title.'.$code))

@section('content')
    <div class="text-center">
        <p class="text-6xl font-bold text-indigo-600">{{ fa($code) }}</p>
        <h1 class="mt-4 text-lg font-semibold text-gray-900">{{ __('ui.errors.page_title.'.$code) }}</h1>
        <p class="mt-2 text-sm text-gray-500">{{ $message }}</p>
        <div class="mt-6">
            <x-button :href="url('/')">{{ __('ui.errors.back_home') }}</x-button>
        </div>
    </div>
@endsection
