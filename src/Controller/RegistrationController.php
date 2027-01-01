<?php

namespace App\\Controller;

use App\\Entity\\User;
use Doctrine\\ORM\\EntityManagerInterface;
use Symfony\\Bundle\\FrameworkBundle\\Controller\\AbstractController;
use Symfony\\Component\\HttpFoundation\\Request;
use Symfony\\Component\\HttpFoundation\\Response;
use Symfony\\Component\\PasswordHasher\\Hasher\\UserPasswordHasherInterface;
use Symfony\\Component\\Routing\\Attribute\\Route;

class RegistrationController extends AbstractController
{
    #[Route('/register', name: 'app_register', methods: ['GET', 'POST'])]
    public function register(
        Request $request,
        EntityManagerInterface $entityManager,
        UserPasswordHasherInterface $passwordHasher
    ): Response {
        if ($this->getUser()) {
            return $this->redirectToRoute('app_dashboard');
        }

        $errors = [];
        if ($request->isMethod('POST')) {
            if (!$this->isCsrfTokenValid('register', (string) $request->request->get('_token'))) {
                $errors[] = 'Le formulaire a expiré. Veuillez réessayer.';
            }

            $nom = trim((string) $request->request->get('nom', ''));
            $prenom = trim((string) $request->request->get('prenom', ''));
            $email = mb_strtolower(trim((string) $request->request->get('email', '')));
            $plainPassword = (string) $request->request->get('password', '');

            if ($nom === '' || $prenom === '') {
                $errors[] = 'Le nom et le prénom sont obligatoires.';
            }
            if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $errors[] = 'Veuillez saisir une adresse e-mail valide.';
            } elseif ($entityManager->getRepository(User::class)->findOneBy(['email' => $email])) {
                $errors[] = 'Cette adresse e-mail est déjà utilisée.';
            }
            if (mb_strlen($plainPassword) < 8) {
                $errors[] = 'Le mot de passe doit contenir au moins 8 caractères.';
            }

            if ($errors === []) {
                $user = (new User())
                    ->setNom($nom)
                    ->setPrenom($prenom)
                    ->setEmail($email)
                    // Public registration can only create ordinary users.
                    ->setRoles([User::ROLE_USER]);

                $user->setPassword($passwordHasher->hashPassword($user, $plainPassword));
                $entityManager->persist($user);
                $entityManager->flush();

                $this->addFlash('success', 'Votre compte a été créé. Vous pouvez maintenant vous connecter.');
                return $this->redirectToRoute('app_login');
            }
        }

        return $this->render('security/register.html.twig', ['errors' => $errors]);
    }
}
