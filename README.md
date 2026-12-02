# php-mvc

Composer 오토로딩 기반의 가벼운 PHP MVC 프로젝트입니다. 프레임워크 없이 동작합니다.

모든 작업은 터미널에서 진행합니다.

## 요구 사항

- PHP 8.2 이상
- Composer 2.x
- Git

```bash
php -v
composer -V
git --version
```

## 처음부터 만들기

빈 폴더에서 시작해 이 저장소와 같은 상태를 만드는 과정입니다.

> vi 사용법: `:set paste` → `i`로 입력 모드 → 내용 붙여넣기 → `Esc` → `:wq`로 저장 후 종료
> (`:set paste`를 하지 않으면 붙여넣을 때 들여쓰기가 계단식으로 밀릴 수 있습니다.)

### 1. 프로젝트 폴더 만들기

```bash
mkdir php-mvc
cd php-mvc
git init
```

### 2. composer.json 생성

```bash
composer init \
  --name=app/php-mvc \
  --description="Minimal PHP MVC skeleton" \
  --type=project \
  --require="php:>=8.2" \
  --autoload=app/ \
  -n
```

옵션 없이 `composer init`만 실행하면 같은 항목을 대화형으로 묻습니다.

`composer init`은 네임스페이스를 패키지 이름에서 따와 `App\PhpMvc\`로 설정합니다. 이 프로젝트는 `App\`을 쓰므로 직접 수정합니다. 헬퍼 파일 자동 로드(`files`)와 개발 서버 스크립트(`scripts`)도 함께 추가합니다.

```bash
vi composer.json
```

```json
{
    "name": "app/php-mvc",
    "description": "Minimal PHP MVC skeleton",
    "type": "project",
    "require": {
        "php": ">=8.2"
    },
    "autoload": {
        "psr-4": {
            "App\\": "app/"
        },
        "files": [
            "app/helpers.php"
        ]
    },
    "scripts": {
        "serve": [
            "Composer\\Config::disableProcessTimeout",
            "php -S localhost:8000 -t public"
        ]
    },
    "config": {
        "sort-packages": true
    }
}
```

`scripts.serve`의 `disableProcessTimeout`은 Composer가 스크립트를 300초 뒤에 강제 종료하지 않도록 합니다.

### 3. 폴더와 빈 파일 만들기

```bash
mkdir -p public routes app/Core app/Controllers app/Models app/Views/home app/Views/users

touch .gitignore \
  public/index.php public/.htaccess \
  routes/web.php \
  app/helpers.php \
  app/Core/Router.php app/Core/Controller.php app/Core/View.php \
  app/Models/User.php \
  app/Controllers/HomeController.php app/Controllers/UserController.php \
  app/Views/layout.php app/Views/home/index.php app/Views/users/index.php
```

### 4. 파일 내용 작성

#### .gitignore

```bash
vi .gitignore
```

```gitignore
/vendor/
.env
```

#### 진입점

모든 요청은 `public/index.php` 하나로 들어옵니다.

```bash
vi public/index.php
```

```php
<?php

declare(strict_types=1);

use App\Core\Router;

require __DIR__ . '/../vendor/autoload.php';

define('BASE_PATH', dirname(__DIR__));

$router = new Router();
require BASE_PATH . '/routes/web.php';

$router->dispatch($_SERVER['REQUEST_METHOD'], $_SERVER['REQUEST_URI']);
```

Apache를 쓸 경우 요청을 `index.php`로 보내는 설정입니다. PHP 내장 서버만 쓴다면 비워둬도 됩니다.

```bash
vi public/.htaccess
```

```apache
RewriteEngine On
RewriteCond %{REQUEST_FILENAME} !-f
RewriteCond %{REQUEST_FILENAME} !-d
RewriteRule ^ index.php [QSA,L]
```

#### 라우트

```bash
vi routes/web.php
```

```php
<?php

use App\Controllers\HomeController;
use App\Controllers\UserController;

/** @var App\Core\Router $router */
$router->get('/', [HomeController::class, 'index']);
$router->get('/users', [UserController::class, 'index']);
$router->get('/users/{id}', [UserController::class, 'show']);
```

#### 헬퍼 함수

```bash
vi app/helpers.php
```

```php
<?php

