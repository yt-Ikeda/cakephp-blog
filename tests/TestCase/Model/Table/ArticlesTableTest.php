<?php
declare(strict_types=1);

namespace App\Test\TestCase\Model\Table;

use App\Model\Table\ArticlesTable;
use Cake\TestSuite\TestCase;

/**
 * App\Model\Table\ArticlesTable Test Case
 */
class ArticlesTableTest extends TestCase
{
    /**
     * Test subject
     *
     * @var \App\Model\Table\ArticlesTable
     */
    protected $Articles;

    /**
     * Fixtures
     *
     * @var array<string>
     */
    protected array $fixtures = [
        'app.Articles',
    ];

    /**
     * setUp method
     *
     * @return void
     */
    protected function setUp(): void
    {
        parent::setUp();
        $config = $this->getTableLocator()->exists('Articles') ? [] : ['className' => ArticlesTable::class];
        $this->Articles = $this->getTableLocator()->get('Articles', $config);
    }

    /**
     * tearDown method
     *
     * @return void
     */
    protected function tearDown(): void
    {
        unset($this->Articles);

        parent::tearDown();
    }

    /**
     * Test validationDefault method
     *
     * @return void
     * @link \App\Model\Table\ArticlesTable::validationDefault()
     */
    public function testValidationDefault(): void
    {
        // title is required and must not be empty
        $article = $this->Articles->newEntity(['body' => 'x']);
        $this->assertArrayHasKey('title', $article->getErrors());

        $article = $this->Articles->newEntity(['title' => '', 'body' => 'x']);
        $this->assertArrayHasKey('title', $article->getErrors());

        // title max length is 255
        $article = $this->Articles->newEntity(['title' => str_repeat('a', 256), 'body' => 'x']);
        $this->assertArrayHasKey('title', $article->getErrors());

        // body may be empty; valid title passes with no errors
        $article = $this->Articles->newEntity(['title' => 'Valid title', 'body' => '']);
        $this->assertSame([], $article->getErrors());
    }
}
