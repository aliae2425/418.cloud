<?php

namespace App\Doctrine;

use Doctrine\Bundle\DoctrineBundle\Attribute\AsMiddleware;
use Doctrine\DBAL\Driver;
use Doctrine\DBAL\Driver\Connection;
use Doctrine\DBAL\Driver\Middleware;
use Doctrine\DBAL\Driver\Middleware\AbstractDriverMiddleware;

/**
 * WAL : les lectures ne bloquent pas l'écriture de l'admin.
 * busy_timeout : une écriture concurrente attend au lieu d'échouer.
 */
#[AsMiddleware]
final class PragmaSqlite implements Middleware
{
    public function wrap(Driver $driver): Driver
    {
        return new class($driver) extends AbstractDriverMiddleware {
            public function connect(array $params): Connection
            {
                $connexion = parent::connect($params);
                $connexion->exec('PRAGMA journal_mode=WAL');
                $connexion->exec('PRAGMA busy_timeout=5000');

                return $connexion;
            }
        };
    }
}
