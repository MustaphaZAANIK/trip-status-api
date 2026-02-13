<?php

namespace App\Controller;

use App\Service\TripStatusResolver;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class TripController extends AbstractController
{
    #[Route('/trip/status', name: 'trip_status', methods: ['POST'])]
    public function resolveStatus(Request $request, TripStatusResolver $resolver): JsonResponse
    {
        $data = json_decode($request->getContent(), true);

        if (empty($data['trip_id']) || !isset($data['events']) || !is_array($data['events'])) {
            return $this->json(
                ['error' => 'trip_id (string) et events (array) sont requis.'],
                Response::HTTP_BAD_REQUEST
            );
        }

        $result = $resolver->resolve($data['trip_id'], $data['events']);

        return $this->json($result);
    }
}
