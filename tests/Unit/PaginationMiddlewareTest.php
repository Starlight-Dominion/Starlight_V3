<?php
declare(strict_types=1);

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;
use sdo\Infrastructure\PaginationMiddleware;

class PaginationMiddlewareTest extends TestCase
{
    private array $originalGet;
    private array $originalPost;

    protected function setUp(): void
    {
        parent::setUp();
        // Backup superglobals
        $this->originalGet = $_GET;
        $this->originalPost = $_POST;
    }

    protected function tearDown(): void
    {
        // Restore superglobals
        $_GET = $this->originalGet;
        $_POST = $this->originalPost;
        parent::tearDown();
    }

    public function test_default_pagination_parameters(): void
    {
        $_GET = [];
        $_POST = [];

        $middleware = new PaginationMiddleware();
        $middleware->handle();

        $this->assertEquals(1, $middleware->getPage());
        $this->assertEquals(10, $middleware->getLimit());
        $this->assertEquals(0, $middleware->getOffset());

        // Assert superglobals updated for page
        $this->assertEquals(1, $_GET['page']);
    }

    public function test_custom_page_and_valid_limit(): void
    {
        $_GET = [
            'page' => '3',
            'limit' => '20'
        ];

        $middleware = new PaginationMiddleware();
        $middleware->handle();

        $this->assertEquals(3, $middleware->getPage());
        $this->assertEquals(20, $middleware->getLimit());
        $this->assertEquals(40, $middleware->getOffset());

        $this->assertEquals(3, $_GET['page']);
        $this->assertEquals(20, $_GET['limit']);
        $this->assertEquals(20, $_GET['per_page']);
    }

    public function test_invalid_page_sanitized_to_one(): void
    {
        $_GET = [
            'page' => '-5',
            'limit' => '10'
        ];

        $middleware = new PaginationMiddleware();
        $middleware->handle();

        $this->assertEquals(1, $middleware->getPage());
        $this->assertEquals(10, $middleware->getLimit());
        $this->assertEquals(0, $middleware->getOffset());
        
        $this->assertEquals(1, $_GET['page']);
    }

    public function test_snapping_limits(): void
    {
        // Snap limit <= 15 -> 10
        $_GET = ['limit' => '14'];
        $middleware = new PaginationMiddleware();
        $middleware->handle();
        $this->assertEquals(10, $middleware->getLimit());

        // Snap limit > 15 and <= 35 -> 20
        $_GET = ['limit' => '25'];
        $middleware = new PaginationMiddleware();
        $middleware->handle();
        $this->assertEquals(20, $middleware->getLimit());

        // Snap limit > 35 -> 50
        $_GET = ['limit' => '42'];
        $middleware = new PaginationMiddleware();
        $middleware->handle();
        $this->assertEquals(50, $middleware->getLimit());
    }

    public function test_per_page_alias_handling(): void
    {
        $_GET = ['per_page' => '50'];
        $middleware = new PaginationMiddleware();
        $middleware->handle();

        $this->assertEquals(50, $middleware->getLimit());
        $this->assertEquals(50, $_GET['limit']);
        $this->assertEquals(50, $_GET['per_page']);
    }
}
