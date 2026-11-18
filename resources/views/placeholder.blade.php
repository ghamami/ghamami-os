@extends('layouts.app')

@section('title', __($titleKey))
@section('heading', __($titleKey))

@section('content')
    <x-card :padding="false">
        <x-empty-state
            icon="clipboard"
            :title="__('ui.placeholder.title', ['phase' => fa($phase)])"
            :description="__('ui.placeholder.description')"
        />
    </x-card>
@endsection
