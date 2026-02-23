<?php
use App\Controllers\AuthController;
use App\Controllers\UserController;
use App\Middleware\AuthMiddleware;
use Slim\Factory\AppFactory;
use Dotenv\Dotenv;

require __DIR__ . '/../vendor/autoload.php';

// .env 로드
$dotenv = Dotenv::createImmutable(__DIR__ . '/..');
$dotenv->load();

$app = AppFactory::create();
$app->addBodyParsingMiddleware();

// [공개 API] 로그인
$app->post('/auth/login', [AuthController::class, 'login']);

// 보호된 API (JWT 인증 + Casbin 인가 필요)
$app->group('/api', function ($group) {
    $group->get('/users', [UserController::class, 'getAll']);
    $group->get('/users/{id:[0-9]+}', [UserController::class, 'getOne']);
    $group->post('/users', [UserController::class, 'create']);
    $group->put('/users/{id:[0-9]+}', [UserController::class, 'update']);
    $group->delete('/users/{id:[0-9]+}', [UserController::class, 'delete']);
})->add(new AuthMiddleware());

$app->run();
