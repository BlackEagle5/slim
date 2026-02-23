<?php
namespace App\Middleware;

use Casbin\Enforcer;
use Firebase\JWT\JWT;
use Firebase\JWT\Key;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use Psr\Http\Server\RequestHandlerInterface as Handler;
use Slim\Psr7\Response as SlimResponse;

class AuthMiddleware {
    private $enforcer;
    private $jwtSecret;

    public function __construct() {
        $this->jwtSecret = $_ENV['JWT_SECRET'];
        // Casbin 설정 로드
        $this->enforcer = new Enforcer(
            __DIR__ . '/../Config/model.conf', 
            __DIR__ . '/../Config/policy.csv'
        );
    }

    public function __invoke(Request $request, Handler $handler): Response {
        // 1. Authorization 헤더 확인
        $authHeader = $request->getHeaderLine('Authorization');
        if (!$authHeader || !preg_match('/Bearer\s(\S+)/', $authHeader, $matches)) {
            return $this->unauthorizedResponse("토큰이 필요합니다.");
        }

        $token = $matches[1];

        try {
            // 2. JWT 검증 및 해석
            $decoded = JWT::decode($token, new Key($this->jwtSecret, 'HS256'));
            
            // 토큰 정보를 Request 속성에 저장 (컨트롤러에서 사용 가능)
            $request = $request->withAttribute('user_id', $decoded->sub)
                               ->withAttribute('user_role', $decoded->role);

            // 3. Casbin 권한 체크 (인가)
            $sub = $decoded->role;              // 주체 (역할)
            $obj = $request->getUri()->getPath(); // 객체 (경로)
            $act = $request->getMethod();       // 행위 (GET, POST 등)

            if (!$this->enforcer->enforce($sub, $obj, $act)) {
                return $this->forbiddenResponse("해당 요청에 대한 권한이 없습니다.");
            }

        } catch (\Exception $e) {
            return $this->unauthorizedResponse("유효하지 않거나 만료된 토큰입니다.");
        }

        // 모든 통과 시 다음 핸들러(컨트롤러)로 이동
        return $handler->handle($request);
    }

    private function unauthorizedResponse($message) {
        $response = new SlimResponse();
        $response->getBody()->write(json_encode(["error" => "Unauthorized", "message" => $message]));
        return $response->withStatus(401)->withHeader('Content-Type', 'application/json');
    }

    private function forbiddenResponse($message) {
        $response = new SlimResponse();
        $response->getBody()->write(json_encode(["error" => "Forbidden", "message" => $message]));
        return $response->withStatus(403)->withHeader('Content-Type', 'application/json');
    }
}
