<?php
declare(strict_types=1);

final class GalleryModel {
    public function __construct(private PDO $pdo) {}

    private function run(string $sql, array $params = []): PDOStatement {
        $query = $this->pdo->prepare($sql);
        $query->execute($params);
        return $query;
    }

    public function photos(): array {
        return $this->run('SELECT p.*, a.name AS author FROM photos p JOIN authors a ON a.id=p.author_id ORDER BY p.views DESC, p.id DESC')->fetchAll();
    }

    public function photo(int $id): ?array {
        return $this->run('SELECT p.*, a.name AS author FROM photos p JOIN authors a ON a.id=p.author_id WHERE p.id=?', [$id])->fetch() ?: null;
    }

    public function countView(int $id): void {
        $this->run('UPDATE photos SET views=views+1 WHERE id=?', [$id]);
    }

    public function addPhoto(?int $owner, string $author, string $key, string $mime, string $title, string $alt): int {
        $this->pdo->beginTransaction();
        try {
            $this->run('INSERT INTO authors(name) VALUES(?)', [$author]);
            $authorId = (int) $this->pdo->lastInsertId();
            $this->run('INSERT INTO photos(author_id,owner_id,file_key,mime,title,alt) VALUES(?,?,?,?,?,?)',
                [$authorId,$owner,$key,$mime,$title,$alt]);
            $id = (int) $this->pdo->lastInsertId();
            $this->pdo->commit();
            return $id;
        } catch (Throwable $error) {
            $this->pdo->rollBack();
            throw $error;
        }
    }

    public function updatePhoto(int $id, string $title, string $alt): void {
        $this->run('UPDATE photos SET title=?, alt=? WHERE id=?', [$title,$alt,$id]);
    }

    public function comments(?int $photo = null): array {
        if ($photo !== null) return $this->run('SELECT * FROM comments WHERE photo_id=? ORDER BY id', [$photo])->fetchAll();
        return $this->run('SELECT * FROM comments ORDER BY id DESC')->fetchAll();
    }

    public function comment(int $id): ?array {
        return $this->run('SELECT * FROM comments WHERE id=?', [$id])->fetch() ?: null;
    }

    public function addComment(int $photo, ?int $user, string $name, string $body): void {
        $this->run('INSERT INTO comments(photo_id,user_id,name,body) VALUES(?,?,?,?)', [$photo,$user,$name,$body]);
    }

    public function updateComment(int $id, string $name, string $body): void {
        $this->run('UPDATE comments SET name=?, body=? WHERE id=?', [$name,$body,$id]);
    }

    public function user(int $id): ?array {
        return $this->run('SELECT id, username, name, role FROM users WHERE id=?', [$id])->fetch() ?: null;
    }

    public function credentials(string $username): ?array {
        return $this->run('SELECT * FROM users WHERE username=?', [$username])->fetch() ?: null;
    }

    public function users(): array {
        return $this->run('SELECT id, username, name, role FROM users ORDER BY id')->fetchAll();
    }

    public function addUser(string $username, string $name, string $password, string $recovery): int {
        $this->run('INSERT INTO users(username,name,password_hash,recovery_hash) VALUES(?,?,?,?)',
            [$username,$name,password_hash($password,PASSWORD_DEFAULT),password_hash($recovery,PASSWORD_DEFAULT)]);
        return (int) $this->pdo->lastInsertId();
    }

    public function updateUser(int $id, string $name): void {
        $this->run('UPDATE users SET name=? WHERE id=?', [$name,$id]);
    }

    public function resetPassword(array $account, string $password, string $recovery): bool {
        return $this->run('UPDATE users SET password_hash=?, recovery_hash=? WHERE id=? AND recovery_hash=?', [
            password_hash($password,PASSWORD_DEFAULT), password_hash($recovery,PASSWORD_DEFAULT),
            $account['id'], $account['recovery_hash']
        ])->rowCount() === 1;
    }
}

