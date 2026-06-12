<?php

declare(strict_types=1);

namespace App\Presentation;

final class ErrorPresenter extends BasePresenter
{
    public function renderDefault(): void
    {
        $this->template->setFile(__DIR__ . '/templates/Error/default.latte');
    }
}

