<?php

declare(strict_types=1);

namespace App\Presentation;

use App\Domain\Activity\CustomerActivityService;
use App\Domain\Comment\ActivityCommentService;
use App\Domain\Customer\CustomerService;
use App\Domain\Customer\CustomerSearchService;
use App\Domain\Security\CsrfTokenManager;
use App\Domain\Shared\ValidationException;
use Nette\Application\BadRequestException;

final class CustomerPresenter extends BasePresenter
{
    public function __construct(
        private readonly CustomerSearchService $customerSearch,
        private readonly CustomerService $customerService,
        private readonly CustomerActivityService $customerActivities,
        private readonly ActivityCommentService $activityComments,
        private readonly CsrfTokenManager $csrf,
    ) {
        parent::__construct();
    }

    public function renderDefault(): void
    {
        $this->template->setFile(__DIR__ . '/templates/Customer/default.latte');
        try {
            $result = $this->customerSearch->search($this->getHttpRequest()->getQuery(), 25);
            $this->template->errors = [];
        } catch (ValidationException $exception) {
            $result = $this->customerSearch->search([], 25);
            $this->template->errors = $exception->errors();
        }

        $query = $result->criteria->toQueryParams();
        $this->template->customers = $result->customers;
        $this->template->criteria = $result->criteria;
        $this->template->csrfToken = $this->csrf->token();
        $this->template->firstUrl = $result->previousCursor === null ? null : $this->link('Customer:default', $query);
        $this->template->lastUrl = $result->nextCursor === null ? null : $this->link('Customer:default', $query + ['d' => 'p']);
        $this->template->nextUrl = $result->nextCursor === null ? null : $this->link('Customer:default', $query + $result->nextCursor);
        $this->template->previousUrl = $result->previousCursor === null ? null : $this->link('Customer:default', $query + $result->previousCursor);
        $this->template->pageCount = count($result->customers);
    }

    public function renderDetail(int $id): void
    {
        $customer = $this->customerActivities->customer($id);
        if ($customer === null) {
            throw new BadRequestException('Customer not found', 404);
        }

        $page = $this->customerActivities->page($id, null, 20);
        $this->template->setFile(__DIR__ . '/templates/Customer/detail.latte');
        $this->template->customer = $customer;
        $this->template->activities = $page->activities;
        $this->template->activityTypes = $this->customerActivities->activityTypes();
        $this->template->nextActivityCursor = $page->nextCursor;
        $this->template->csrfToken = $this->csrf->token();
    }

    public function actionAddCustomer(): void
    {
        if (!$this->getHttpRequest()->isMethod('POST')) {
            $this->getHttpResponse()->setCode(405);
            $this->sendJson(['error' => 'Method not allowed']);
        }

        $post = $this->getHttpRequest()->getPost();
        if (!$this->csrf->isValid(is_string($post['csrf_token'] ?? null) ? $post['csrf_token'] : null)) {
            $this->flashMessage('Invalid CSRF token', 'error');
            $this->redirect('Customer:default');
        }

        try {
            $customer = $this->customerService->add($post);
            $this->flashMessage('Customer added', 'success');
            $this->redirect('Customer:detail', ['id' => (int) $customer['id']]);
        } catch (ValidationException $exception) {
            $this->flashMessage($this->firstError($exception), 'error');
            $this->redirect('Customer:default');
        }
    }

    public function actionAddActivity(int $id): void
    {
        if (!$this->getHttpRequest()->isMethod('POST')) {
            $this->getHttpResponse()->setCode(405);
            $this->sendJson(['error' => 'Method not allowed']);
        }

        $post = $this->getHttpRequest()->getPost();
        if (!$this->csrf->isValid(is_string($post['csrf_token'] ?? null) ? $post['csrf_token'] : null)) {
            $this->flashMessage('Invalid CSRF token', 'error');
            $this->redirect('Customer:detail', ['id' => $id]);
        }

        try {
            $this->customerActivities->add($id, $post);
            $this->flashMessage('Activity added', 'success');
        } catch (ValidationException $exception) {
            $this->flashMessage($this->firstError($exception), 'error');
        }

        $this->redirect('Customer:detail', ['id' => $id]);
    }

    public function actionActivities(int $id): void
    {
        if ($this->customerActivities->customer($id) === null) {
            $this->getHttpResponse()->setCode(404);
            $this->sendJson(['error' => 'Customer not found']);
        }

        try {
            $page = $this->customerActivities->page($id, $this->getParameter('cursor') === null ? null : (string) $this->getParameter('cursor'), 20);
            $this->sendJson([
                'activities' => $page->activities,
                'next_cursor' => $page->nextCursor,
                'csrf_token' => $this->csrf->token(),
            ]);
        } catch (ValidationException $exception) {
            $this->getHttpResponse()->setCode(422);
            $this->sendJson(['errors' => $exception->errors()]);
        }
    }

    public function actionAddComment(int $id): void
    {
        if (!$this->getHttpRequest()->isMethod('POST')) {
            $this->getHttpResponse()->setCode(405);
            $this->sendJson(['error' => 'Method not allowed']);
        }

        $post = $this->getHttpRequest()->getPost();
        if (!$this->csrf->isValid(is_string($post['csrf_token'] ?? null) ? $post['csrf_token'] : null)) {
            $this->getHttpResponse()->setCode(403);
            $this->sendJson(['error' => 'Invalid CSRF token']);
        }

        try {
            $body = is_string($post['body'] ?? null) ? $post['body'] : '';
            $comment = $this->activityComments->add($id, 'Demo Operator', $body);
            $this->sendJson(['comment' => $comment]);
        } catch (ValidationException $exception) {
            $this->getHttpResponse()->setCode(422);
            $this->sendJson(['errors' => $exception->errors()]);
        }
    }

    private function firstError(ValidationException $exception): string
    {
        $errors = $exception->errors();
        $first = reset($errors);

        return is_string($first) ? $first : 'Request could not be saved';
    }
}
