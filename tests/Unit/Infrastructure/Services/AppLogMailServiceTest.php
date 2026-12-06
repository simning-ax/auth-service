<?php

declare(strict_types=1);

namespace Tests\Unit\Infrastructure\Services;

use App\Domain\ValueObjects\Email;
use App\Infrastructure\Services\AppLogMailService;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;

final class AppLogMailServiceTest extends TestCase {
    public function testSendOneTimeCodeLogsMessage() : void {
        $logger = $this->createMock(LoggerInterface::class);

        $logger
            ->expects($this->once())
            ->method('info')
            ->with(
                'Sending mail',
                [
                    'recipient' => 'test@example.com',
                    'subject' => 'Din engångskod',
                    'text' => '123456',
                ],
            );

        $service = new AppLogMailService($logger, );

        $service->send(
            new Email('test@example.com'),
            'Din engångskod',
            '123456',
        );
    }
}
