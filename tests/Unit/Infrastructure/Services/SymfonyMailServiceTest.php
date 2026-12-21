<?php

declare(strict_types=1);

namespace Tests\Unit\Infrastructure\Services;

use App\Domain\ValueObjects\Email as EmailAddress;
use App\Infrastructure\Services\SymfonyMailService;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\Mime\Email;

final class SymfonyMailServiceTest extends TestCase {
    public function testSend() : void {
        $mailer = $this->createMock(
            MailerInterface::class,
        );

        $mailer
            ->expects($this->once())
            ->method('send')
            ->with(
                $this->callback(
                    function (Email $email) : bool {
                        return
                            $email->getFrom()[0]->getAddress() === 'noreply@example.com'
                            && $email->getFrom()[0]->getName() === 'Competition Platform'
                            && $email->getTo()[0]->getAddress() === 'test@example.com'
                            && $email->getSubject() === 'Test Subject'
                            && $email->getTextBody() === 'Test Body';
                    },
                ),
            );

        $service = new SymfonyMailService($mailer, new EmailAddress('noreply@example.com', ), 'Competition Platform', );

        $service->send(new EmailAddress('test@example.com', ), 'Test Subject', 'Test Body');
    }
}
