<?php

namespace Ahrom\AhromSms\Tests\FarazSms;

use Ahrom\AhromSms\App\Drivers\FarazSms\FarazSmsMessage;
use Ahrom\AhromSms\App\Enums\Drivers;
use PHPUnit\Framework\TestCase;

class FarazSmsMessageTest extends TestCase
{
    public function test_driver_is_farazsms(): void
    {
        $message = new FarazSmsMessage;

        $this->assertSame(Drivers::FARAZSMS, $message->getDriver());
        $this->assertSame('farazsms', $message->getDriver()->value);
    }

    public function test_simple_sms_keeps_multiple_recipients(): void
    {
        $message = (new FarazSmsMessage)
            ->setTo(['09120000000', '09120000001'])
            ->setContent('hello')
            ->setFrom('90008361');

        $this->assertSame(['09120000000', '09120000001'], $message->getTo());
        $this->assertSame('hello', $message->getContent());
        $this->assertSame('90008361', $message->getFrom());
    }

    public function test_pattern_sms_uses_first_recipient_when_template_is_set(): void
    {
        $message = (new FarazSmsMessage)
            ->setTemplate('PATTERNCODE')
            ->setTo(['09120000000', '09120000001'])
            ->setTokens(['code' => '12345']);

        $this->assertSame('09120000000', $message->getTo());
        $this->assertSame('PATTERNCODE', $message->getTemplate());
        $this->assertSame(['code' => '12345'], $message->getTokens());
    }

    public function test_setting_template_after_array_recipient_collapses_to_first_number(): void
    {
        $message = (new FarazSmsMessage)
            ->setTo(['09120000000', '09120000001'])
            ->setTemplate('PATTERNCODE');

        $this->assertSame('09120000000', $message->getTo());
    }
}
