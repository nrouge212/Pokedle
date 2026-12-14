<?php

namespace App\Controller;

use App\Entity\Pokemon;
use App\Repository\PokemonRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\Session\SessionInterface;
use Symfony\Component\Routing\Attribute\Route;

final class ClassicGameController extends AbstractController
{
    #[Route('/classique', name: 'app_game_classic', methods: ['GET', 'POST'])]
    public function index(
        Request $request,
        PokemonRepository $pokemonRepository,
        SessionInterface $session
    ): Response {
        if ($request->query->get('mode') === 'training') {
            $session->set('classic_training', true);
        } elseif ($request->query->get('mode') === 'daily') {
            $session->set('classic_training', false);
        }

        $isTraining = (bool) $session->get('classic_training', false);
        $allPokemons = $pokemonRepository->findAll();

        // Initialisation de la run Daily (100 pts par mode) si ce n'est pas l'entraînement
        if (!$isTraining && !$session->has('pokedle_run')) {
            $session->set('pokedle_run', [
                'classic' => ['done' => false, 'score' => 100, 'attempts' => 0, 'hints' => 0],
                'card' => ['done' => false, 'score' => 100, 'attempts' => 0, 'hints' => 0],
                'silhouette' => ['done' => false, 'score' => 100, 'attempts' => 0, 'hints' => 0],
            ]);
        }

        if (!$session->has('classic_target_id') && count($allPokemons) > 0) {
            $randomPokemon = $allPokemons[array_rand($allPokemons)];
            $session->set('classic_target_id', $randomPokemon->getId());
            $session->set('classic_attempts', []);
            $session->remove('classic_hint');
        }

        if (!$session->has('demo_coins')) {
            $session->set('demo_coins', 999);
        }

        $target = $pokemonRepository->find($session->get('classic_target_id'));
        $attemptIds = $session->get('classic_attempts', []);

        if ($request->isMethod('POST')) {
            $guessName = mb_strtolower(trim((string) $request->request->get('pokemon_name')));
            $guessedPokemon = $pokemonRepository->findOneBy(['name' => $guessName]);

            if ($guessedPokemon && !in_array($guessedPokemon->getId(), $attemptIds, true)) {
                array_unshift($attemptIds, $guessedPokemon->getId());
                $session->set('classic_attempts', $attemptIds);

                // Gestion des points uniquement en mode Daily / classement
                if (!$isTraining && $target && $session->has('pokedle_run')) {
                    $run = $session->get('pokedle_run');
                    $run['classic']['attempts'] = ($run['classic']['attempts'] ?? 0) + 1;

                    if ($guessedPokemon->getId() === $target->getId()) {
                        $run['classic']['done'] = true;
                    } else {
                        $run['classic']['score'] = max(0, ($run['classic']['score'] ?? 100) - 15);
                    }

                    $session->set('pokedle_run', $run);
                }
            }

            return $this->redirectToRoute('app_game_classic');
        }

        $attempts = [];
        $won = false;

        foreach ($attemptIds as $id) {
            $guess = $pokemonRepository->find($id);
            if ($guess && $target) {
                if ($guess->getId() === $target->getId()) {
                    $won = true;
                }
                $attempts[] = $this->comparePokemons($guess, $target);
            }
        }

        $pokemonsJson = array_map(static fn (Pokemon $p): array => [
            'name' => $p->getName(),
            'image' => $p->getImage(),
        ], $allPokemons);

        return $this->render('classic_game/index.html.twig', [
            'attempts' => $attempts,
            'latest_attempt' => $attempts[0] ?? null,
            'won' => $won,
            'is_training' => $isTraining,
            'coins' => $this->getCurrentCoins($session),
            'unlocked_hint' => $session->get('classic_hint'),
            'pokemons_json' => $pokemonsJson,
        ]);
    }

    #[Route('/classique/entrainement', name: 'app_game_classic_training', methods: ['GET'])]
    public function startTraining(PokemonRepository $pokemonRepository, SessionInterface $session): Response
    {
        $session->set('classic_training', true);
        $session->remove('classic_target_id');
        $session->remove('classic_attempts');
        $session->remove('classic_hint');

        $allPokemons = $pokemonRepository->findAll();
        if (count($allPokemons) > 0) {
            $randomPokemon = $allPokemons[array_rand($allPokemons)];
            $session->set('classic_target_id', $randomPokemon->getId());
            $session->set('classic_attempts', []);
        }

        return $this->redirectToRoute('app_game_classic');
    }

    #[Route('/classique/rejouer', name: 'app_game_classic_replay', methods: ['GET'])]
    public function replayTraining(PokemonRepository $pokemonRepository, SessionInterface $session): Response
    {
        $currentId = $session->get('classic_target_id');
        $allPokemons = $pokemonRepository->findAll();

        $session->remove('classic_hint');
        $session->set('classic_attempts', []);

        if (count($allPokemons) > 0) {
            $candidates = array_values(array_filter(
                $allPokemons,
                static fn (Pokemon $p): bool => $p->getId() !== $currentId
            ));
            $pool = count($candidates) > 0 ? $candidates : $allPokemons;
            $nextPokemon = $pool[array_rand($pool)];
            $session->set('classic_target_id', $nextPokemon->getId());
        }

        return $this->redirectToRoute('app_game_classic');
    }

