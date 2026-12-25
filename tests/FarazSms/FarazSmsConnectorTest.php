<?php

namespace Ahrom\AhromSms\Tests\FarazSms;

use Ahrom\AhromSms\App\Drivers\FarazSms\FarazSmsConnector;
use Ahrom\AhromSms\App\Drivers\FarazSms\FarazSmsMessage;
use Ahrom\AhromSms\App\Enums\Drivers;
use Ahrom\AhromSms\App\Exceptions\ApiException;
use GuzzleHttp\Client;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Middleware;
use GuzzleHttp\Psr7\Response;
use PHPUnit\Framework\TestCase;
use ReflectionProperty;

class FarazSmsConnectorTest extends TestCase
{
    private array $history = [];

    public function test_enum_maps_to_farazsms_driver_classes(): void
    {
        $this->assertSame('farazsms', Drivers::FARAZSMS->value);
        $this->assertSame(FarazSmsConnector::class, Drivers::FARAZSMS->connector());
        $this->assertSame(FarazSmsMessage::class, Drivers::FARAZSMS->message());
    }

    public function test_endpoint_uses_official_farazsms_base_url(): void
    {
        $this->connectorWithResponses([]);

        $this->assertSame(
            'https://api.farazsms.com/ws/v1/sms/simple',
            FarazSmsConnector::endpoint('sms', 'simple')
        );
        $this->assertSame(
            'https://api.farazsms.com/ws/v1/sms/pattern',
            FarazSmsConnector::endpoint('sms', 'pattern')
        );
        $this->assertSame(
            'https://api.farazsms.com/ws/v1/account/balance',
            FarazSmsConnector::endpoint('account', 'balance')
        );
    }

    public function test_send_posts_simple_sms_payload_with_api_key_headers(): void
    {
        $connector = $this->connectorWithResponses([
            new Response(200, ['Content-Type' => 'application/json'], json_encode([
                'status' => 'success',
                'message' => '',
                'data' => [
                    'id' => 6976329,
                    'type' => 'simple',
                    'status' => 'in-queue',
                ],
            ])),
        ]);

        $message = (new FarazSmsMessage)
            ->setTo(['09120000000', '09120000001'])
            ->setContent('hello faraz')
            ->setFrom('90008361');

        $response = $connector->send($message);

        $this->assertSame('farazsms', $response->driver);
        $this->assertSame(200, $response->status);
        $this->assertSame(6976329, $response->data['id']);

        $request = $this->history[0]['request'];
        $this->assertSame('POST', $request->getMethod());
        $this->assertSame('https://api.farazsms.com/ws/v1/sms/simple', (string) $request->getUri());
        $this->assertSame('test-api-key', $request->getHeaderLine('Api-Key'));
        $this->assertSame('application/json', $request->getHeaderLine('Content-Type'));
        $this->assertSame('application/json', $request->getHeaderLine('Accept'));
        $this->assertSame([
            'text' => 'hello faraz',
            'recipients' => ['09120000000', '09120000001'],
            'line_number' => '90008361',
            'number_format' => 'english',
        ], json_decode((string) $request->getBody(), true));
    }

    public function test_verify_posts_pattern_sms_payload(): void
    {
        $connector = $this->connectorWithResponses([
            new Response(200, ['Content-Type' => 'application/json'], json_encode([
                'status' => 'success',
                'message' => '',
                'data' => [
                    'id' => 11,
                    'type' => 'pattern',
                    'status' => 'in-queue',
                ],
            ])),
        ]);

        $message = (new FarazSmsMessage)
            ->setTo('09120000000')
            ->setTemplate('PATTERNCODE')
            ->setTokens(['code' => '12345'])
            ->setFrom('90008361');

        $response = $connector->verify($message);

        $this->assertSame(200, $response->status);
        $this->assertSame(11, $response->data['id']);

        $request = $this->history[0]['request'];
        $this->assertSame('POST', $request->getMethod());
        $this->assertSame('https://api.farazsms.com/ws/v1/sms/pattern', (string) $request->getUri());
        $this->assertSame('test-api-key', $request->getHeaderLine('Api-Key'));
        $this->assertSame([
            'code' => 'PATTERNCODE',
            'attributes' => ['code' => '12345'],
            'recipient' => '09120000000',
            'line_number' => '90008361',
            'number_format' => 'english',
        ], json_decode((string) $request->getBody(), true));
    }

    public function test_account_reads_balance_from_farazsms(): void
    {
        $connector = $this->connectorWithResponses([
            new Response(200, ['Content-Type' => 'application/json'], json_encode([
                'status' => 'success',
                'message' => null,
                'data' => [
                    'balanceAmount' => 5000,
                    'balanceCount' => 25,
                    'details' => [],
                ],
            ])),
        ]);

        $account = $connector->account();

        $this->assertSame(5000, $account->credit);
        $this->assertSame(0, $account->expire_date);

        $request = $this->history[0]['request'];
        $this->assertSame('GET', $request->getMethod());
        $this->assertSame('https://api.farazsms.com/ws/v1/account/balance', (string) $request->getUri());
        $this->assertSame('test-api-key', $request->getHeaderLine('Api-Key'));
    }

    public function test_outbox_maps_send_requests(): void
    {
        $connector = $this->connectorWithResponses([
            new Response(200, ['Content-Type' => 'application/json'], json_encode([
                'status' => 'success',
                'message' => '',
                'data' => [
                    'current_page' => 1,
                    'data' => [
                        [
                            'id' => 6976329,
                            'sent_text' => 'hello',
                            'schedule' => null,
                            'line' => ['number' => '90008361'],
                        ],
                    ],
                ],
            ])),
        ]);

        $reports = $connector->outbox(20, 1);

        $this->assertCount(1, $reports);
        $this->assertSame(6976329, $reports[0]->message_id);
        $this->assertSame('hello', $reports[0]->content);
        $this->assertSame('90008361', $reports[0]->line_number);

        $request = $this->history[0]['request'];
        $this->assertSame('GET', $request->getMethod());
        $this->assertSame('https://api.farazsms.com/ws/v1/send_request?limit=20&page=1', (string) $request->getUri());
    }

    public function test_error_status_throws_api_exception(): void
    {
        $connector = $this->connectorWithResponses([
            new Response(401, ['Content-Type' => 'application/json'], json_encode([
                'status' => 'error',
                'data' => null,
                'message' => 'Unauthorized',
            ])),
        ]);

        $this->expectException(ApiException::class);
        $this->expectExceptionMessage('Unauthorized');

        $connector->account();
    }

    private function connectorWithResponses(array $responses): FarazSmsConnector
    {
        $this->history = [];
        $connector = new FarazSmsConnector;
        FarazSmsConnector::$setting->api_key = 'test-api-key';
        FarazSmsConnector::$setting->line_number = '90008361';

        $mock = new MockHandler($responses);
        $stack = HandlerStack::create($mock);
        $stack->push(Middleware::history($this->history));

        $client = new Client([
            'handler' => $stack,
            'headers' => [
                'Api-Key' => 'test-api-key',
                'Accept' => 'application/json',
                'Content-Type' => 'application/json',
            ],
            'http_errors' => false,
        ]);

        $property = new ReflectionProperty(FarazSmsConnector::class, 'client');
        $property->setAccessible(true);
        $property->setValue($connector, $client);

        return $connector;
    }
}
