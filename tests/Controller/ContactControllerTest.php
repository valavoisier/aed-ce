<?php

namespace App\Tests\Controller;

use App\Contact\ContactDeliveryException;
use App\Contact\ContactMailer;
use App\Contact\ContactMessage;
use Psr\Log\NullLogger;
use Doctrine\ORM\Tools\SchemaTool;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\MailerAssertionsTrait;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\Mailer\Exception\TransportException;
use Symfony\Component\Mailer\Transport\TransportInterface;

class ContactControllerTest extends WebTestCase
{
    use MailerAssertionsTrait;

    private KernelBrowser $client;

    protected function setUp(): void
    {
        $this->client = static::createClient();
        // The sqlite ":memory:" database (read by the navigation menu) only survives for the lifetime of this container.
        $this->client->disableReboot();

        $entityManager = static::getContainer()->get('doctrine')->getManager();
        (new SchemaTool($entityManager))->createSchema($entityManager->getMetadataFactory()->getAllMetadata());
    }

    public function testValidSubmissionSendsEmailWithReplyToAndShowsConfirmation(): void
    {
        $crawler = $this->client->request('GET', '/contact');
        self::assertResponseIsSuccessful();

        $this->client->submit($crawler->selectButton('Envoyer')->form([
            'contact_form[name]' => 'Alice Martin',
            'contact_form[email]' => 'alice@example.org',
            'contact_form[phone]' => '06 12 34 56 78',
            'contact_form[subject]' => 'Cours de poney',
            'contact_form[message]' => 'Bonjour, je souhaite des informations.',
        ]));

        self::assertResponseRedirects();
        self::assertEmailCount(1);

        $email = self::getMailerMessage();
        self::assertEmailAddressContains($email, 'to', 'recipient@example.test');
        self::assertEmailAddressContains($email, 'from', 'sender@example.test');
        self::assertEmailAddressContains($email, 'reply-to', 'alice@example.org');
        self::assertEmailTextBodyContains($email, 'Bonjour, je souhaite des informations.');

        $this->client->followRedirect();
        self::assertSelectorExists('.alert-success');
    }

    public function testInvalidSubmissionSendsNothing(): void
    {
        $crawler = $this->client->request('GET', '/contact');

        $this->client->submit($crawler->selectButton('Envoyer')->form([
            'contact_form[name]' => 'Alice',
            'contact_form[email]' => 'pas-un-email',
            'contact_form[subject]' => '',
            'contact_form[message]' => 'court',
        ]));

        self::assertResponseStatusCodeSame(422);
        self::assertEmailCount(0);
    }

    public function testTransportFailureIsReportedToVisitor(): void
    {
        $failingTransport = new class implements TransportInterface {
            public function send(\Symfony\Component\Mime\RawMessage $message, ?\Symfony\Component\Mailer\Envelope $envelope = null): ?\Symfony\Component\Mailer\SentMessage
            {
                throw new TransportException('SMTP indisponible');
            }

            public function __toString(): string
            {
                return 'failing://';
            }
        };
        static::getContainer()->set(TransportInterface::class, $failingTransport);
        static::getContainer()->set(ContactMailer::class, new ContactMailer($failingTransport, new NullLogger(), 'recipient@example.test', 'sender@example.test', 'Test'));

        $crawler = $this->client->request('GET', '/contact');
        $this->client->submit($crawler->selectButton('Envoyer')->form([
            'contact_form[name]' => 'Alice Martin',
            'contact_form[email]' => 'alice@example.org',
            'contact_form[subject]' => 'Cours de poney',
            'contact_form[message]' => 'Bonjour, je souhaite des informations.',
        ]));

        self::assertResponseIsSuccessful();
        self::assertSelectorExists('.alert-danger');
        self::assertInputValueSame('contact_form[name]', 'Alice Martin');
    }

    public function testMailerWrapsTransportFailure(): void
    {
        $transport = $this->createStub(TransportInterface::class);
        $transport->method('send')->willThrowException(new TransportException('boom'));

        $mailer = new ContactMailer($transport, new NullLogger(), 'recipient@example.test', 'sender@example.test', 'Test');

        $contact = new ContactMessage();
        $contact->name = 'Alice';
        $contact->email = 'alice@example.org';
        $contact->subject = 'Sujet';
        $contact->message = 'Un message assez long.';

        $this->expectException(ContactDeliveryException::class);
        $mailer->send($contact);
    }
}
