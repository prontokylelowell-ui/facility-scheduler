<?php

return [

    'charset' => 'UTF-8',

    'http' => [
        'max_file_size' => '2048M',
    ],

    'middleware' => [
        'api' => [
            \Illuminate\Routing\Middleware\SubstituteBindings::class,
        ],
    ],

];