declare(strict_types=1);

if (!function_exists('e')) {
    /** HTML 이스케이프 */
    function e(?string $value): string
    {
        return htmlspecialchars($value ?? '', ENT_QUOTES, 'UTF-8');
    }
}
```

#### Core

```bash
vi app/Core/Router.php
```

```php
<?php

declare(strict_types=1);

namespace App\Core;

class Router
{
    /** @var array<string, array<string, callable|array{class-string, string}>> */
    private array $routes = [];

    public function get(string $path, callable|array $handler): void
    {
        $this->add('GET', $path, $handler);
    }

    public function post(string $path, callable|array $handler): void
    {
        $this->add('POST', $path, $handler);
    }

    private function add(string $method, string $path, callable|array $handler): void
    {
        $this->routes[$method][$path] = $handler;
    }

    public function dispatch(string $method, string $uri): void
    {
        $path = rtrim(parse_url($uri, PHP_URL_PATH) ?: '/', '/') ?: '/';

        foreach ($this->routes[$method] ?? [] as $route => $handler) {
            $pattern = '#^' . preg_replace('#\{(\w+)\}#', '(?P<$1>[^/]+)', $route) . '$#';

            if (preg_match($pattern, $path, $matches)) {
                $params = array_filter($matches, 'is_string', ARRAY_FILTER_USE_KEY);
                $this->call($handler, $params);
                return;
            }
        }

        http_response_code(404);
        echo '404 Not Found';
    }

    private function call(callable|array $handler, array $params): void
    {
        if (is_array($handler)) {
            [$class, $action] = $handler;
            $handler = [new $class(), $action];
        }

        echo $handler(...$params);
    }
}
```

```bash
vi app/Core/Controller.php
```

```php
<?php

declare(strict_types=1);

namespace App\Core;

abstract class Controller
{
    protected function view(string $name, array $data = []): string
    {
        return View::render($name, $data);
    }

    protected function json(mixed $data, int $status = 200): string
    {
        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');
        return json_encode($data, JSON_UNESCAPED_UNICODE);
    }
}
```

```bash
vi app/Core/View.php
```

```php
<?php

declare(strict_types=1);

namespace App\Core;

use RuntimeException;

class View
{
    public static function render(string $name, array $data = [], ?string $layout = 'layout'): string
    {
        $content = self::capture($name, $data);

        return $layout === null
            ? $content
            : self::capture($layout, [...$data, 'content' => $content]);
    }

    private static function capture(string $name, array $data): string
    {
        $file = BASE_PATH . '/app/Views/' . str_replace('.', '/', $name) . '.php';

        if (!is_file($file)) {
            throw new RuntimeException("View not found: {$name}");
        }

        extract($data, EXTR_SKIP);
        ob_start();
        require $file;
        return (string) ob_get_clean();
    }
}
```

#### Model

```bash
vi app/Models/User.php
```

```php
<?php

declare(strict_types=1);

namespace App\Models;

/**
 * 예제용 모델. 나중에 PDO 등 실제 DB 연동으로 교체하세요.
 */
class User
{
    private const DATA = [
        1 => ['id' => 1, 'name' => '홍길동', 'email' => 'hong@example.com'],
        2 => ['id' => 2, 'name' => '김철수', 'email' => 'kim@example.com'],
    ];

    public static function all(): array
    {
        return array_values(self::DATA);
    }

    public static function find(int $id): ?array
    {
        return self::DATA[$id] ?? null;
    }
}
```

#### Controller

```bash
vi app/Controllers/HomeController.php
```

```php
<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;

class HomeController extends Controller
{
    public function index(): string
    {
        return $this->view('home.index', ['title' => 'PHP MVC']);
    }
}
```

```bash
vi app/Controllers/UserController.php
```

```php
<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Models\User;

class UserController extends Controller
{
    public function index(): string
    {
        return $this->view('users.index', [
            'title' => '사용자 목록',
            'users' => User::all(),
        ]);
    }

