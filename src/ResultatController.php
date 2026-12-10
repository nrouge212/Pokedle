<?php

namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class ResultatController extends AbstractController
{
    #[Route('/resultat', name: 'app_resultat')]
    public function index(Request $request): Response
    {
        $session = $request->getSession();
        $run = $session->get('pokedle_run', [
            'classic' => ['done' => false, 'score' => 0],
            'card' => ['done' => false, 'score' => 0],
            'silhouette' => ['done' => false, 'score' => 0],
        ]);

        $score1 = $run['classic']['score'];
        $score2 = $run['card']['score'];
        $score3 = $run['silhouette']['score'];
        $total = $score1 + $score2 + $score3;

        $modesReussis = ($run['classic']['done'] ? 1 : 0)
            + ($run['card']['done'] ? 1 : 0)
            + ($run['silhouette']['done'] ? 1 : 0);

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
