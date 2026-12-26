<?php
/**
 * Created by PhpStorm.
 * User: nishtman
 * Date: 9/5/19
 * Time: 7:56 AM
 */

namespace Nishtman\Sms\Modules;

use GuzzleHttp\Exception\ClientException;
use Illuminate\Support\Facades\Config;
use GuzzleHttp\Client;

class FarazSms implements SmsInterface
{
    private $apiKey;
    private $lineNumber;
    private $numberFormat;
    private $client;

    /**
     * FarazSms constructor.
     */
    public function __construct()
    {
        $this->apiKey = Config::get('sms.providers.FarazSms.apiKey');
        $this->lineNumber = Config::get('sms.providers.FarazSms.lineNumber');
        $numberFormat = Config::get('sms.providers.FarazSms.numberFormat', 'english');
        $this->numberFormat = $numberFormat ? $numberFormat : 'english';
        $client = new Client([
            'base_uri' => 'https://api.farazsms.com',
            'timeout' => 10.0,
        ]);
        $this->client = $client;
    }

    /**
     * Replace the HTTP client. Used by tests with a mock handler.
     *
     * @param Client $client
     * @return $this
     */
    public function setClient(Client $client)
    {
        $this->client = $client;
        return $this;
    }

    public function send(array $to, array $text, bool $isFlash = false): array
    {
        $data = [
            'json' => [
                'text' => implode(',', $text),
                'recipients' => array_values($to),
                'line_number' => $this->lineNumber,
                'number_format' => $this->numberFormat,
            ],
            'headers' => $this->headers(),
        ];
        try {
            $result = $this->client->post('/ws/v1/sms/simple', $data);
            $result = json_decode($result->getBody(), true);
            return $this->mapSendResult($result);
        } catch (ClientException $exception) {
            return $this->mapException($exception);
        }
    }

    /**
     * Send a pattern / OTP message.
     *
     * @param string $recipient
     * @param string $code
     * @param array $attributes
     * @return array
     */
    public function sendPattern(string $recipient, string $code, array $attributes = []): array
    {
        $data = [
            'json' => [
                'code' => $code,
                'attributes' => $attributes,
                'recipient' => $recipient,
                'line_number' => $this->lineNumber,
                'number_format' => $this->numberFormat,
            ],
            'headers' => $this->headers(),
        ];
        try {
            $result = $this->client->post('/ws/v1/sms/pattern', $data);
            $result = json_decode($result->getBody(), true);
            return $this->mapSendResult($result);
        } catch (ClientException $exception) {
            return $this->mapException($exception);
        }
    }

    public function delivery(int $referenceId): array
    {
        $data = [
            'headers' => $this->headers(),
        ];
        try {
            $result = $this->client->get('/ws/v1/send_request/' . $referenceId . '/items', $data);
            $result = json_decode($result->getBody(), true);
            $statuses = [];
            if (isset($result['status']) && $result['status'] === 'success' && isset($result['data']['data']) && is_array($result['data']['data'])) {
                foreach ($result['data']['data'] as $item) {
                    if (isset($item['status_text']) && $item['status_text'] !== '') {
                        $statuses[] = $item['status_text'];
                    } elseif (isset($item['status'])) {
                        $statuses[] = $item['status'];
                    }
                }
            }
            if (!empty($statuses)) {
                return $statuses;
            }

            $detail = $this->client->get('/ws/v1/send_request/' . $referenceId, $data);
            $detail = json_decode($detail->getBody(), true);
            if (isset($detail['data']['sendRequest']['status'])) {
                return [$detail['data']['sendRequest']['status']];
            }
            return [0];
        } catch (ClientException $exception) {
            return [
                'status' => $exception->getCode(),
                'message' => $exception->getMessage(),
            ];
        }
    }

    public function getCredits(): int
    {
        $data = [
            'headers' => $this->headers(),
        ];
        try {
            $result = $this->client->get('/ws/v1/account/balance', $data);
            $result = json_decode($result->getBody(), true);
            if (isset($result['status']) && $result['status'] === 'success' && isset($result['data']['balanceAmount'])) {
                return (int) $result['data']['balanceAmount'];
            }
            return 0;
        } catch (ClientException $exception) {
            return 0;
        }
    }

    public function message(int $status): string
    {
        $data = [
            0 => 'ارسال پیام با خطا مواجه شد.',
            401 => 'کلید وب سرویس معتبر نمی باشد.',
            1000 => 'پیام با موفقیت ارسال شد.',
        ];
        return isset($data[$status]) ? $data[$status] : '';
    }

    /**
     * @return array
     */
    private function headers(): array
    {
        return [
            'Api-Key' => $this->apiKey,
            'Content-Type' => 'application/json',
            'Accept' => 'application/json',
        ];
    }

    /**
     * @param array|null $result
     * @return array
     */
    private function mapSendResult($result): array
    {
        $status = 0;
        $referenceId = null;
        $message = $this->message(0);
        if (is_array($result) && isset($result['status']) && $result['status'] === 'success') {
            $status = 1000;
            $message = $this->message(1000);
            if (isset($result['data']['id'])) {
                $referenceId = $result['data']['id'];
            }
        } elseif (is_array($result) && isset($result['message']) && $result['message'] !== '' && $result['message'] !== null) {
            $message = $result['message'];
        }
        return [
            'status' => $status,
            'message' => $message,
            'referenceId' => $referenceId,
        ];
    }

    /**
     * @param ClientException $exception
     * @return array
     */
    private function mapException(ClientException $exception): array
    {
        $message = $exception->getMessage();
        $response = $exception->getResponse();
        if ($response) {
            $decoded = json_decode($response->getBody(), true);
            if (is_array($decoded) && isset($decoded['message']) && $decoded['message'] !== '' && $decoded['message'] !== null) {
                $message = $decoded['message'];
            }
        }
        return [
            'status' => $exception->getCode(),
            'message' => $message,
        ];
    }
}
