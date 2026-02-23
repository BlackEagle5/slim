<?php
namespace App\Controllers;

use App\Database;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;

class UserController {
    
    // 헬퍼: JSON 응답 생성
    private function json(Response $response, $data, $status = 200) {
        $response->getBody()->write(json_encode($data));
        return $response->withHeader('Content-Type', 'application/json')->withStatus($status);
    }

    // 1. 전체 조회 (GET /api/users)
    public function getAll(Request $request, Response $response) {
        $db = Database::getConnection();
        $users = $db->query("SELECT id, username, role, created_at FROM users")->fetchAll(\PDO::FETCH_ASSOC);
        return $this->json($response, $users);
    }

    // 2. 단일 조회 (GET /api/users/{id})
    public function getOne(Request $request, Response $response, array $args) {
        $db = Database::getConnection();
        $stmt = $db->prepare("SELECT id, username, role FROM users WHERE id = ?");
        $stmt->execute([$args['id']]);
        $user = $stmt->fetch(\PDO::FETCH_ASSOC);

        if (!$user) return $this->json($response, ["error" => "User not found"], 404);
        return $this->json($response, $user);
    }

    // 3. 사용자 생성 (POST /api/users)
    public function create(Request $request, Response $response) {
        $data = $request->getParsedBody();
        $db = Database::getConnection();
        
        $stmt = $db->prepare("INSERT INTO users (username, password, role) VALUES (?, ?, ?)");
        $hashedPassword = password_hash($data['password'], PASSWORD_DEFAULT);
        $stmt->execute([$data['username'], $hashedPassword, $data['role'] ?? 'user']);

        return $this->json($response, ["id" => $db->lastInsertId(), "message" => "User created"], 201);
    }

    // 4. 사용자 수정 (PUT /api/users/{id})
    public function update(Request $request, Response $response, array $args) {
        $data = $request->getParsedBody();
        $db = Database::getConnection();
        
        $stmt = $db->prepare("UPDATE users SET username = ?, role = ? WHERE id = ?");
        $stmt->execute([$data['username'], $data['role'], $args['id']]);

        return $this->json($response, ["message" => "User updated"]);
    }

    // 5. 사용자 삭제 (DELETE /api/users/{id})
    public function delete(Request $request, Response $response, array $args) {
        $db = Database::getConnection();
        $stmt = $db->prepare("DELETE FROM users WHERE id = ?");
        $stmt->execute([$args['id']]);

        return $this->json($response, ["message" => "User deleted"]);
    }
}