    #[Route('/classique/indice', name: 'app_game_classic_hint', methods: ['POST'])]
    public function buyHint(
        PokemonRepository $pokemonRepository,
        SessionInterface $session,
        EntityManagerInterface $entityManager
    ): Response {
        $isTraining = (bool) $session->get('classic_training', false);
        $cost = 60;
        $coins = $this->getCurrentCoins($session);
        $target = $pokemonRepository->find($session->get('classic_target_id'));

        if ($target && !$session->has('classic_hint') && ($isTraining || $coins >= $cost)) {
            if (!$isTraining) {
                $this->deductCoins($session, $entityManager, $cost);

                if ($session->has('pokedle_run')) {
                    $run = $session->get('pokedle_run');
                    $run['classic']['hints'] = ($run['classic']['hints'] ?? 0) + 1;
                    $run['classic']['score'] = max(0, ($run['classic']['score'] ?? 100) - 10);
                    $session->set('pokedle_run', $run);
                }
            }

            $types = $this->extractTypeNames($target);
            $firstType = ucfirst($types[0] ?? 'Inconnu');
            $habitat = ucfirst((string) ($target->getHabitat() ?? 'Inconnu'));
            $session->set('classic_hint', sprintf('Type 1 : %s | Habitat : %s', $firstType, $habitat));
        }

        return $this->redirectToRoute('app_game_classic');
    }

    #[Route('/classique/reset', name: 'app_game_classic_reset', methods: ['GET'])]
    public function reset(SessionInterface $session): Response
    {
        $session->remove('classic_target_id');
        $session->remove('classic_attempts');
        $session->remove('classic_hint');

        return $this->redirectToRoute('app_game_classic');
    }

    private function comparePokemons(Pokemon $guess, Pokemon $target): array
    {
        $guessTypes = $this->extractTypeNames($guess);
        $targetTypes = $this->extractTypeNames($target);

        $guessType1 = $guessTypes[0] ?? 'Aucun';
        $guessType2 = $guessTypes[1] ?? 'Aucun';
        $targetType1 = $targetTypes[0] ?? 'Aucun';
        $targetType2 = $targetTypes[1] ?? 'Aucun';

        $guessHabitat = $guess->getHabitat() ?? 'Inconnu';
        $targetHabitat = $target->getHabitat() ?? 'Inconnu';

        $guessHeight = (float) $guess->getHeight();
        $targetHeight = (float) $target->getHeight();

        $guessWeight = (float) $guess->getWeight();
        $targetWeight = (float) $target->getWeight();

        return [
            'pokemon' => $guess,
            'type1' => [
                'value' => ucfirst($guessType1),
                'status' => $this->typeStatus($guessType1, $targetType1, $targetTypes),
            ],
            'type2' => [
                'value' => ucfirst($guessType2),
                'status' => $this->typeStatus($guessType2, $targetType2, $targetTypes),
            ],
            'habitat' => [
                'value' => ucfirst($guessHabitat),
                'status' => $guessHabitat === $targetHabitat ? 'correct' : 'wrong',
            ],
            'color' => [
                'value' => ucfirst((string) $guess->getColor()),
                'status' => $guess->getColor() === $target->getColor() ? 'correct' : 'wrong',
            ],
            'evolution' => [
                'value' => (string) $guess->getEvolutionStage(),
                'arrow' => $this->compareArrow($guess->getEvolutionStage(), $target->getEvolutionStage()),
                'status' => $guess->getEvolutionStage() === $target->getEvolutionStage() ? 'correct' : 'wrong',
            ],
            'height' => [
                'value' => $this->formatHeight($guessHeight),
                'arrow' => $this->compareArrow($guessHeight, $targetHeight),
                'status' => abs($guessHeight - $targetHeight) < 0.001 ? 'correct' : 'wrong',
            ],
            'weight' => [
                'value' => rtrim(rtrim(number_format($guessWeight, 1, '.', ''), '0'), '.') . ' kg',
                'arrow' => $this->compareArrow($guessWeight, $targetWeight),
                'status' => abs($guessWeight - $targetWeight) < 0.01 ? 'correct' : 'wrong',
            ],
        ];
    }

    private function formatHeight(float $meters): string
    {
        $whole = (int) floor($meters);
        $cm = (int) round(($meters - $whole) * 100);

        return sprintf('%dm%02d', $whole, $cm);
    }

    private function compareArrow(float|int $guess, float|int $target): string
    {
        if ($guess < $target) {
            return '↑';
        }
        if ($guess > $target) {
            return '↓';
        }

        return '';
    }

    private function extractTypeNames(Pokemon $pokemon): array
    {
        $names = [];
        foreach ($pokemon->getTypes() as $type) {
            $names[] = $type->getName();
        }

        return $names;
    }

    private function typeStatus(string $guessType, string $expectedType, array $allTargetTypes): string
    {
        if ($guessType === $expectedType) {
            return 'correct';
        }
        if ($guessType !== 'Aucun' && in_array($guessType, $allTargetTypes, true)) {
            return 'partial';
        }

        return 'wrong';
    }

    private function getCurrentCoins(SessionInterface $session): int
    {
        $user = $this->getUser();
        if ($user && method_exists($user, 'getMoney')) {
            return (int) $user->getMoney();
        }

        return (int) $session->get('demo_coins', 999);
    }

    private function deductCoins(SessionInterface $session, EntityManagerInterface $entityManager, int $cost): void
    {
        $user = $this->getUser();
        if ($user && method_exists($user, 'getMoney') && method_exists($user, 'setMoney')) {
            $user->setMoney((int) $user->getMoney() - $cost);
            $entityManager->flush();

            return;
        }

        $session->set('demo_coins', max(0, (int) $session->get('demo_coins', 999) - $cost));
    }
}
