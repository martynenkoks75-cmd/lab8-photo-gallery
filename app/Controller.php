<?php
declare(strict_types=1);

final class GalleryController {
    private ?array $user;

    public function __construct(private GalleryModel $model) {
        $this->user = isset($_SESSION['user']) ? $model->user((int) $_SESSION['user']) : null;
    }

    public function dispatch(string $page): void {
        match ($page) {
            'index' => $this->gallery(), 'photo' => $this->photo(), 'upload' => $this->upload(),
            'edit' => $this->edit(), 'image' => $this->image(), 'manage' => $this->manage(),
            'login', 'register', 'recover' => $this->access($page), 'logout' => $this->logout()
        };
    }

    private function view(string $page, array $data = []): void {
        $user = $this->user;
        $csrf = $_SESSION['csrf'] ??= bin2hex(random_bytes(32));
        $notice = $_SESSION['notice'] ?? '';
        unset($_SESSION['notice']);
        extract($data, EXTR_SKIP);
        require __DIR__ . '/views/layout.php';
    }

    private function posted(): bool {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') return false;
        if (!isset($_SESSION['csrf']) || !hash_equals($_SESSION['csrf'], input($_POST, 'csrf'))) abort(403);
        return true;
    }

    private function permitted(?int $owner): bool {
        return $this->user !== null && ($this->user['role'] === 'admin' || (int) $this->user['id'] === $owner);
    }

    private function gallery(): void {
        $this->view('index', ['title' => 'Фотогалерея', 'photos' => $this->model->photos()]);
    }

    private function getPhoto(): array {
        $photo = $this->model->photo(id($_GET));
        if (!$photo) abort(404);
        return $photo;
    }

    private function canEditPhoto(array $photo): bool {
        return $this->permitted(isset($photo['owner_id']) ? (int) $photo['owner_id'] : null)
            || isset($_SESSION['guest_photos'][$photo['id']]);
    }

    private function photo(): void {
        $photo = $this->getPhoto();
        $id = (int) $photo['id'];
        $error = '';
        if ($this->posted()) {
            $name = input($_POST, 'name');
            $body = input($_POST, 'body');
            if (fits($name, 1, 100) && fits($body, 1, 1000)) {
                $this->model->addComment($id, $this->user ? (int) $this->user['id'] : null, $name, $body);
                $_SESSION['skip_view'][$id] = true;
                redirect('photo.php?id=' . $id . '#comments');
            }
            $error = 'Введите имя и комментарий длиной до 1000 символов.';
        } elseif (!isset($_SESSION['skip_view'][$id])) {
            $this->model->countView($id);
            $photo = $this->getPhoto();
        } else {
            unset($_SESSION['skip_view'][$id]);
        }
        $this->view('photo', ['title'=>$photo['title'],'photo'=>$photo,'comments'=>$this->model->comments($id),
            'editable'=>$this->canEditPhoto($photo),'error'=>$error]);
    }

    private function upload(): void {
        $error = '';
        if ($this->posted()) {
            $author = input($_POST, 'author');
            $title = input($_POST, 'title');
            $alt = input($_POST, 'alt');
            try {
                if (!fits($author,1,100) || !fits($title,1,120) || !fits($alt,1,160)) {
                    throw new InvalidArgumentException('Укажите имя, заголовок и альтернативный текст.');
                }
                [$key, $mime] = saveImage($_FILES['photo'] ?? []);
                try {
                    $id = $this->model->addPhoto($this->user ? (int) $this->user['id'] : null,$author,$key,$mime,$title,$alt);
                } catch (Throwable $error) {
                    unlink(dataDir() . "/$key");
                    unlink(dataDir() . "/$key-thumb.jpg");
                    throw $error;
                }
                if (!$this->user) $_SESSION['guest_photos'][$id] = true;
                $_SESSION['notice'] = 'Фотография загружена.';
                $_SESSION['skip_view'][$id] = true;
                redirect('photo.php?id=' . $id);
            } catch (InvalidArgumentException $exception) {
                $error = $exception->getMessage();
            }
        }
        $this->view('upload', ['title'=>'Загрузка фотографии','error'=>$error]);
    }

