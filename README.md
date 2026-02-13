# Trip Status Service

Durée : 1h

## Hypothèses métier
- Les doublons sont identifiés par la combinaison `type + timestamp` (même type au même instant = doublon).
- Le statut courant correspond au plus avancé dans le cycle : CREATED > PICKED_UP > IN_TRANSIT > DELIVERED.
- CANCELLED est prioritaire et terminal : s'il apparaît, le trajet est annulé peu importe les autres événements.
- `started_at` = premier événement chronologiquement, `ended_at` = timestamp du DELIVERED ou CANCELLED.
- Sans événement exploitable, on retourne CREATED par défaut.

## Choix techniques
- Symfony 7 (skeleton) : léger et adapté pour une API stateless. Logique métier isolée dans `TripStatusResolver`, injectable et testable indépendamment du contrôleur.

## Cas limite non géré
- Événements temporellement incohérents (ex : DELIVERED à 10h suivi de PICKED_UP à 11h). On garde le statut le plus avancé sans détecter l'incohérence. En prod, il faudrait lever une alerte ou rejeter.

## À l'échelle
- Event sourcing avec un broker (Kafka ou RabbitMQ) et une projection matérialisée (Redis/PostgreSQL) pour éviter de recalculer le statut à chaque appel.
- WebSocket ou SSE pour le suivi temps réel côté client.
- Ajout d'un `carrier_id` pour partitionner le traitement par transporteur.
