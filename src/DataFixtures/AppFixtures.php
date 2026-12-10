<?php

namespace App\DataFixtures;

use App\Entity\Categorie;
use App\Entity\Materiel;
use App\Entity\Pret;
use App\Entity\User;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Persistence\ObjectManager;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

class AppFixtures extends Fixture
{
    public function __construct(
        private readonly UserPasswordHasherInterface $hasher,
    ) {
    }

    public function load(ObjectManager $manager): void
    {
        // Comptes de test : tous avec le mot de passe "motdepasse", haché avant
        // d'être enregistré. Un tableau de rôles vide = simple élève (ROLE_USER
        // est ajouté automatiquement par User::getRoles()).
        $comptes = [
            'admin@gestmat.fr' => ['ROLE_ADMIN'],
            'gestion@gestmat.fr' => ['ROLE_GESTIONNAIRE'],
            'eleve@gestmat.fr' => [],
            'eleve2@gestmat.fr' => [],
        ];
        $users = [];
        foreach ($comptes as $email => $roles) {
            $user = new User();
            $user->setEmail($email);
            $user->setRoles($roles);
            $user->setPassword($this->hasher->hashPassword($user, 'motdepasse'));
            $manager->persist($user);
            $users[$email] = $user;
        }

        $categories = [];
        foreach (['Ordinateurs portables', 'Vidéoprojecteurs', 'Caméras', 'Kits Arduino'] as $nom) {
            $categorie = new Categorie();
            $categorie->setNom($nom);
            $manager->persist($categorie);
            $categories[$nom] = $categorie;
        }

        $materiels = [
            ['Ordinateur portable Dell Latitude 5440', 'Ordinateurs portables', 'Core i5, 16 Go de RAM, SSD 512 Go. Chargeur fourni.', '2024-09-02'],
            ['Ordinateur portable HP ProBook 450', 'Ordinateurs portables', 'Écran 15,6 pouces, pavé numérique.', '2023-01-16'],
            ['Ordinateur portable Lenovo ThinkPad E14', 'Ordinateurs portables', null, null],
            ['MacBook Air M2', 'Ordinateurs portables', 'Réservé en priorité à la section vidéo.', '2025-03-10'],
            ['Vidéoprojecteur Epson EB-W51', 'Vidéoprojecteurs', 'Câbles HDMI et VGA dans la housse.', '2022-11-21'],
            ['Vidéoprojecteur BenQ MW560', 'Vidéoprojecteurs', null, '2021-06-14'],
            ['Vidéoprojecteur portable Optoma ML750e', 'Vidéoprojecteurs', null, null],
            ['Caméra Sony HDR-CX405', 'Caméras', 'Carte SD 64 Go et batterie de rechange.', '2023-10-05'],
            ['Caméra GoPro Hero 12', 'Caméras', 'Avec caisson étanche et fixation casque.', null],
            ['Webcam Logitech C920', 'Caméras', null, '2024-02-28'],
            ['Kit Arduino Uno Starter', 'Kits Arduino', 'Carte Uno R3, breadboard, LED, résistances, capteurs.', '2024-09-20'],
            ['Kit Arduino Mega Robotique', 'Kits Arduino', null, null],
        ];

        $materielsParRef = [];
        foreach ($materiels as $i => [$nom, $nomCategorie, $description, $date]) {
            $materiel = new Materiel();
            $materiel->setNom($nom);
            $materiel->setReference(sprintf('MAT-%04d', $i + 1));
            $materiel->setDescription($description);
            $materiel->setDateAchat($date ? new \DateTimeImmutable($date) : null);
            $materiel->setCategorie($categories[$nomCategorie]);
            $manager->persist($materiel);
            $materielsParRef[$materiel->getReference()] = $materiel;
        }

        // Trois prêts : un rendu, un en cours, un en retard. Les dates sont
        // relatives à aujourd'hui pour que ces trois cas restent vrais quel
        // que soit le jour où les fixtures sont chargées.
        $prets = [
            // [référence, emprunteur, début, retour prévu, retour réel]
            'rendu' => ['MAT-0005', 'eleve2@gestmat.fr', '-20 days', '-13 days', '-14 days'],
            'en cours' => ['MAT-0001', 'eleve@gestmat.fr', '-3 days', '+4 days', null],
            'en retard' => ['MAT-0008', 'eleve@gestmat.fr', '-15 days', '-5 days', null],
        ];
        foreach ($prets as [$reference, $email, $debut, $retourPrevu, $retour]) {
            $pret = new Pret();
            $pret->setMateriel($materielsParRef[$reference]);
            $pret->setEmprunteur($users[$email]);
            $pret->setDateDebut(new \DateTimeImmutable('today '.$debut));
            $pret->setDateRetourPrevue(new \DateTimeImmutable('today '.$retourPrevu));
            $pret->setDateRetour($retour ? new \DateTimeImmutable('today '.$retour) : null);
            $manager->persist($pret);
        }

        $manager->flush();
    }
}
