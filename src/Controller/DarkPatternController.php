<?php

namespace App\Controller;

use App\Entity\DarkPattern;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class DarkPatternController extends AbstractController
{
    #[Route('/dark/pattern', name: 'app_dark_pattern')]
    public function index(EntityManagerInterface $entityManager): Response
    {
        $repository = $entityManager->getRepository(DarkPattern::class);

        $patterns = $repository->findAll();

        return $this->render('dark_pattern/index.html.twig', [
            'patterns' => $patterns,
        ]);
    }
}
