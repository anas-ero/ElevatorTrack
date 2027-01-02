<?php
namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
class Ascenseur
{
    #[ORM\Id, ORM\GeneratedValue, ORM\Column]
    private ?int $id = null;
    #[ORM\Column(length: 100, unique: true)]
    private string $numeroSerie = '';
    #[ORM\Column(length: 120)]
    private string $marque = '';
    #[ORM\Column]
    private int $chargeMaximale = 0;
    #[ORM\Column(type: 'date_immutable')]
    private ?\DateTimeImmutable $dateMiseEnService = null;
    #[ORM\ManyToOne(targetEntity: Immeuble::class)]
    #[ORM\JoinColumn(nullable: false, onDelete: 'RESTRICT')]
    private ?Immeuble $immeuble = null;

    public function getId(): ?int { return $this->id; }
    public function getNumeroSerie(): string { return $this->numeroSerie; }
    public function setNumeroSerie(string $v): self { $this->numeroSerie = trim($v); return $this; }
    public function getMarque(): string { return $this->marque; }
    public function setMarque(string $v): self { $this->marque = trim($v); return $this; }
    public function getChargeMaximale(): int { return $this->chargeMaximale; }
    public function setChargeMaximale(int $v): self { $this->chargeMaximale = $v; return $this; }
    public function getDateMiseEnService(): ?\DateTimeImmutable { return $this->dateMiseEnService; }
    public function setDateMiseEnService(?\DateTimeImmutable $v): self { $this->dateMiseEnService = $v; return $this; }
    public function getImmeuble(): ?Immeuble { return $this->immeuble; }
    public function setImmeuble(?Immeuble $v): self { $this->immeuble = $v; return $this; }
}