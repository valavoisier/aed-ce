<?php

namespace App\Contact;

/**
 * Levée lorsque le message de contact n'a pas pu être envoyé (SMTP indisponible, configuration invalide...).
 */
final class ContactDeliveryException extends \RuntimeException
{
}
