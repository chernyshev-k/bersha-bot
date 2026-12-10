<?php

return [
    'enabled' => env('APP_ENV', 'production') === 'local' && env('BOOST_ENABLED', true),
];
