<?php

declare(strict_types=1);

namespace App\Presentation;

use Nette\Application\UI\Presenter;

abstract class BasePresenter extends Presenter
{
    protected function beforeRender(): void
    {
        parent::beforeRender();
        $this->setLayout(__DIR__ . '/templates/@layout.latte');
    }
}

