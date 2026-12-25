# Ahrom SMS

Laravel SMS handler for Kavenegar, SMS.ir, and Faraz SMS.

## Drivers

| Driver | Enum | Connector |
| --- | --- | --- |
| Kavenegar | `Drivers::KAVENEGAR` | `KavenegarConnector` |
| SMS.ir | `Drivers::SMSIR` | `SmsIrConnector` |
| Faraz SMS | `Drivers::FARAZSMS` | `FarazSmsConnector` |

## Faraz SMS

Official Faraz SMS driver for this package.

- Website: [https://farazsms.com](https://farazsms.com)
- API docs: [https://docs.farazsms.com](https://docs.farazsms.com)
- API base URL: `https://api.farazsms.com`
- Authentication header: `Api-Key`

Set the Faraz SMS API key and line number on `FarazSmsConnector` settings (`api_key`, `line_number`) before sending.

### Simple SMS

`POST https://api.farazsms.com/ws/v1/sms/simple`

```php
use Ahrom\AhromSms\App\AhromSms;
use Ahrom\AhromSms\App\Enums\Drivers;
use Ahrom\AhromSms\App\SmsMessage;

$message = (new SmsMessage())
    ->driver(Drivers::FARAZSMS)
    ->setTo(['09120000000'])
    ->setContent('Hello from Faraz SMS')
    ->setFrom('90008361');

$response = (new AhromSms())->send($message);
```

Request body:

```json
{
    "text": "Hello from Faraz SMS",
    "recipients": ["09120000000"],
    "line_number": "90008361",
    "number_format": "english"
}
```

### Pattern / OTP SMS

`POST https://api.farazsms.com/ws/v1/sms/pattern`

```php
use Ahrom\AhromSms\App\AhromSms;
use Ahrom\AhromSms\App\Enums\Drivers;
use Ahrom\AhromSms\App\SmsMessage;

$message = (new SmsMessage())
    ->driver(Drivers::FARAZSMS)
    ->setTo('09120000000')
    ->setTemplate('YOUR_PATTERN_CODE')
    ->setTokens(['code' => '12345'])
    ->setFrom('90008361');

$response = (new AhromSms())->verify($message);
```

Request body:

```json
{
    "code": "YOUR_PATTERN_CODE",
    "attributes": {"code": "12345"},
    "recipient": "09120000000",
    "line_number": "90008361",
    "number_format": "english"
}
```

### Account balance

`GET https://api.farazsms.com/ws/v1/account/balance`

```php
$account = (new AhromSms())->account();
```

Every Faraz SMS request sends:

- `Api-Key: <api_key>`
- `Content-Type: application/json`
- `Accept: application/json`
