<?php

namespace App\\Entity;

use App\\Repository\\UserRepository;
use Doctrine\\ORM\\Mapping as ORM;
use Symfony\\Component\\Security\\Core\\User\\PasswordAuthenticatedUserInterface;
use Symfony\\Component\\Security\\Core\\User\\UserInterface;

#[ORM\\Entity(repositoryClass: UserRepository::class)]
#[ORM\\Table(name: 'app_user')]
#[ORM\\UniqueConstraint(name: 'uniq_user_email', fields: ['email'])]
class User implements UserInterface, PasswordAuthenticatedUserInterface
{
    public const ROLE_ADMIN = 'ROLE_ADMIN';
    public const ROLE_TECHNICIEN = 'ROLE_TECHNICIEN';
    public const ROLE_USER = 'ROLE_USER';

    #[ORM\\Id]
    #[ORM\\GeneratedValue]
    #[ORM\\Column]
    private ?int $id = null;

    #[ORM\\Column(length: 180, unique: true)]
    private ?string $email = null;

    #[ORM\\Column(length: 100)]
    private string $nom = '';

    #[ORM\\Column(length: 100)]
    private string $prenom = '';

    #[ORM\\Column]
    private array $roles = [];

    #[ORM\\Column]
    private string $password = '';

    #[ORM\\Column(options: ['default' => true])]
    private bool $actif = true;

    public function getId(): ?int { return $this->id; }
    public function getEmail(): ?string { return $this->email; }
    public function setEmail(string $email): self { $this->email = mb_strtolower(trim($email)); return $this; }
    public function getUserIdentifier(): string { return (string) $this->email; }
    public function getNom(): string { return $this->nom; }
    public function setNom(string $nom): self { $this->nom = trim($nom); return $this; }
    public function getPrenom(): string { return $this->prenom; }
    public function setPrenom(string $prenom): self { $this->prenom = trim($prenom); return $this; }
    public function getRoles(): array { return array_values(array_unique([...$this->roles, self::ROLE_USER])); }
    public function setRoles(array $roles): self { $this->roles = $roles; return $this; }
    public function getPassword(): string { return $this->password; }
    public function setPassword(string $password): self { $this->password = $password; return $this; }
    public function isActif(): bool { return $this->actif; }
    public function setActif(bool $actif): self { $this->actif = $actif; return $this; }

    public function eraseCredentials(): void
    {
        // No temporary sensitive data is stored on this entity.
    }
}
