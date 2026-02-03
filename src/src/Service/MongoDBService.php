<?php

namespace App\Service;

use MongoDB\Client;
use MongoDB\Database;
use MongoDB\Collection;

class MongoDBService
{
    private ?Client $client = null;
    private ?Database $database = null;
    private string $mongoUri;
    private string $mongoDb;

    public function __construct(string $mongoUri, string $mongoDb)
    {
        $this->mongoUri = $mongoUri;
        $this->mongoDb = $mongoDb;
    }

    private function getClient(): Client
    {
        if ($this->client === null) {
            $this->client = new Client($this->mongoUri);
        }
        return $this->client;
    }

    public function getDatabase(): Database
    {
        if ($this->database === null) {
            $this->database = $this->getClient()->selectDatabase($this->mongoDb);
        }
        return $this->database;
    }

    public function getCollection(string $name): Collection
    {
        return $this->getDatabase()->selectCollection($name);
    }

    public function logAction(string $action, array $details = []): void
    {
        try {
            $collection = $this->getCollection('logs');
            $collection->insertOne([
                'action' => $action,
                'details' => $details,
                'ip_address' => $_SERVER['REMOTE_ADDR'] ?? 'unknown',
                'user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? 'unknown',
                'timestamp' => new \MongoDB\BSON\UTCDateTime(),
            ]);
        } catch (\Exception $e) {
            error_log("Erreur MongoDB: " . $e->getMessage());
        }
    }

    public function getUserLogs(int $userId, int $limit = 50): array
    {
        try {
            $collection = $this->getCollection('logs');
            $cursor = $collection->find(
                ['details.user_id' => $userId],
                ['sort' => ['timestamp' => -1], 'limit' => $limit]
            );
            return iterator_to_array($cursor);
        } catch (\Exception $e) {
            return [];
        }
    }
}
