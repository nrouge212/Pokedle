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

final class CardGameController extends AbstractController
{
    #[Route('/carte', name: 'app_game_card', methods: ['GET', 'POST'])]
    public function index(
        Request $request,
        PokemonRepository $pokemonRepository,
        SessionInterface $session
    ): Response {
        $allPokemons = $pokemonRepository->findAll();
        $playablePokemons = array_values(array_filter(
            $allPokemons,
            static fn (Pokemon $p): bool => $p->getCardImage() !== null && $p->getCardImage() !== ''
        ));

        if (count($playablePokemons) === 0) {
            $playablePokemons = $allPokemons;
        }

        if (!$session->has('card_target_id') && count($playablePokemons) > 0) {
            $randomPokemon = $playablePokemons[array_rand($playablePokemons)];
            $session->set('card_target_id', $randomPokemon->getId());
            $session->set('card_attempts', []);
            $session->remove('card_hint');
        }

        if (!$session->has('demo_coins')) {
            $session->set('demo_coins', 999);
        }

        $target = $pokemonRepository->find($session->get('card_target_id'));
        $attemptIds = $session->get('card_attempts', []);

        if ($request->isMethod('POST')) {
            $guessName = mb_strtolower(trim((string) $request->request->get('pokemon_name')));
            $guessedPokemon = $pokemonRepository->findOneBy(['name' => $guessName]);

            if ($guessedPokemon && !in_array($guessedPokemon->getId(), $attemptIds, true)) {
                array_unshift($attemptIds, $guessedPokemon->getId());
                $session->set('card_attempts', $attemptIds);
            }

            return $this->redirectToRoute('app_game_card');
        }

        $attempts = [];
        $won = false;

        foreach ($attemptIds as $id) {
            $guess = $pokemonRepository->find($id);
            if ($guess && $target) {
                $isMatch = $guess->getId() === $target->getId();
                if ($isMatch) {
                    $won = true;
                }
                $attempts[] = [
                    'pokemon' => $guess,
                    'correct' => $isMatch,
                ];
            }
        }

        $blurPx = $won ? 0.0 : max(0.0, 14.0 - (count($attempts) * 2.5));
        $scale = $won ? 1.0 : 1.65;

        $pokemonsJson = array_map(static fn (Pokemon $p): array => [
            'name' => $p->getName(),
            'image' => $p->getImage(),
        ], $allPokemons);

        return $this->render('card_game/index.html.twig', [
            'target' => $target,
            'attempts' => $attempts,
            'won' => $won,
            'blur_px' => number_format($blurPx, 1, '.', ''),
            'scale' => number_format($scale, 2, '.', ''),
            'coins' => $this->getCurrentCoins($session),
            'unlocked_hint' => $session->get('card_hint'),
            'pokemons_json' => $pokemonsJson,
        ]);
    }

    #[Route('/carte/indice', name: 'app_game_card_hint', methods: ['POST'])]
    public function buyHint(
        PokemonRepository $pokemonRepository,
        SessionInterface $session,
        EntityManagerInterface $entityManager
    ): Response {
        $cost = 60;
        $coins = $this->getCurrentCoins($session);
        $target = $pokemonRepository->find($session->get('card_target_id'));

        if ($target && !$session->has('card_hint') && $coins >= $cost) {
            $this->deductCoins($session, $entityManager, $cost);
            $types = $this->extractTypeNames($target);
            $firstType = ucfirst($types[0] ?? 'Inconnu');
            $gen = $target->getGeneration()?->getNumber() ?? '?';
            $session->set('card_hint', sprintf('Type : %s | Génération : %s', $firstType, $gen));
        }

        return $this->redirectToRoute('app_game_card');
    }

    #[Route('/carte/reset', name: 'app_game_card_reset', methods: ['GET'])]
    public function reset(SessionInterface $session): Response
    {
        $session->remove('card_target_id');
        $session->remove('card_attempts');
        $session->remove('card_hint');

        return $this->redirectToRoute('app_game_card');
    }

    private function extractTypeNames(Pokemon $pokemon): array
    {
        $names = [];
        $types = method_exists($pokemon, 'getTypes')
            ? $pokemon->getTypes()
            : $pokemon->getPokemonTypes();

        foreach ($types as $type) {
            $names[] = $type->getName();
        }

        return $names;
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