<?php

namespace App\Controller;

use App\Repository\PokemonRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class SilhouetteController extends AbstractController
{
    #[Route('/silhouette', name: 'app_silhouette', methods: ['GET', 'POST'])]
    public function index(
        Request $request,
        PokemonRepository $pokemonRepository
    ): Response {

        $session = $request->getSession();

        // Récupération du Pokémon actuel
        $pokemonId = $session->get('silhouette_pokemon_id');

        $pokemon = $pokemonId
            ? $pokemonRepository->find($pokemonId)
            : null;

        // Si aucun Pokémon n'est enregistré, on en choisit un.
        if (!$pokemon || !$pokemon->getImage()) {

            $pokemon = $pokemonRepository->findRandomWithImage();

            if (!$pokemon) {
                throw $this->createNotFoundException(
                    'Aucun Pokémon avec une image disponible.'
                );
            }

            $session->set('silhouette_pokemon_id', $pokemon->getId());
        }

        // Vérification de la réponse
        if ($request->isMethod('POST')) {

            $answer = trim((string) $request->request->get('answer', ''));

            if (
                mb_strtolower($answer) ===
                mb_strtolower($pokemon->getName() ?? '')
                && $answer !== ''
            ) {

                // Bonne réponse : nouveau Pokémon
                $nextPokemon = $pokemonRepository->findRandomWithImage(
                    $pokemon->getId()
                );

                if ($nextPokemon) {
                    $session->set(
                        'silhouette_pokemon_id',
                        $nextPokemon->getId()
                    );
                }

                $this->addFlash('success', 'Bonne réponse ! Bien joué !');

                return $this->redirectToRoute('app_silhouette');
            }

            // Mauvaise réponse
            $this->addFlash('error', 'Mauvaise réponse ! Réessaie.');
        }

        return $this->render('silhouette/index.html.twig', [
            'pokemon' => $pokemon,
        ]);
    }
}
