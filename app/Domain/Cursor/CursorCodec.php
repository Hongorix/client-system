<?php

declare(strict_types=1);

namespace App\Domain\Cursor;

use App\Domain\Shared\ValidationException;
use App\Infrastructure\Config\AppConfig;

final class CursorCodec
{
    public function __construct(private readonly AppConfig $config)
    {
    }

    public function encode(string $scope, string $sort, string $filterHash, array $values): string
    {
        // short keys keep cursor urls small
        $payload = [
            'v' => 2,
            's' => $this->scopeCode($scope),
            'o' => $this->sortCode($sort),
            'f' => substr($filterHash, 0, 16),
            'x' => $values,
        ];
        $encodedPayload = $this->base64UrlEncode(json_encode($payload, JSON_THROW_ON_ERROR));
        $signature = $this->sign($encodedPayload);

        return $encodedPayload . '.' . $signature;
    }

    public function decode(?string $cursor, string $scope, string $sort, string $filterHash): ?CursorPayload
    {
        if ($cursor === null || $cursor === '') {
            return null;
        }

        $parts = explode('.', $cursor, 2);
        if (count($parts) !== 2 || !hash_equals($this->sign($parts[0]), $parts[1])) {
            throw new ValidationException(['cursor' => 'Invalid cursor']);
        }

        $payload = json_decode($this->base64UrlDecode($parts[0]), true, 512, JSON_THROW_ON_ERROR);
        if (!is_array($payload)) {
            throw new ValidationException(['cursor' => 'Invalid cursor']);
        }

        // keep old cursors readable during deploys
        if (($payload['v'] ?? null) === 1) {
            if (($payload['scope'] ?? '') !== $scope || ($payload['sort'] ?? '') !== $sort || ($payload['filter'] ?? '') !== $filterHash) {
                throw new ValidationException(['cursor' => 'Cursor does not match current filters']);
            }

            if (!is_array($payload['values'] ?? null)) {
                throw new ValidationException(['cursor' => 'Unsupported cursor']);
            }

            return new CursorPayload($scope, $sort, $filterHash, $payload['values'], 1);
        }

        if (($payload['v'] ?? null) !== 2 || !is_array($payload['x'] ?? null)) {
            throw new ValidationException(['cursor' => 'Unsupported cursor']);
        }

        if (($payload['s'] ?? '') !== $this->scopeCode($scope) || ($payload['o'] ?? '') !== $this->sortCode($sort) || ($payload['f'] ?? '') !== substr($filterHash, 0, 16)) {
            throw new ValidationException(['cursor' => 'Cursor does not match current filters']);
        }

        return new CursorPayload($scope, $sort, $filterHash, $payload['x'], 2);
    }

    private function scopeCode(string $scope): string
    {
        return match ($scope) {
            'customers' => 'c',
            'activities' => 'a',
            default => $scope,
        };
    }

    private function sortCode(string $sort): string
    {
        return match ($sort) {
            'created_asc' => 'ca',
            'created_desc' => 'cd',
            default => $sort,
        };
    }

    private function sign(string $payload): string
    {
        return $this->base64UrlEncode(hash_hmac('sha256', $payload, $this->config->appSecret(), true));
    }

    private function base64UrlEncode(string $value): string
    {
        return rtrim(strtr(base64_encode($value), '+/', '-_'), '=');
    }

    private function base64UrlDecode(string $value): string
    {
        $decoded = base64_decode(strtr($value, '-_', '+/'), true);
        if ($decoded === false) {
            throw new ValidationException(['cursor' => 'Invalid cursor']);
        }

        return $decoded;
    }
}
