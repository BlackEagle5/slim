<?php
namespace App\Controllers;

use App\Database;
use Firebase\JWT\JWT;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;

class AuthController {
    private $secretKey;

    public function __construct() {
        // .env에서 시크릿 키 로드
        $this->secretKey = $_ENV['JWT_SECRET'] ?? 'default_secret';
    }

    public function login(Request $request, Response $response) {
        $data = $request->getParsedBody() ?? [];
        $username = $data['username'] ?? '';
        $password = $data['password'] ?? '';

        // 1. DB에서 유저 조회
        $db = Database::getConnection();
        $stmt = $db->prepare("SELECT * FROM users WHERE username = ?");
        $stmt->execute([$username]);
        $user = $stmt->fetch(\PDO::FETCH_ASSOC);

        // 2. 비밀번호 검증 (password_verify 사용)
        if (!$user || !password_verify($password, $user['password'])) {
            $response->getBody()->write(json_encode(["error" => "아이디 또는 비밀번호가 틀렸습니다."]));
            return $response->withStatus(401)->withHeader('Content-Type', 'application/json');
        }

        // 3. JWT 페이로드 작성
        $payload = [
            'iss' => 'my-api.com',        // 발행자
            'iat' => time(),               // 발행 시간
            'exp' => time() + (60 * 60),   // 만료 시간 (1시간 후)
            'sub' => $user['id'],          // 유저 고유 ID
            'role' => $user['role']        // Casbin 권한 체크에 쓰일 역할
        ];

        // 4. 토큰 생성 (HS256 알고리즘 사용)
        $jwt = JWT::encode($payload, $this->secretKey, 'HS256');

        $response->getBody()->write(json_encode([
            "message" => "로그인 성공",
            "access_token" => $jwt,
            "token_type" => "Bearer",
            "expires_in" => 3600
        ]));

        return $response->withHeader('Content-Type', 'application/json');
    }
}
