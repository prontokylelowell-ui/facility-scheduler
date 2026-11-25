@extends('layouts.app')

@section('title', 'Page not found — Word of Life Camp')
@section('meta_description', 'The page you were looking for could not be found.')

@section('content')
    @include('partials.error-page', [
        'code' => 'Error 404',
        'title' => 'We couldn’t find that page',
        'message' => 'The link may be broken, or the facility may no longer be listed. Try browsing our available spaces instead.',
    ])
@endsection
