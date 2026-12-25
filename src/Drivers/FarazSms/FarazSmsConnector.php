<?php

namespace Ahrom\AhromSms\App\Drivers\FarazSms;

use GuzzleHttp\Client;
use GuzzleHttp\Exception\GuzzleException;
use GuzzleHttp\RequestOptions;
use Ahrom\AhromSms\App\Contracts\DriverConnector;
use Ahrom\AhromSms\App\Exceptions\ApiException;
use Ahrom\AhromSms\App\Exceptions\HttpException;
use Ahrom\AhromSms\App\Traits\HasResponse;

class FarazSmsConnector implements DriverConnector
{
    use HasResponse;

    protected Client $client;

    public function __construct()
    {
        self::$setting = (object) [
            'title' => 'chapaar::driver.farazsms',
            'url' => 'https://api.farazsms.com/ws/v1/',
            'api_key' => '',
            'line_number' => '',
        ];
        // self::$setting = (object) config('chapaar.drivers.farazsms');
        $this->client = new Client([
            RequestOptions::HEADERS => [
                'Api-Key' => self::$setting->api_key,
                'Accept' => 'application/json',
                'Content-Type' => 'application/json',
            ],
            RequestOptions::TIMEOUT => 30,
            RequestOptions::CONNECT_TIMEOUT => 0,
            RequestOptions::HTTP_ERRORS => false,
            'verify' => false,
            // RequestOptions::TIMEOUT => config('chapaar.timeout'),
            // RequestOptions::CONNECT_TIMEOUT => config('chapaar.connect_timeout'),
        ]);
    }

    /**
     * @param  FarazSmsMessage  $message
     *
     * @throws GuzzleException|HttpException|ApiException
     */
    public function send($message): object
    {
        $url = self::endpoint('sms', 'simple');
        $recipients = $message->getTo();
        if (! is_array($recipients)) {
            $recipients = $recipients === '' || $recipients === null ? [] : [$recipients];
        }

        $params = [
            'text' => $message->getContent(),
            'recipients' => array_values($recipients),
            'line_number' => $message->getFrom() ?: self::$setting->line_number,
            'number_format' => 'english',
        ];

        if ($message->getDate()) {
            $params['schedule'] = $message->getDate();
        }

        $response = $this->performApi($url, $params);

        return $this->generateResponse(
            $this->statusCode($response),
            $this->responseMessage($response),
            $message->getDriver()->value,
            $this->responseData($response)
        );
    }

    /**
     * @param  FarazSmsMessage  $message
     *
     * @throws GuzzleException|HttpException|ApiException
     */
    public function verify($message): object
    {
        $receiver = $message->getTo();
        if (is_array($receiver)) {
            $receiver = reset($receiver) ?: '';
        }

        $url = self::endpoint('sms', 'pattern');
        $params = [
            'code' => $message->getTemplate(),
            'attributes' => (object) $message->getTokens(),
            'recipient' => $receiver,
            'line_number' => $message->getFrom() ?: self::$setting->line_number,
            'number_format' => 'english',
        ];

        $response = $this->performApi($url, $params);

        return $this->generateResponse(
            $this->statusCode($response),
            $this->responseMessage($response),
            $message->getDriver()->value,
            $this->responseData($response)
        );
    }

    /**
     * @throws GuzzleException|HttpException|ApiException
     */
    public function account(): object
    {
        $url = self::endpoint('account', 'balance');

        $response = $this->client->get($url);
        $response = $this->processApiResponse($response);

        $credit = $response->data->balanceAmount ?? $response->data->balanceCount ?? 0;

        return $this->generateAccountResponse($credit, 0);
    }

    /**
     * @throws GuzzleException|HttpException|ApiException
     */
    public function outbox($page_size = 100, $page_number = 1): object
    {
        $url = self::endpoint('send_request')."?limit=$page_size&page=$page_number";

        $response = $this->client->get($url);
        $response = $this->processApiResponse($response);

        $items = $response->data->data ?? $response->data ?? [];

        return collect($items)->map(function ($item) {
            $line_number = $item->line->number ?? $item->line_number ?? '';

            return $this->generateReportResponse(
                $item->id ?? null,
                $item->recipient ?? $item->receptor ?? '',
                $item->sent_text ?? $item->pattern_text ?? $item->text ?? '',
                $item->schedule ?? $item->created_at ?? null,
                $line_number,
                $item->cost ?? null
            );
        });
    }

    /**
     * @throws GuzzleException|HttpException|ApiException
     */
    public function performApi(string $url, array $params = []): object
    {
        $response = $this->client->post($url, [
            'json' => $params,
        ]);

        return $this->processApiResponse($response);
    }

    /**
     * @throws HttpException|ApiException
     */
    protected function validateResponseStatus($status_code, $json_response): void
    {
        if ($json_response === null) {
            throw new HttpException('Response is not valid JSON', $status_code);
        }

        if (($json_response->status ?? null) !== 'success') {
            throw new ApiException($this->responseMessage($json_response), $status_code);
        }
    }

    protected function statusCode(object $response): int
    {
        return ($response->status ?? null) === 'success' ? 200 : 0;
    }

    protected function responseMessage(object $response): string
    {
        $message = $response->message ?? $response->messages ?? '';

        if (is_array($message) || is_object($message)) {
            return json_encode($message) ?: '';
        }

        return (string) $message;
    }

    protected function responseData(object $response): ?array
    {
        $data = $response->data ?? null;

        if ($data === null) {
            return null;
        }

        if (is_object($data)) {
            return (array) $data;
        }

        if (is_array($data)) {
            return $data;
        }

        return ['id' => $data];
    }
}
