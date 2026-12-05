<?php

namespace App\Tests\Controller;

use App\Entity\User;
use Doctrine\ORM\Tools\SchemaTool;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\BrowserKit\Cookie;

class SecurityControllerTest extends WebTestCase
{
    private KernelBrowser $client;

    protected function setUp(): void
    {
        $this->client = static::createClient();
        // The sqlite ":memory:" database (read by the navigation menu) only survives for the lifetime of this container.
        $this->client->disableReboot();

        $entityManager = static::getContainer()->get('doctrine')->getManager();
        (new SchemaTool($entityManager))->createSchema($entityManager->getMetadataFactory()->getAllMetadata());
    }

    // Deux champs _csrf_token : le JS ne randomise que le premier, PHP lit le dernier (valeur brute),
    // ce qui fait échouer la validation double-submit une fois celle-ci utilisée dans la session.
    public function testLoginFormHasASingleCsrfField(): void
    {
        $this->client->request('GET', '/connexion');

        self::assertResponseIsSuccessful();
        self::assertSelectorCount(1, 'input[name="_csrf_token"]');
        self::assertSelectorExists('input[name="_csrf_token"][data-controller="csrf-protection"]');
    }

    public function testLoginAfterContactFormSubmissionIsNotRejectedByCsrf(): void
    {
        $this->submitWithDoubleSubmit('/contact', ['contact_form' => [
            'name' => 'Alice',
            'email' => 'alice@example.org',
            'subject' => 'Sujet',
            'message' => 'Un message assez long.',
        ]], 'contact_form[_token]');
        self::assertResponseRedirects();

        $this->submitWithDoubleSubmit('/connexion', [
            '_username' => 'inconnu@example.org',
            '_password' => 'invalide',
        ], '_csrf_token');
        $this->client->followRedirect();

        self::assertSelectorExists('.alert-danger');
        self::assertSelectorTextNotContains('.alert-danger', 'CSRF');
    }

    // Turbo précharge les liens au survol : un lien de déconnexion préchargeable ferme la session sans clic.
    public function testLogoutLinkIsNotPrefetchedAndCarriesACsrfToken(): void
    {
        $this->client->loginUser($this->createAdmin());

        $crawler = $this->client->request('GET', '/');
        self::assertResponseIsSuccessful();

        $link = $crawler->filter('a[href^="/logout"]');
        self::assertCount(1, $link);
        self::assertSame('false', $link->attr('data-turbo-prefetch'));
        self::assertSame('false', $link->attr('data-turbo'));
        self::assertStringContainsString('_csrf_token=', $link->attr('href'));

        $this->client->request('GET', $link->attr('href'));
        self::assertResponseRedirects();

        $this->client->request('GET', '/admin');
        self::assertResponseRedirects('http://localhost/connexion');
    }

    public function testLogoutWithoutCsrfTokenIsRejected(): void
    {
        $this->client->loginUser($this->createAdmin());

        $this->client->request('GET', '/logout');
        self::assertResponseStatusCodeSame(403);

        $this->client->request('GET', '/admin');
        self::assertResponseRedirects('http://localhost/admin/cavalerie');
    }

    private function createAdmin(): User
    {
        $user = (new User())
            ->setEmail('admin-logout@example.test')
            ->setPrenom('Admin')
            ->setNom('Test')
            ->setPassword('not-used-in-tests')
            ->setAdmin(true);

        $entityManager = static::getContainer()->get('doctrine')->getManager();
        $entityManager->persist($user);
        $entityManager->flush();

        return $user;
    }

    /**
     * Reproduit ce que fait csrf_protection_controller.js : jeton aléatoire dans le champ et cookie associé.
     */
    private function submitWithDoubleSubmit(string $uri, array $data, string $tokenField): void
    {
        $token = bin2hex(random_bytes(16));
        $this->client->getCookieJar()->set(new Cookie('csrf-token_'.$token, 'csrf-token'));

        parse_str(http_build_query([$tokenField => $token]), $tokenData);
        $this->client->request('POST', $uri, array_replace_recursive($data, $tokenData));
    }
}
