<?php
declare(strict_types=1);

namespace App\Test\TestCase\Controller;

use App\Controller\ArticlesController;
use Cake\TestSuite\IntegrationTestTrait;
use Cake\TestSuite\TestCase;

/**
 * App\Controller\ArticlesController Test Case
 *
 * @link \App\Controller\ArticlesController
 */
class ArticlesControllerTest extends TestCase
{
    use IntegrationTestTrait;

    /**
     * Fixtures
     *
     * @var array<string>
     */
    protected array $fixtures = [
        'app.Articles',
    ];

    /**
     * Test index method
     *
     * @return void
     * @link \App\Controller\ArticlesController::index()
     */
    public function testIndex(): void
    {
        $this->get('/articles');
        $this->assertResponseOk();
    }

    /**
     * Test view method
     *
     * @return void
     * @link \App\Controller\ArticlesController::view()
     */
    public function testView(): void
    {
        $this->get('/articles/view/1');
        $this->assertResponseOk();
    }

    /**
     * Test add method
     *
     * @return void
     * @link \App\Controller\ArticlesController::add()
     */
    public function testAdd(): void
    {
        $this->get('/articles/add');
        $this->assertResponseOk();

        $this->enableCsrfToken();
        $this->enableSecurityToken();
        $this->post('/articles/add', [
            'title' => 'New article',
            'body' => 'New body',
        ]);
        $this->assertResponseSuccess();
        $this->assertRedirect(['controller' => 'Articles', 'action' => 'index']);

        $articles = $this->getTableLocator()->get('Articles');
        $article = $articles->find()->where(['title' => 'New article'])->first();
        $this->assertNotNull($article, 'Added article should be persisted');
    }

    /**
     * Test edit method
     *
     * @return void
     * @link \App\Controller\ArticlesController::edit()
     */
    public function testEdit(): void
    {
        $this->get('/articles/edit/1');
        $this->assertResponseOk();

        $this->enableCsrfToken();
        $this->enableSecurityToken();
        $this->post('/articles/edit/1', [
            'title' => 'Updated title',
            'body' => 'Updated body',
        ]);
        $this->assertResponseSuccess();
        $this->assertRedirect(['controller' => 'Articles', 'action' => 'index']);

        $articles = $this->getTableLocator()->get('Articles');
        $article = $articles->get(1);
        $this->assertSame('Updated title', $article->title);
    }

    /**
     * Test delete method
     *
     * @return void
     * @link \App\Controller\ArticlesController::delete()
     */
    public function testDelete(): void
    {
        $this->enableCsrfToken();
        $this->enableSecurityToken();
        $this->post('/articles/delete/1');
        $this->assertResponseSuccess();
        $this->assertRedirect(['controller' => 'Articles', 'action' => 'index']);

        $articles = $this->getTableLocator()->get('Articles');
        $this->assertFalse($articles->exists(['id' => 1]), 'Article should be deleted');
    }
}
