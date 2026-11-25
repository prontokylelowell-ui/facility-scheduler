@extends('layouts.app')

@section('title', 'Session expired — Word of Life Camp')
@section('meta_description', 'Your session expired. Please try again.')

@section('content')
    @include('partials.error-page', [
        'code' => 'Error 419',
        'title' => 'Your session has expired',
        'message' => 'For your security we signed you out. Please refresh the page and submit your request again.',
    ])
@endsection
