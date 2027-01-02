<?php
namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
class Panne
{
    #[ORM\Id, ORM\GeneratedValue, ORM\Column]
    private ?int $id = null;
    #[ORM\ManyToOne(targetEntity: Ascenseur::class)]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private ?Ascenseur $ascenseur = null;
    #[ORM\Column(type: 'text')]
    private string $description = '';
    #[ORM\Column(type: 'datetime_immutable')]
    private ?\DateTimeImmutable $dateSignalement = null;
    #[ORM\Column(length: 30)]
    private string $statut = 'OUVERTE';
    #[ORM\Column(type: 'datetime_immutable', nullable: true)]
    private ?\DateTimeImmutable $dateResolution = null;

    public function getId(): ?int { return $this->id; }
    public function getAscenseur(): ?Ascenseur { return $this->ascenseur; }
    public function setAscenseur(?Ascenseur $v): self { $this->ascenseur = $v; return $this; }
    public function getDescription(): string { return $this->description; }
    public function setDescription(string $v): self { $this->description = trim($v); return $this; }
    public function getDateSignalement(): ?\DateTimeImmutable { return $this->dateSignalement; }
    public function setDateSignalement(?\DateTimeImmutable $v): self { $this->dateSignalement = $v; return $this; }
    public function getStatut(): string { return $this->statut; }
    public function setStatut(string $v): self { $this->statut = $v; return $this; }
    public function getDateResolution(): ?\DateTimeImmutable { return $this->dateResolution; }
    public function setDateResolution(?\DateTimeImmutable $v): self { $this->dateResolution = $v; return $this; }
}