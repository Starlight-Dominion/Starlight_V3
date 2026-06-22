<?php
declare(strict_types=1);

namespace sdo\Infrastructure;

class PaginationMiddleware
{
    private const ALLOWED_LIMITS = [10, 20, 50];
    private const DEFAULT_LIMIT = 10;

    private int $page = 1;
    private int $limit = self::DEFAULT_LIMIT;
    private int $offset = 0;

    /**
     * Process the current request query parameters and sanitize them.
     */
    public function handle(): void
    {
        // 1. Sanitize page
        $requestedPage = $_GET['page'] ?? $_POST['page'] ?? null;
        $this->page = $requestedPage !== null ? max(1, (int)$requestedPage) : 1;

        // Force the sanitized page into request superglobals
        $_GET['page'] = $this->page;
        $_POST['page'] = $this->page;

        // 2. Parse and sanitize limit / per_page
        $requestedLimit = null;

        foreach (['limit', 'per_page', 'perPage'] as $key) {
            if (isset($_GET[$key])) {
                $requestedLimit = $_GET[$key];
                break;
            }
            if (isset($_POST[$key])) {
                $requestedLimit = $_POST[$key];
                break;
            }
        }

        if ($requestedLimit !== null) {
            $limitVal = (int)$requestedLimit;
            if (in_array($limitVal, self::ALLOWED_LIMITS, true)) {
                $this->limit = $limitVal;
            } else {
                $this->limit = $this->snapToClosestLimit($limitVal);
            }

            // Sync the sanitized limit across all variations in GET and POST
            $_GET['limit'] = $this->limit;
            $_POST['limit'] = $this->limit;
            $_GET['per_page'] = $this->limit;
            $_POST['per_page'] = $this->limit;
            $_GET['perPage'] = $this->limit;
            $_POST['perPage'] = $this->limit;
        } else {
            // Default limit for class getters (does not modify superglobals to preserve endpoint defaults)
            $this->limit = self::DEFAULT_LIMIT;
        }

        $this->offset = ($this->page - 1) * $this->limit;
    }

    public function getPage(): int
    {
        return $this->page;
    }

    public function getLimit(): int
    {
        return $this->limit;
    }

    public function getOffset(): int
    {
        return $this->offset;
    }

    private function snapToClosestLimit(int $value): int
    {
        if ($value <= 15) {
            return 10;
        }
        if ($value <= 35) {
            return 20;
        }
        return 50;
    }
}
