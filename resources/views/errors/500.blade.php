@extends('layouts.app')

@section('title', 'Server error — Word of Life Camp')
@section('meta_description', 'Something went wrong on our side.')

@section('content')
    @include('partials.error-page', [
        'code' => 'Error 500',
        'title' => 'Something went wrong on our side',
        'message' => 'We hit an unexpected problem while preparing this page. Please try again in a moment.',
    ])
@endsection
