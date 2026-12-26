<?php
require_once __DIR__ . '/../config/database.php';
// Modèle : catégories de déchet (table "1" de la relation 1-N avec signalement). CRUD complet.
class Category
{
    const ICONS = ['bottle', 'file', 'glass', 'can', 'leaf', 'laptop', 'recycle'];

    // READ : toutes les catégories, avec le nombre de signalements de chacune
    public static function all(): array
    {
        return db()->query(
            'SELECT c.*, COUNT(s.id) AS total FROM categorie_dechet c
             LEFT JOIN signalement s ON s.categorie_id = c.id GROUP BY c.id ORDER BY c.nom'
        )->fetchAll();
    }

    public static function find(int $id): ?array
    {
        $st = db()->prepare('SELECT * FROM categorie_dechet WHERE id = ?');
        $st->execute([$id]);
        return $st->fetch() ?: null;
    }

    public static function validate(array $v, int $id = 0): array
    {
        $e = [];
        if (mb_strlen($v['nom']) < 2 || mb_strlen($v['nom']) > 40) $e['nom'] = 'Le nom doit avoir entre 2 et 40 caractères.';
        elseif (self::nameTaken($v['nom'], $id))                    $e['nom'] = 'Cette catégorie existe déjà.';
        if (!preg_match('/^#[0-9a-fA-F]{6}$/', $v['couleur']))      $e['couleur'] = 'Couleur invalide.';
        if (!in_array($v['icone'], self::ICONS, true))              $e['icone'] = 'Choisis une icône.';
        if (mb_strlen($v['description']) > 200)                     $e['description'] = '200 caractères maximum.';
        return $e;
    }

    private static function nameTaken(string $nom, int $id): bool
    {
        $st = db()->prepare('SELECT COUNT(*) FROM categorie_dechet WHERE nom = ? AND id <> ?');
        $st->execute([$nom, $id]);
        return (int)$st->fetchColumn() > 0;
    }

    // CREATE
    public static function create(array $v): void
    {
        db()->prepare('INSERT INTO categorie_dechet (nom, couleur, icone, description) VALUES (?, ?, ?, ?)')
            ->execute([$v['nom'], $v['couleur'], $v['icone'], $v['description']]);
    }

    // UPDATE
    public static function update(int $id, array $v): void
    {
        db()->prepare('UPDATE categorie_dechet SET nom = ?, couleur = ?, icone = ?, description = ? WHERE id = ?')
            ->execute([$v['nom'], $v['couleur'], $v['icone'], $v['description'], $id]);
    }

    // DELETE : refusé si des signalements utilisent encore la catégorie (intégrité de la relation 1-N)
    public static function delete(int $id): bool
    {
        $st = db()->prepare('SELECT COUNT(*) FROM signalement WHERE categorie_id = ?');
        $st->execute([$id]);
        if ((int)$st->fetchColumn() > 0) return false;
        db()->prepare('DELETE FROM categorie_dechet WHERE id = ?')->execute([$id]);
        return true;
    }
}