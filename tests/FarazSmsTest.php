<?php

require __DIR__ . '/bootstrap.php';

use GuzzleHttp\Client;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Middleware;
use GuzzleHttp\Psr7\Response;
use Nishtman\Sms\Modules\FaraSms;
use Nishtman\Sms\Modules\FarazSms;
use Nishtman\Sms\Modules\SmsInterface;

$failures = 0;
$passed = 0;

function faraz_assert($condition, $message)
{
    global $failures, $passed;
    if ($condition) {
        $passed++;
        echo "PASS: {$message}\n";
        return;
    }
    $failures++;
    echo "FAIL: {$message}\n";
}

function faraz_client(array $responses, array &$history)
{
    $mock = new MockHandler($responses);
    $stack = HandlerStack::create($mock);
    $stack->push(Middleware::history($history));
    return new Client([
        'handler' => $stack,
        'base_uri' => 'https://api.farazsms.com',
        'http_errors' => true,
    ]);
}

function faraz_module(array $responses, array &$history)
{
    $module = new FarazSms();
    $module->setClient(faraz_client($responses, $history));
    return $module;
}

faraz_assert(class_exists(FarazSms::class), 'FarazSms module class exists');
faraz_assert(class_exists(FaraSms::class), 'FaraSms remains a separate module');
faraz_assert(is_subclass_of(FarazSms::class, SmsInterface::class), 'FarazSms implements SmsInterface');
faraz_assert(FarazSms::class !== FaraSms::class, 'FarazSms and FaraSms are different classes');

$config = include __DIR__ . '/../src/Config/sms.php';
faraz_assert(isset($config['providers']['FarazSms']['apiKey']), 'config contains FarazSms apiKey');
faraz_assert(isset($config['providers']['FarazSms']['lineNumber']), 'config contains FarazSms lineNumber');
faraz_assert(($config['providers']['FarazSms']['numberFormat'] ?? null) === 'english', 'config defaults FarazSms numberFormat to english');

$readme = file_get_contents(__DIR__ . '/../README.md');
faraz_assert(strpos($readme, 'https://farazsms.com') !== false, 'README documents https://farazsms.com');
faraz_assert(strpos($readme, 'https://docs.farazsms.com') !== false, 'README documents https://docs.farazsms.com');
faraz_assert(strpos($readme, 'https://api.farazsms.com') !== false, 'README documents https://api.farazsms.com');
faraz_assert(strpos($readme, 'FarazSms') !== false, 'README documents FarazSms provider name');

$history = [];
$module = faraz_module([
    new Response(200, ['Content-Type' => 'application/json'], json_encode([
        'status' => 'success',
        'message' => '',
        'data' => [
            'id' => 6976329,
            'type' => 'simple',
            'status' => 'in-queue',
            'metadata' => [],
            'schedule' => null,
        ],
    ])),
], $history);

$result = $module->send(['09120000000'], ['hello from faraz']);
faraz_assert($result['status'] === 1000, 'simple send maps success to status 1000');
faraz_assert($result['referenceId'] == 6976329, 'simple send returns send request id as referenceId');
faraz_assert(count($history) === 1, 'simple send issues one HTTP request');

$request = $history[0]['request'];
faraz_assert($request->getMethod() === 'POST', 'simple send uses POST');
faraz_assert((string) $request->getUri() === 'https://api.farazsms.com/ws/v1/sms/simple', 'simple send posts to /ws/v1/sms/simple');
faraz_assert($request->getHeaderLine('Api-Key') === 'test-api-key', 'simple send sends case-sensitive Api-Key header');
faraz_assert($request->getHeaderLine('Content-Type') === 'application/json', 'simple send sends Content-Type application/json');
faraz_assert($request->getHeaderLine('Accept') === 'application/json', 'simple send sends Accept application/json');

$body = json_decode((string) $request->getBody(), true);
faraz_assert(($body['text'] ?? null) === 'hello from faraz', 'simple send body includes text');
faraz_assert(($body['recipients'] ?? null) === ['09120000000'], 'simple send body includes recipients');
faraz_assert(($body['line_number'] ?? null) === '3000505', 'simple send body includes line_number');
faraz_assert(($body['number_format'] ?? null) === 'english', 'simple send body includes number_format english');

