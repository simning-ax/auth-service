<?php

declare(strict_types=1);

namespace App\Infrastructure\Services;

use App\Application\Services\MailService;
use App\Domain\ValueObjects\Email;
use Psr\Log\LoggerInterface;

class AppLogMailService implements MailService {
    public function __construct(
        private LoggerInterface $logger,
    ) {
    }

    public function send(
        Email $to,
        string $subject,
        string $text,
    ) : void {
        $this->logger->info(
            'Sending mail',
            [
                'recipient' => $to->toString(),
                'subject' => $subject,
                'text' => $text,
            ],
        );
    }
}
