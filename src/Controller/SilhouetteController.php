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

class SilhouetteController extends AbstractController
{
    #[Route('/silhouette', name: 'app_silhouette', methods: ['GET', 'POST'])]
    public function index(
        Request $request,
        PokemonRepository $pokemonRepository,
        SessionInterface $session
    ): Response {
        // Récupération de tous les Pokémon pour l'autocomplétion
        $allPokemons = $pokemonRepository->findAll();

        // Initialisation des pièces
        if (!$session->has('demo_coins')) {
            $session->set('demo_coins', 999);
        }

        // Récupération du Pokémon actuel
        $pokemonId = $session->get('silhouette_pokemon_id');

        $pokemon = $pokemonId
            ? $pokemonRepository->find($pokemonId)
            : null;

        // Sélection d'un Pokémon si nécessaire
        if (!$pokemon || !$pokemon->getImage()) {
            $pokemon = $pokemonRepository->findRandomWithImage();

            if (!$pokemon) {
                throw $this->createNotFoundException(
                    'Aucun Pokémon avec une image disponible.'
                );
            }

            $session->set('silhouette_pokemon_id', $pokemon->getId());
            $session->remove('silhouette_hint');
        }
        $won = false;
        // Vérification de la réponse
        if ($request->isMethod('POST')) {
            $answer = trim((string) $request->request->get('answer', ''));

            if (
                $answer !== ''
                && mb_strtolower($answer) === mb_strtolower($pokemon->getName() ?? '')
            ) {
                // Bonne réponse : nouveau Pokémon
                $nextPokemon = $pokemonRepository->findRandomWithImage(
                    $pokemon->getId()
                );

                if ($nextPokemon) {
                    $session->set('silhouette_pokemon_id', $nextPokemon->getId());
                    $session->remove('silhouette_hint');
                }

                $this->addFlash('success', 'Bonne réponse ! Bien joué !');

                return $this->redirectToRoute('app_silhouette');
            }

            $this->addFlash('error', 'Mauvaise réponse ! Réessaie.');

            return $this->redirectToRoute('app_silhouette');
        }

        // Préparation des Pokémon pour le JavaScript
        $pokemonsJson = array_map(
            static fn (Pokemon $p): array => [
                'name' => $p->getName(),
                'image' => $p->getImage(),
            ],
            $allPokemons
        );

        return $this->render('silhouette/index.html.twig', [
            'pokemon' => $pokemon,
            'coins' => $this->getCurrentCoins($session),
            'unlocked_hint' => $session->get('silhouette_hint'),
            'pokemons_json' => $pokemonsJson,
        ]);
    }
    

    #[Route('/silhouette/indice', name: 'app_silhouette_hint', methods: ['POST'])]
    public function buyHint(
        PokemonRepository $pokemonRepository,
        SessionInterface $session,
        EntityManagerInterface $entityManager
    ): Response {
        $cost = 60;
        $coins = $this->getCurrentCoins($session);

        $pokemon = $pokemonRepository->find(
            $session->get('silhouette_pokemon_id')
        );

        if (
            $pokemon
            && !$session->has('silhouette_hint')
            && $coins >= $cost
        ) {
            $this->deductCoins($session, $entityManager, $cost);

            $types = $this->extractTypeNames($pokemon);

            $firstType = ucfirst($types[0] ?? 'Inconnu');
            $habitat = ucfirst((string) ($pokemon->getHabitat() ?? 'Inconnu'));

            $hint = sprintf(
                'Type 1 : %s | Habitat : %s',
                $firstType,
                $habitat
            );

            $session->set('silhouette_hint', $hint);
        }

        return $this->redirectToRoute('app_silhouette');
    }

    #[Route('/silhouette/reset', name: 'app_silhouette_reset', methods: ['GET'])]
    public function reset(SessionInterface $session): Response
    {
        $session->remove('silhouette_pokemon_id');
        $session->remove('silhouette_hint');

        return $this->redirectToRoute('app_silhouette');
    }

    private function extractTypeNames(Pokemon $pokemon): array
    {
        $names = [];

        foreach ($pokemon->getTypes() as $type) {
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

    private function deductCoins(
        SessionInterface $session,
        EntityManagerInterface $entityManager,
        int $cost
    ): void {
        $user = $this->getUser();

        if (
            $user
            && method_exists($user, 'getMoney')
            && method_exists($user, 'setMoney')
        ) {
            $user->setMoney((int) $user->getMoney() - $cost);
            $entityManager->flush();

            return;
        }

        $session->set(
            'demo_coins',
            max(0, (int) $session->get('demo_coins', 999) - $cost)
        );
    }
}