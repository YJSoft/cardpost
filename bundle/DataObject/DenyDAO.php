<?php
namespace Tunacan\Bundle\DataObject;

use DI\Attribute\Inject;

use Tunacan\Database\DataSourceInterface;
use Tunacan\Util\LoaderInterface;

class DenyDAO
{
    private $dataSource;
    #[Inject('database.query.loader')]
    private LoaderInterface $queryLoader;

    public function __construct(DataSourceInterface $dataSource)
    {
        $this->dataSource = $dataSource;
    }

    /**
     * @param DenyDTO $denyDTO
     * @return int
     * @throws \Exception
     */
    public function insertDeny(DenyDTO $denyDTO): int
    {
        $denyUID = null;
        try {
            $connection = $this->dataSource->getConnection();
            $stmt = $connection->prepare($this->queryLoader->load('insertDeny'));
            $stmt->bindValue(':card_uid', $denyDTO->getCardUID(), \PDO::PARAM_INT);
            $stmt->bindValue(':user_id', $denyDTO->getUserUID(), \PDO::PARAM_STR);
            $stmt->bindValue(':create_date', $denyDTO->getCreateDate()->format('Y-m-d H:i:s'), \PDO::PARAM_STR);
            $stmt->bindValue(':status', 1, \PDO::PARAM_INT);
            $stmt->execute();
            $error = $stmt->errorInfo();
            if ($error[0] !== '00000') {
                $error = "[{$error[0]}][{$error[1]}] {$error[2]}";
                throw new \PDOException($error);
            }
            $denyUID = $connection->lastInsertId();
        } catch (\Throwable $e) {
            throw $e;
        } finally {
            $connection = null;
        }
        return $denyUID;
    }

    /**
     * @param string $cardUID
     * @param string $userID
     * @return bool
     * @throws \Exception
     */
    public function checkDeny(string $cardUID, string $userID): bool
    {
        try {
            $connection = $this->dataSource->getConnection();
            $stmt = $connection->prepare($this->queryLoader->load('checkDeny'));
            $stmt->bindValue(':card_uid', $cardUID, \PDO::PARAM_INT);
            $stmt->bindValue(':user_id', $userID, \PDO::PARAM_STR);
            $stmt->bindValue(':status', 1, \PDO::PARAM_INT);
            $stmt->execute();
            $error = $stmt->errorInfo();
            if ($error[0] !== '00000') {
                $error = "[{$error[0]}][{$error[1]}] {$error[2]}";
                throw new \PDOException($error);
            }
            $connection = null;
            if ($stmt->rowCount() > 0) {
                return true;
            } else {
                return false;
            }
        } catch (\Throwable $e) {
            $connection = null;
            throw $e;
        }
    }
}