    public function show(string $id): string
    {
        $user = User::find((int) $id);

        if ($user === null) {
            return $this->json(['error' => 'User not found'], 404);
        }

        return $this->json($user);
    }
}
```

#### View

```bash
vi app/Views/layout.php
```

```php
<!doctype html>
<html lang="ko">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($title ?? 'App') ?></title>
</head>
<body>
    <nav><a href="/">Home</a> | <a href="/users">Users</a></nav>
    <main><?= $content ?></main>
</body>
</html>
```

```bash
vi app/Views/home/index.php
```

```php
<h1><?= e($title) ?></h1>
<p>Composer 기반 PHP MVC 프로젝트가 동작합니다.</p>
```

```bash
vi app/Views/users/index.php
```

```php
<h1><?= e($title) ?></h1>
<ul>
<?php foreach ($users as $user): ?>
    <li><a href="/users/<?= e((string) $user['id']) ?>"><?= e($user['name']) ?></a> (<?= e($user['email']) ?>)</li>
<?php endforeach; ?>
</ul>
```

### 5. 오토로더 생성

```bash
composer dump-autoload
```

`vendor/` 폴더와 `vendor/autoload.php`가 만들어집니다.

### 6. 실행 확인

```bash
composer serve
```

다른 터미널에서 확인합니다.

```bash
curl http://localhost:8000/
curl http://localhost:8000/users
curl http://localhost:8000/users/1
```

### 7. 첫 커밋

```bash
git add .
git commit -m "Initial MVC skeleton"
```

## 이미 만들어진 프로젝트 실행하기

저장소를 받아서 실행할 때는 다음만 하면 됩니다.

```bash
git clone https://github.com/cubitsnake/tmp-6b101cdfc9163.git php-mvc
cd php-mvc
composer install
composer serve
```

포트를 바꾸려면 PHP 내장 서버를 직접 실행합니다.

```bash
php -S localhost:9000 -t public
```

## 기본 라우트

| 메서드 | 경로 | 응답 |
|---|---|---|
| GET | `/` | 홈 페이지 (HTML) |
| GET | `/users` | 사용자 목록 (HTML) |
| GET | `/users/{id}` | 사용자 정보 (JSON), 없으면 404 |

## 폴더 구조

```
public/index.php     요청 진입점
routes/web.php       라우트 정의
app/Core/            Router, Controller, View
app/Controllers/     컨트롤러
app/Models/          모델
app/Views/           뷰 (layout.php가 공통 레이아웃)
app/helpers.php      전역 헬퍼 함수 (e() 등)
```

## 새 페이지 추가하기

`/about` 페이지를 추가하는 예시입니다.

**1. 라우트 등록**

```bash
cat >> routes/web.php <<'EOF'
$router->get('/about', [App\Controllers\AboutController::class, 'index']);
EOF
```

**2. 컨트롤러 생성**

```bash
cat > app/Controllers/AboutController.php <<'EOF'
<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;

class AboutController extends Controller
{
    public function index(): string
    {
        return $this->view('about.index', ['title' => 'About']);
    }
}
EOF
```

**3. 뷰 생성**

```bash
mkdir -p app/Views/about
cat > app/Views/about/index.php <<'EOF'
<h1><?= e($title) ?></h1>
<p>소개 페이지입니다.</p>
EOF
```

**4. 확인**

```bash
curl http://localhost:8000/about
```

`App\` 네임스페이스 아래 클래스는 PSR-4 규칙으로 자동 로드되므로 별도 명령이 필요 없습니다.

## 자주 쓰는 명령어

```bash
composer serve                 # 개발 서버 실행
composer dump-autoload         # composer.json의 autoload 설정을 바꾼 뒤 실행
composer require <패키지>      # 패키지 추가
composer validate              # composer.json 검사
php -l app/Controllers/X.php   # PHP 문법 검사
```

## 참고

- 뷰에서 변수를 출력할 때는 항상 `e()`로 감싸 HTML 이스케이프합니다.
- Apache를 쓸 경우 문서 루트를 `public/`으로 지정하면 `public/.htaccess`가 모든 요청을 `index.php`로 보냅니다.
- `app/Models/User.php`는 예제용 메모리 데이터입니다. 실제 DB를 쓰려면 PDO 연동으로 교체하세요.
