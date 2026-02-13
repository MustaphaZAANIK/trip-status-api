<?php

namespace App\Service;

class TripStatusResolver
{
    // Ordre du cycle de vie d'un trajet
    private const LIFECYCLE = [
        'CREATED'    => 0,
        'PICKED_UP'  => 1,
        'IN_TRANSIT' => 2,
        'DELIVERED'  => 3,
    ];

    /**
     * Déduit l'état courant d'un trajet à partir de ses événements.
     *
     * Hypothèses :
     *  - Dédoublonnage sur la paire type+timestamp
     *  - CANCELLED est final et prioritaire (écrase tout)
     *  - Le statut courant = le plus avancé dans le cycle de vie
     *  - started_at = premier événement chronologique
     *  - ended_at = timestamp de DELIVERED ou CANCELLED, null sinon
     */
    public function resolve(string $tripId, array $events): array
    {
        $unique = $this->deduplicate($events);

        // tri chrono
        usort($unique, fn($a, $b) => strtotime($a['at']) <=> strtotime($b['at']));

        if (empty($unique)) {
            return [
                'trip_id'          => $tripId,
                'status'           => 'CREATED',
                'started_at'       => null,
                'ended_at'         => null,
                'duration_minutes' => null,
            ];
        }

        $startedAt = $unique[0]['at'];

        // CANCELLED prioritaire
        $cancelled = $this->findByType($unique, 'CANCELLED');
        if ($cancelled !== null) {
            return [
                'trip_id'          => $tripId,
                'status'           => 'CANCELLED',
                'started_at'       => $startedAt,
                'ended_at'         => $cancelled['at'],
                'duration_minutes' => $this->diffMinutes($startedAt, $cancelled['at']),
            ];
        }

        // Statut le plus avancé
        $status = 'CREATED';
        foreach ($unique as $event) {
            $type = $event['type'];
            if (isset(self::LIFECYCLE[$type]) && self::LIFECYCLE[$type] > self::LIFECYCLE[$status]) {
                $status = $type;
            }
        }

        $endedAt  = null;
        $duration = null;

        if ($status === 'DELIVERED') {
            $endedAt  = $this->findByType($unique, 'DELIVERED')['at'];
            $duration = $this->diffMinutes($startedAt, $endedAt);
        }

        return [
            'trip_id'          => $tripId,
            'status'           => $status,
            'started_at'       => $startedAt,
            'ended_at'         => $endedAt,
            'duration_minutes' => $duration,
        ];
    }

    /**
     * Supprime les doublons (même type + même timestamp).
     */
    private function deduplicate(array $events): array
    {
        $seen   = [];
        $result = [];

        foreach ($events as $event) {
            $key = $event['type'] . '|' . $event['at'];
            if (!isset($seen[$key])) {
                $seen[$key] = true;
                $result[]   = $event;
            }
        }

        return $result;
    }

    private function findByType(array $events, string $type): ?array
    {
        foreach ($events as $event) {
            if ($event['type'] === $type) {
                return $event;
            }
        }
        return null;
    }

    private function diffMinutes(string $start, string $end): int
    {
        $diff = (new \DateTime($end))->getTimestamp() - (new \DateTime($start))->getTimestamp();
        return (int) round($diff / 60);
    }
}