$history = [];
$module = faraz_module([
    new Response(200, ['Content-Type' => 'application/json'], json_encode([
        'status' => 'success',
        'message' => '',
        'data' => [
            'id' => 6976330,
            'type' => 'pattern',
            'status' => 'in-queue',
            'metadata' => [],
            'schedule' => null,
        ],
    ])),
], $history);

$result = $module->sendPattern('09120000000', 'pattern_code', ['var1' => 'value']);
faraz_assert($result['status'] === 1000, 'pattern send maps success to status 1000');
faraz_assert($result['referenceId'] == 6976330, 'pattern send returns send request id as referenceId');

$request = $history[0]['request'];
faraz_assert($request->getMethod() === 'POST', 'pattern send uses POST');
faraz_assert((string) $request->getUri() === 'https://api.farazsms.com/ws/v1/sms/pattern', 'pattern send posts to /ws/v1/sms/pattern');
faraz_assert($request->getHeaderLine('Api-Key') === 'test-api-key', 'pattern send sends case-sensitive Api-Key header');

$body = json_decode((string) $request->getBody(), true);
faraz_assert(($body['code'] ?? null) === 'pattern_code', 'pattern send body includes code');
faraz_assert(($body['attributes'] ?? null) === ['var1' => 'value'], 'pattern send body includes attributes');
faraz_assert(($body['recipient'] ?? null) === '09120000000', 'pattern send body includes recipient');
faraz_assert(($body['line_number'] ?? null) === '3000505', 'pattern send body includes line_number');
faraz_assert(($body['number_format'] ?? null) === 'english', 'pattern send body includes number_format english');

$history = [];
$module = faraz_module([
    new Response(200, ['Content-Type' => 'application/json'], json_encode([
        'status' => 'success',
        'message' => 'انجام شد',
        'data' => [
            'current_page' => 1,
            'per_page' => 20,
            'total' => 1,
            'last_page' => 1,
            'data' => [
                [
                    'id' => 11,
                    'request_id' => 6976329,
                    'destination' => '09120000000',
                    'text' => 'سلام',
                    'status' => 'delivered',
                    'status_text' => 'رسیده به گوشی',
                ],
            ],
        ],
    ])),
], $history);

$delivery = $module->delivery(6976329);
faraz_assert($delivery === ['رسیده به گوشی'], 'delivery returns recipient status text');
faraz_assert((string) $history[0]['request']->getUri() === 'https://api.farazsms.com/ws/v1/send_request/6976329/items', 'delivery requests send request items');
faraz_assert($history[0]['request']->getHeaderLine('Api-Key') === 'test-api-key', 'delivery sends Api-Key header');

$history = [];
$module = faraz_module([
    new Response(200, ['Content-Type' => 'application/json'], json_encode([
        'status' => 'success',
        'message' => null,
        'data' => [
            'balanceAmount' => 5000,
            'balanceCount' => 25,
            'details' => [
                ['count' => 25, 'rate' => 200, 'amount' => 5000],
            ],
        ],
    ])),
], $history);

faraz_assert($module->getCredits() === 5000, 'getCredits returns balanceAmount');
faraz_assert((string) $history[0]['request']->getUri() === 'https://api.farazsms.com/ws/v1/account/balance', 'getCredits requests account balance');

$history = [];
$module = faraz_module([
    new Response(401, ['Content-Type' => 'application/json'], json_encode([
        'status' => 'error',
        'data' => null,
        'message' => 'Unauthorized',
    ])),
], $history);

$result = $module->send(['09120000000'], ['hello']);
faraz_assert($result['status'] === 401, 'unauthorized simple send returns HTTP status');
faraz_assert($result['message'] === 'Unauthorized', 'unauthorized simple send returns API message');

faraz_assert($module->message(1000) === 'پیام با موفقیت ارسال شد.', 'message maps success code');
faraz_assert($module->message(0) === 'ارسال پیام با خطا مواجه شد.', 'message maps failure code');

$source = file_get_contents(__DIR__ . '/../src/Modules/FarazSms.php');
faraz_assert(strpos($source, 'https://api.farazsms.com') !== false, 'FarazSms uses https://api.farazsms.com');

echo "\n{$passed} passed, {$failures} failed\n";
exit($failures === 0 ? 0 : 1);
