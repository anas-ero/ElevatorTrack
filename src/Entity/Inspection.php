<?php
namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
class Inspection
{
    #[ORM\Id, ORM\GeneratedValue, ORM\Column]
    private ?int $id = null;
    #[ORM\ManyToOne(targetEntity: Ascenseur::class)]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private ?Ascenseur $ascenseur = null;
    #[ORM\Column(type: 'date_immutable')]
    private ?\DateTimeImmutable $dateInspection = null;
    #[ORM\Column(length: 30)]
    private string $resultat = 'CONFORME';
    #[ORM\Column(type: 'text', nullable: true)]
    private ?string $observations = null;

    public function getId(): ?int { return $this->id; }
    public function getAscenseur(): ?Ascenseur { return $this->ascenseur; }
    public function setAscenseur(?Ascenseur $v): self { $this->ascenseur = $v; return $this; }
    public function getDateInspection(): ?\DateTimeImmutable { return $this->dateInspection; }
    public function setDateInspection(?\DateTimeImmutable $v): self { $this->dateInspection = $v; return $this; }
    public function getResultat(): string { return $this->resultat; }
    public function setResultat(string $v): self { $this->resultat = $v; return $this; }
    public function getObservations(): ?string { return $this->observations; }
    public function setObservations(?string $v): self { $this->observations = $v; return $this; }
}