    private function edit(): void {
        $photo = $this->getPhoto();
        if (!$this->canEditPhoto($photo)) abort(403);
        $error = '';
        if ($this->posted()) {
            $newTitle = input($_POST, 'title');
            $alt = input($_POST, 'alt');
            if (fits($newTitle,1,120) && fits($alt,1,160)) {
                $this->model->updatePhoto((int) $photo['id'],$newTitle,$alt);
                $_SESSION['skip_view'][$photo['id']] = true;
                redirect('photo.php?id=' . $photo['id']);
            }
            $error = 'Введите заголовок (до 120 символов) и описание (до 160).';
        }
        $this->view('edit', ['title'=>'Атрибуты изображения','photo'=>$photo,'error'=>$error]);
    }

    private function image(): void {
        $photo = $this->getPhoto();
        $thumb = input($_GET,'thumb') === '1';
        $file = dataDir() . '/' . $photo['file_key'] . ($thumb ? '-thumb.jpg' : '');
        if (!is_file($file)) abort(404);
        header('Content-Type: ' . ($thumb ? 'image/jpeg' : $photo['mime']));
        header('X-Content-Type-Options: nosniff');
        header('Content-Length: ' . filesize($file));
        session_write_close();
        readfile($file);
    }

    private function access(string $page): void {
        if ($this->user) redirect('index.php');
        $error = '';
        $recovery = '';
        if ($this->posted()) {
            $username = strtolower(input($_POST,'username'));
            $password = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';
            $name = input($_POST,'name');
            if (!preg_match('/^[a-z0-9._-]{3,32}$/D',$username) || strlen($password) < 8 || strlen($password) > 72 || str_contains($password, "\0")) {
                $error = 'Логин: 3–32 латинских символа, цифры, точка, дефис или подчёркивание. Пароль: 8–72 байта.';
            } else {
                $account = $this->model->credentials($username);
                if ($page === 'login') {
                    if ($account && password_verify($password,$account['password_hash'])) {
                        session_regenerate_id(true);
                        $_SESSION['user'] = (int) $account['id'];
                        redirect('index.php');
                    }
                    $error = 'Неверный логин или пароль.';
                } elseif ($page === 'register') {
                    if ($account || !fits($name,1,100)) {
                        $error = 'Логин занят или не указано корректное имя.';
                    } else {
                        $recovery = bin2hex(random_bytes(16));
                        try {
                            $this->model->addUser($username,$name,$password,$recovery);
                        } catch (PDOException $exception) {
                            if ((string) $exception->getCode() !== '23000') throw $exception;
                            $recovery = '';
                            $error = 'Этот логин уже занят.';
                        }
                    }
                } else {
                    $code = input($_POST,'code');
                    if ($account && preg_match('/^[a-f0-9]{32}$/D',$code) && password_verify($code,$account['recovery_hash'])) {
                        $newCode = bin2hex(random_bytes(16));
                        if ($this->model->resetPassword($account,$password,$newCode)) $recovery = $newCode;
                        else $error = 'Код уже использован.';
                    } else $error = 'Логин или код восстановления неверен.';
                }
            }
        }
        $titles = ['login'=>'Вход','register'=>'Регистрация','recover'=>'Восстановление пароля'];
        $this->view('access', ['title'=>$titles[$page],'mode'=>$page,'error'=>$error,'recovery'=>$recovery]);
    }

    private function manage(): void {
        if (!$this->user) redirect('login.php');
        $error = '';
        if ($this->posted()) {
            $id = id($_POST);
            $kind = input($_POST,'kind');
            $name = input($_POST,'name');
            if ($kind === 'user') {
                if (!$this->model->user($id) || !$this->permitted($id)) abort(403);
                if (fits($name,1,100)) {
                    $this->model->updateUser($id,$name);
                    redirect('manage.php#users');
                }
                $error = 'Укажите имя.';
            } elseif ($kind === 'comment') {
                $comment = $this->model->comment($id);
                if (!$comment || !$this->permitted(isset($comment['user_id']) ? (int) $comment['user_id'] : null)) abort(403);
                $body = input($_POST,'body');
                if (fits($name,1,100) && fits($body,1,1000)) {
                    $this->model->updateComment($id,$name,$body);
                    redirect('manage.php#comments');
                }
                $error = 'Укажите имя и текст комментария.';
            } else abort(400);
        }
        $this->view('manage', ['title'=>'Управление','users'=>$this->model->users(),'comments'=>$this->model->comments(),
            'mayEdit'=>fn(?int $owner)=>$this->permitted($owner),'error'=>$error]);
    }

    private function logout(): void {
        if (!$this->posted()) abort(405);
        $_SESSION = [];
        setcookie(session_name(),'', ['expires'=>time()-3600,'path'=>cookiePath()]);
        session_destroy();
        redirect('index.php');
    }
}

