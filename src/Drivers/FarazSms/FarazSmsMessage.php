<?php

namespace Ahrom\AhromSms\App\Drivers\FarazSms;

use Ahrom\AhromSms\App\Contracts\DriverMessage;
use Ahrom\AhromSms\App\Enums\Drivers;

class FarazSmsMessage implements DriverMessage
{
    public Drivers $driver = Drivers::FARAZSMS;

    protected string $content = '';

    protected string $from = '';

    protected array|string $to = '';

    protected string $template = '';

    protected array $tokens = [];

    protected ?string $date = null;

    public function getContent(): string
    {
        return $this->content;
    }

    public function setContent(string $content): self
    {
        $this->content = $content;

        return $this;
    }

    public function getFrom(): string
    {
        return $this->from;
    }

    public function setFrom($from): self
    {
        $this->from = $from;

        return $this;
    }

    public function getTo(): array|string
    {
        return $this->to;
    }

    public function setTo(array|string $to): static
    {
        if (is_array($to) && $this->getTemplate()) {
            $to = reset($to);
        }

        $this->to = $to;

        return $this;
    }

    public function getTemplate(): string
    {
        return $this->template;
    }

    public function setTemplate($template): self
    {
        $this->template = (string) $template;

        if (is_array($this->to)) {
            $this->to = reset($this->to) ?: '';
        }

        return $this;
    }

    public function getTokens(): array
    {
        return $this->tokens;
    }

    public function setTokens(array $tokens): self
    {
        $this->tokens = $tokens;

        return $this;
    }

    public function getDate(): ?string
    {
        return $this->date;
    }

    public function setDate(string $date): self
    {
        $this->date = $date;

        return $this;
    }

    public function getDriver(): Drivers
    {
        return $this->driver;
    }
}
