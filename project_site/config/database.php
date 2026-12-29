
<?php

class Database
{
    private $host = "localhost";
    private $dbname = "saritrack";
    private $username = "saritrack_user";
    private $password = "SaritrackNew2026!";

    public function connect()
    {
        try {
            $connection = new PDO(
                "mysql:host={$this->host};dbname={$this->dbname};charset=utf8mb4",
                $this->username,
                $this->password
            );

            $connection->setAttribute(
                PDO::ATTR_ERRMODE,
                PDO::ERRMODE_EXCEPTION
            );

            $connection->setAttribute(
                PDO::ATTR_DEFAULT_FETCH_MODE,
                PDO::FETCH_ASSOC
            );

            return $connection;

        } catch (PDOException $e) {
            error_log($e->getMessage());
            die("Database connection failed.");
        }
    }
}
