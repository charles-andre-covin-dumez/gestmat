<?php

namespace App\Entity;

use App\Repository\PretRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity(repositoryClass: PretRepository::class)]
class Pret
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    // onDelete CASCADE : si on supprime un matériel, la base supprime aussi
    // son historique de prêts (sinon la suppression serait bloquée par la clé
    // étrangère et provoquerait une erreur 500).
    #[ORM\ManyToOne(inversedBy: 'prets')]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    #[Assert\NotNull]
    private ?Materiel $materiel = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false)]
    #[Assert\NotNull]
    private ?User $emprunteur = null;

    #[ORM\Column(type: Types::DATE_IMMUTABLE)]
    #[Assert\NotNull]
    private ?\DateTimeImmutable $dateDebut = null;

    #[ORM\Column(type: Types::DATE_IMMUTABLE)]
    #[Assert\NotNull]
    #[Assert\GreaterThan(propertyPath: 'dateDebut', message: 'La date de retour prévue doit être postérieure à la date de début.')]
    private ?\DateTimeImmutable $dateRetourPrevue = null;

    // Vide (null) tant que le matériel n'est pas rendu
    #[ORM\Column(type: Types::DATE_IMMUTABLE, nullable: true)]
    private ?\DateTimeImmutable $dateRetour = null;

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getMateriel(): ?Materiel
    {
        return $this->materiel;
    }

    public function setMateriel(?Materiel $materiel): static
    {
        $this->materiel = $materiel;

        return $this;
    }

    public function getEmprunteur(): ?User
    {
        return $this->emprunteur;
    }

    public function setEmprunteur(?User $emprunteur): static
    {
        $this->emprunteur = $emprunteur;

        return $this;
    }

    public function getDateDebut(): ?\DateTimeImmutable
    {
        return $this->dateDebut;
    }

    public function setDateDebut(?\DateTimeImmutable $dateDebut): static
    {
        $this->dateDebut = $dateDebut;

        return $this;
    }

    public function getDateRetourPrevue(): ?\DateTimeImmutable
    {
        return $this->dateRetourPrevue;
    }

    public function setDateRetourPrevue(?\DateTimeImmutable $dateRetourPrevue): static
    {
        $this->dateRetourPrevue = $dateRetourPrevue;

        return $this;
    }

    public function getDateRetour(): ?\DateTimeImmutable
    {
        return $this->dateRetour;
    }

    public function setDateRetour(?\DateTimeImmutable $dateRetour): static
    {
        $this->dateRetour = $dateRetour;

        return $this;
    }

    /**
     * Un prêt est en cours tant que le matériel n'a pas été rendu.
     */
    public function estEnCours(): bool
    {
        return null === $this->dateRetour;
    }

    /**
     * En retard : pas encore rendu alors que la date de retour prévue est passée.
     * Le jour même de la date prévue, le prêt n'est pas encore en retard.
     */
    public function estEnRetard(): bool
    {
        return $this->estEnCours()
            && null !== $this->dateRetourPrevue
            && $this->dateRetourPrevue < new \DateTimeImmutable('today');
    }

    /**
     * Nombre de jours de retard (0 si le prêt n'est pas en retard).
     */
    public function getJoursDeRetard(): int
    {
        if (!$this->estEnRetard()) {
            return 0;
        }

        return $this->dateRetourPrevue->diff(new \DateTimeImmutable('today'))->days;
    }
}
