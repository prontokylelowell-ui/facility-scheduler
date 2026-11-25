@extends('layouts.app')

@section('title', 'Access denied — Word of Life Camp')
@section('meta_description', 'You do not have permission to view this page.')

@section('content')
    @include('partials.error-page', [
        'code' => 'Error 403',
        'title' => 'You don’t have access to this area',
        'message' => 'This section is limited to administrators. If you believe this is a mistake, contact the camp reception.',
    ])
@endsection
