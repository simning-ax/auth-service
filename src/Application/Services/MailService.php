<?php

declare(strict_types=1);

namespace App\Application\Services;

use App\Domain\ValueObjects\Email;

interface MailService {
    public function send(
        Email $to,
        string $subject,
        string $text,
    ) : void;
}
