<?php

namespace App\Command;

use App\Repository\PokemonRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

#[AsCommand(name: 'app:import-cards', description: 'Remplit la colonne card_image depuis TCGdex')]
class ImportPokemonCardsCommand extends Command
{
    public function __construct(
        private PokemonRepository $pokemonRepository,
        private EntityManagerInterface $entityManager
    ) {
        parent::__construct();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $pokemons = $this->pokemonRepository->findAll();
        $context = stream_context_create(['http' => ['ignore_errors' => true, 'timeout' => 5]]);
        $updated = 0;

        foreach ($pokemons as $pokemon) {
            if ($pokemon->getCardImage()) {
                continue;
            }

            $url = 'https://api.tcgdex.net/v2/fr/cards?name=' . rawurlencode((string) $pokemon->getName());
            $raw = @file_get_contents($url, false, $context);
            $cards = $raw ? json_decode($raw, true) : [];

            if (is_array($cards)) {
                foreach ($cards as $card) {
                    if (!empty($card['image'])) {
                        $pokemon->setCardImage($card['image'] . '/high.webp');
                        $updated++;
                        break;
                    }
                }
            }

            if ($updated > 0 && $updated % 20 === 0) {
                $this->entityManager->flush();
                $output->writeln("$updated cartes enregistrées...");
            }
        }

        $this->entityManager->flush();
        $output->writeln("Terminé : $updated cartes ajoutées en base.");

        return Command::SUCCESS;
    }
}