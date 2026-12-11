<?php

namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class ResultatController extends AbstractController
{
    #[Route('/resultat', name: 'app_resultat', methods: ['GET'])]
    public function index(Request $request): Response
    {
        $session = $request->getSession();
        $run = $session->get('pokedle_run', [
            'classic' => ['done' => false, 'score' => 0],
            'card' => ['done' => false, 'score' => 0],
            'silhouette' => ['done' => false, 'score' => 0],
        ]);

        $score1 = (int) ($run['classic']['score'] ?? 0);
        $score2 = (int) ($run['card']['score'] ?? 0);
        $score3 = (int) ($run['silhouette']['score'] ?? 0);
        $total = $score1 + $score2 + $score3;

        $modesReussis = (!empty($run['classic']['done']) ? 1 : 0)
            + (!empty($run['card']['done']) ? 1 : 0)
            + (!empty($run['silhouette']['done']) ? 1 : 0);

        return $this->render('resultat/index.html.twig', [
            'run' => $run,
            'score1' => $score1,
            'score2' => $score2,
            'score3' => $score3,
            'total' => $total,
            'modesReussis' => $modesReussis,
        ]);
    }
}
