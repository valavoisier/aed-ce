<?php

namespace App\Contact;

use Psr\Log\LoggerInterface;
use Symfony\Bridge\Twig\Mime\TemplatedEmail;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;
use Symfony\Component\Mailer\Transport\TransportInterface;
use Symfony\Component\Mime\Address;
use Symfony\Component\Mime\Exception\ExceptionInterface as MimeExceptionInterface;

/**
 * Envoie le message du formulaire de contact à l'adresse configurée dans l'environnement.
 *
 * Le transport est utilisé directement (et non MailerInterface) pour que l'envoi soit
 * synchrone : le routage Messenger de SendEmailMessage est asynchrone, et un hébergement
 * mutualisé n'a pas de worker pour consommer la file. Les erreurs d'envoi sont ainsi
 * détectées immédiatement et remontées au visiteur.
 */
final class ContactMailer
{
    public function __construct(
        private readonly TransportInterface $transport,
        private readonly LoggerInterface $logger,
        #[Autowire('%env(CONTACT_RECIPIENT_EMAIL)%')]
        private readonly string $recipientEmail,
        #[Autowire('%env(CONTACT_SENDER_EMAIL)%')]
        private readonly string $senderEmail,
        #[Autowire('%env(CONTACT_SENDER_NAME)%')]
        private readonly string $senderName,
    ) {
    }

    /**
     * @throws ContactDeliveryException
     */
    public function send(ContactMessage $contact): void
    {
        try {
            $email = (new TemplatedEmail())
                ->from(new Address($this->senderEmail, $this->senderName))
                ->to(new Address($this->recipientEmail))
                ->replyTo(new Address((string) $contact->email, $this->singleLine((string) $contact->name)))
                ->subject('[Contact] '.$this->singleLine((string) $contact->subject))
                ->textTemplate('emails/contact.txt.twig')
                ->context(['contact' => $contact]);

            $this->transport->send($email);
        } catch (TransportExceptionInterface|MimeExceptionInterface $e) {
            $this->logger->error('Échec de l\'envoi du message du formulaire de contact.', ['exception' => $e]);

            throw new ContactDeliveryException('Le message de contact n\'a pas pu être envoyé.', 0, $e);
        }
    }

    // Empêche toute injection de saut de ligne dans les en-têtes du mail.
    private function singleLine(string $value): string
    {
        return trim((string) preg_replace('/\s+/', ' ', $value));
    }
}
