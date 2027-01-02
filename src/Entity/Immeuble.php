<?php
namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
class Immeuble
{
    #[ORM\Id, ORM\GeneratedValue, ORM\Column]
    private ?int $id = null;
    #[ORM\Column(length: 180)]
    private string $adresse = '';
    #[ORM\Column]
    private int $nombreEtages = 0;

    public function getId(): ?int { return $this->id; }
    public function getAdresse(): string { return $this->adresse; }
    public function setAdresse(string $v): self { $this->adresse = trim($v); return $this; }
    public function getNombreEtages(): int { return $this->nombreEtages; }
    public function setNombreEtages(int $v): self { $this->nombreEtages = $v; return $this; }
}