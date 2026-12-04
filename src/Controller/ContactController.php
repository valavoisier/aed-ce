<?php

namespace App\Controller;

use App\Contact\ContactDeliveryException;
use App\Contact\ContactMailer;
use App\Contact\ContactMessage;
use App\Form\ContactFormType;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class ContactController extends AbstractController
{
    #[Route('/contact', name: 'app_contact')]
    public function index(Request $request, ContactMailer $contactMailer): Response
    {
        $form = $this->createForm(ContactFormType::class, new ContactMessage());
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            try {
                $contactMailer->send($form->getData());
            } catch (ContactDeliveryException) {
                $this->addFlash('error', 'Votre message n\'a pas pu être envoyé. Merci de réessayer dans quelques instants ou de nous contacter directement par téléphone.');

                return $this->render('contact/index.html.twig', ['contactForm' => $form]);
            }

            $this->addFlash('success', 'Merci ! Votre message a bien été envoyé. Nous vous répondrons dans les plus brefs délais.');

            return $this->redirectToRoute('app_contact', ['_fragment' => 'formulaire-contact']);
        }

        return $this->render('contact/index.html.twig', ['contactForm' => $form]);
    }
}
