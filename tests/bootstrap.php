<?php

require __DIR__ . '/../vendor/autoload.php';
require __DIR__ . '/Support/Config.php';

\Illuminate\Support\Facades\Config::set('sms.providers.FarazSms', [
    'apiKey' => 'test-api-key',
    'lineNumber' => '3000505',
    'numberFormat' => 'english',
]);
