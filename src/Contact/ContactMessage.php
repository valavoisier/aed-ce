<?php

namespace App\Contact;

use Symfony\Component\Validator\Constraints as Assert;

/**
 * Données saisies par le visiteur dans le formulaire de contact.
 */
final class ContactMessage
{
    #[Assert\NotBlank(message: 'Veuillez indiquer votre nom.')]
    #[Assert\Length(max: 100, maxMessage: 'Votre nom ne peut pas dépasser {{ limit }} caractères.')]
    public ?string $name = null;

    #[Assert\NotBlank(message: 'Veuillez indiquer votre adresse email.')]
    #[Assert\Email(message: 'Cette adresse email n\'est pas valide.')]
    #[Assert\Length(max: 180)]
    public ?string $email = null;

    #[Assert\Length(max: 20, maxMessage: 'Votre numéro de téléphone ne peut pas dépasser {{ limit }} caractères.')]
    #[Assert\Regex(pattern: '/^[0-9 +().-]*$/', message: 'Ce numéro de téléphone n\'est pas valide.')]
    public ?string $phone = null;

    #[Assert\NotBlank(message: 'Veuillez indiquer un sujet.')]
    #[Assert\Length(max: 150, maxMessage: 'Le sujet ne peut pas dépasser {{ limit }} caractères.')]
    public ?string $subject = null;

    #[Assert\NotBlank(message: 'Veuillez écrire votre message.')]
    #[Assert\Length(
        min: 10,
        max: 5000,
        minMessage: 'Votre message doit contenir au moins {{ limit }} caractères.',
        maxMessage: 'Votre message ne peut pas dépasser {{ limit }} caractères.',
    )]
    public ?string $message = null;
}
