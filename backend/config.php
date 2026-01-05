<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}


class Database
{
    private $host = "localhost";
    private $db_name = "web_project";
    private $username = "root";
    private $password = "126040275";
    public $conn;

    public function getConnection()
    {
        $this->conn = null;
        try {
            $dsn = "mysql:host=" . $this->host;
            if ($this->db_name) {
                $dsn .= ";dbname=" . $this->db_name;
            }
            $this->conn = new PDO($dsn, $this->username, $this->password);
            $this->conn->exec("set names utf8");
        } catch (PDOException $exception) {
            $this->conn = null;
        }
        return $this->conn;
    }
}

function sendResponse($statusCode, $message, $data = null)
{
    http_response_code($statusCode);
    header('Content-Type: application/json');
    $response = ['message' => $message];
    if ($data !== null) {
        $response['data'] = $data;
    }
    echo json_encode($response);
    exit();
}
