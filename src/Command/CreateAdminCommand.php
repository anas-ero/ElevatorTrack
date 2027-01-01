<?php

namespace App\Command;

use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

#[AsCommand(name: 'app:create-admin', description: 'Create the first ElevatorTrack administrator account.')]
class CreateAdminCommand extends Command
{
    public function __construct(
        private EntityManagerInterface $entityManager,
        private UserPasswordHasherInterface $passwordHasher
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this
            ->addArgument('email', InputArgument::REQUIRED, 'Administrator email')
            ->addArgument('nom', InputArgument::REQUIRED, 'Last name')
            ->addArgument('prenom', InputArgument::REQUIRED, 'First name');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $email = mb_strtolower(trim((string) $input->getArgument('email')));
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $output->writeln('<error>Invalid email address.</error>');
            return Command::INVALID;
        }
        if ($this->entityManager->getRepository(User::class)->findOneBy(['email' => $email])) {
            $output->writeln('<error>An account with this email already exists.</error>');
            return Command::FAILURE;
        }

        $question = new \\Symfony\\Component\\Console\\Question\\Question('Administrator password: ');
        $question->setHidden(true);
        $question->setHiddenFallback(false);
        $password = (string) $this->getHelper('question')->ask($input, $output, $question);
        if (mb_strlen($password) < 8) {
            $output->writeln('<error>Password must contain at least 8 characters.</error>');
            return Command::INVALID;
        }

        $admin = (new User())
            ->setEmail($email)
            ->setNom((string) $input->getArgument('nom'))
            ->setPrenom((string) $input->getArgument('prenom'))
            ->setRoles([User::ROLE_ADMIN]);

        $admin->setPassword($this->passwordHasher->hashPassword($admin, $password));
        $this->entityManager->persist($admin);
        $this->entityManager->flush();

        $output->writeln('<info>Administrator account created.</info>');
        return Command::SUCCESS;
    }
}
