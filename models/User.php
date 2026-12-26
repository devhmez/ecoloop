<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/District.php';

class User
{
    public static function all(string $search = ''): array
    {
        $st = db()->prepare('SELECT u.id, u.name, u.email, u.role, u.status, u.points, u.created_at, d.name AS district
                             FROM users u LEFT JOIN districts d ON d.id = u.district_id
                             WHERE u.name LIKE ? OR u.email LIKE ? ORDER BY u.created_at DESC');
        $st->execute(['%' . $search . '%', '%' . $search . '%']);
        return $st->fetchAll();
    }

    public static function stats(): array
    {
        return db()->query("SELECT COUNT(*) AS total,
                                   SUM(role = 'citoyen') AS citoyens,
                                   SUM(role = 'chauffeur') AS chauffeurs,
                                   SUM(role = 'admin') AS admins,
                                   COALESCE(SUM(points), 0) AS points
                            FROM users")->fetch();
    }

    public static function find(int $id): ?array
    {
        $st = db()->prepare('SELECT u.id, u.name, u.email, u.role, u.status, u.district_id, u.points, u.created_at, d.name AS district
                             FROM users u LEFT JOIN districts d ON d.id = u.district_id WHERE u.id = ?');
        $st->execute([$id]);
        return $st->fetch() ?: null;
    }

    public static function findByEmail(string $email): ?array
    {
        $st = db()->prepare('SELECT * FROM users WHERE email = ?');
        $st->execute([$email]);
        return $st->fetch() ?: null;
    }

    public static function create(string $name, string $email, string $password, string $role = 'citoyen', ?int $districtId = null): void
    {
        $st = db()->prepare('INSERT INTO users (name, email, password, role, district_id) VALUES (?, ?, ?, ?, ?)');
        $st->execute([$name, $email, password_hash($password, PASSWORD_DEFAULT), $role, $districtId]);
    }

    public static function update(int $id, string $name, string $email, string $role, ?int $districtId = null): void
    {
        $st = db()->prepare('UPDATE users SET name = ?, email = ?, role = ?, district_id = ? WHERE id = ?');
        $st->execute([$name, $email, $role, $districtId, $id]);
    }

    public static function updatePassword(int $id, string $password): void
    {
        $st = db()->prepare('UPDATE users SET password = ?, reset_token = NULL, reset_expires = NULL WHERE id = ?');
        $st->execute([password_hash($password, PASSWORD_DEFAULT), $id]);
    }

    public static function delete(int $id): void
    {
        $st = db()->prepare('DELETE FROM users WHERE id = ?');
        $st->execute([$id]);
    }

    public static function checkPassword(int $id, string $password): bool
    {
        $st = db()->prepare('SELECT password FROM users WHERE id = ?');
        $st->execute([$id]);
        $hash = $st->fetchColumn();
        return $hash !== false && password_verify($password, $hash);
    }

    public static function setResetToken(int $id, string $token): void
    {
        $st = db()->prepare('UPDATE users SET reset_token = ?, reset_expires = DATE_ADD(NOW(), INTERVAL 30 MINUTE) WHERE id = ?');
        $st->execute([$token, $id]);
    }

    public static function findByResetToken(string $token): ?array
    {
        $st = db()->prepare('SELECT * FROM users WHERE reset_token = ? AND reset_expires > NOW()');
        $st->execute([$token]);
        return $st->fetch() ?: null;
    }

    public static function drivers(): array
    {
        return db()->query("SELECT id, name FROM users WHERE role = 'chauffeur' ORDER BY name")->fetchAll();
    }

    public static function validate(string $name, string $email, ?int $ignoreId = null, ?int $districtId = null): array
    {
        $errors = [];
        if ($districtId !== null && !District::exists($districtId)) {
            $errors['district'] = 'Quartier inconnu.';
        }
        if (mb_strlen($name) < 3 || mb_strlen($name) > 80) {
            $errors['name'] = 'Le nom doit contenir entre 3 et 80 caractères.';
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors['email'] = 'Adresse email invalide.';
        } else {
            $other = self::findByEmail($email);
            if ($other !== null && (int) $other['id'] !== $ignoreId) {
                $errors['email'] = 'Cet email est déjà utilisé.';
            }
        }
        return $errors;
    }

    public static function validatePassword(string $password, string $confirm): array
    {
        $errors = [];
        if (strlen($password) < 8 || !preg_match('/[0-9]/', $password)) {
            $errors['password'] = 'Au moins 8 caractères, dont un chiffre.';
        } elseif ($password !== $confirm) {
            $errors['confirm'] = 'Les deux mots de passe ne correspondent pas.';
        }
        return $errors;
    }

    public static function districtFromPost(): ?int
    {
        $id = (int) ($_POST['district_id'] ?? 0);
        return $id > 0 ? $id : null;
    }
}
