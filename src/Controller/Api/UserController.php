<?php

namespace App\Controller\Api;

use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Csrf\CsrfToken;
use Symfony\Component\Security\Csrf\CsrfTokenManagerInterface;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/api/users')]
#[IsGranted('ROLE_ADMIN')]
class UserController extends AbstractController
{
    #[Route('', name: 'api_users_index', methods: ['GET'])]
    public function index(EntityManagerInterface $entityManager): JsonResponse
    {
        $users = $entityManager->getRepository(User::class)->findBy([], ['id' => 'DESC']);

        return $this->json(array_map(static fn (User $user) => [
            'id' => $user->getId(),
            'nom' => $user->getNom(),
            'prenom' => $user->getPrenom(),
            'email' => $user->getEmail(),
            'roles' => $user->getRoles(),
            'actif' => $user->isActif(),
        ], $users));
    }

    #[Route('', name: 'api_users_create_technician', methods: ['POST'])]
    public function createTechnician(Request $request, EntityManagerInterface $entityManager, UserPasswordHasherInterface $passwordHasher, CsrfTokenManagerInterface $csrfTokenManager): JsonResponse
    {
        $token = new CsrfToken('users_create_technician', (string) $request->headers->get('X-CSRF-TOKEN'));
        if (!$csrfTokenManager->isTokenValid($token)) {
            return $this->json(['message' => 'Jeton CSRF invalide.'], 403);
        }

        $data = json_decode($request->getContent(), true);
        if (!is_array($data)) {
            return $this->json(['message' => 'Corps JSON invalide.'], 400);
        }

        $nom = trim((string) ($data['nom'] ?? ''));
        $prenom = trim((string) ($data['prenom'] ?? ''));
        $email = mb_strtolower(trim((string) ($data['email'] ?? '')));
        $plainPassword = (string) ($data['password'] ?? '');

        if ($nom === '' || $prenom === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($plainPassword) < 8) {
            return $this->json(['message' => 'Nom, prénom, e-mail valide et mot de passe de 8 caractères minimum sont obligatoires.'], 422);
        }
        if ($entityManager->getRepository(User::class)->findOneBy(['email' => $email])) {
            return $this->json(['message' => 'Cette adresse e-mail est déjà utilisée.'], 409);
        }

        $technician = (new User())->setNom($nom)->setPrenom($prenom)->setEmail($email)->setRoles([User::ROLE_TECHNICIEN]);
        $technician->setPassword($passwordHasher->hashPassword($technician, $plainPassword));
        $entityManager->persist($technician);
        $entityManager->flush();

        return $this->json([
            'id' => $technician->getId(),
            'nom' => $technician->getNom(),
            'prenom' => $technician->getPrenom(),
            'email' => $technician->getEmail(),
            'roles' => $technician->getRoles(),
            'actif' => $technician->isActif(),
        ], 201);
    }
}
