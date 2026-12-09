<?php

declare(strict_types=1);

namespace App\Infrastructure\Services;

use App\Application\Services\MailService;
use App\Domain\ValueObjects\Email as EmailAddress;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\Mime\Email;

class SymfonyMailerService implements MailService {
    public function __construct(
        private MailerInterface $mailer,
        private EmailAddress $fromAddress,
        private string $fromName,
    ) {
    }

    public function send(
        EmailAddress $to,
        string $subject,
        string $text,
    ) : void {
        $message = (new Email())
            ->from(sprintf(
                '%s <%s>',
                $this->fromName,
                $this->fromAddress->toString(),
            ))
            ->to($to->toString())
            ->subject($subject)
            ->text($text);

        $this->mailer->send($message);
    }
}
