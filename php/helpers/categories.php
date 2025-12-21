<?php
// php/helpers/categories.php - Category management functions

require_once __DIR__ . '/../database/config.php';

/**
 * Get all categories ordered by sort_order
 * @return array
 */
function getCategories() {
    try {
        $pdo = getDBConnection();
        $stmt = $pdo->query("SELECT * FROM categories ORDER BY sort_order ASC, name ASC");
        return $stmt->fetchAll();
    } catch (PDOException $e) {
        // Fallback to default categories if table doesn't exist
        return getDefaultCategories();
    }
}

/**
 * Get category by name
 * @param string $name
 * @return array|null
 */
function getCategoryByName($name) {
    try {
        $pdo = getDBConnection();
        $stmt = $pdo->prepare("SELECT * FROM categories WHERE name = ?");
        $stmt->execute([$name]);
        return $stmt->fetch();
    } catch (PDOException $e) {
        return null;
    }
}

/**
 * Get category color by name
 * @param string $name
 * @return string Default color if not found
 */
function getCategoryColor($name) {
    $category = getCategoryByName($name);
    if ($category) {
        return $category['color'];
    }

    // Fallback to chart colors
    $defaultColors = [
        'Їжа' => '#667eea',
        'Транспорт' => '#764ba2',
        'Комунальні' => '#f093fb',
        'Розваги' => '#4facfe',
        'Одяг' => '#43e97b',
        'Здоров\'я' => '#fa709a',
        'Освіта' => '#fee140',
        'Інше' => '#30cfd0'
    ];

    return $defaultColors[$name] ?? '#667eea';
}

/**
 * Get all category colors as associative array
 * @return array [category_name => color]
 */
function getCategoryColors() {
    $categories = getCategories();
    $colors = [];
    foreach ($categories as $category) {
        $colors[$category['name']] = $category['color'];
    }
    return $colors;
}

/**
 * Add new category
 * @param string $name
 * @param string $color
 * @param string|null $icon
 * @return bool
 */
function addCategory($name, $color, $icon = null) {
    try {
        $pdo = getDBConnection();

        // Get max sort_order
        $stmt = $pdo->query("SELECT MAX(sort_order) as max_order FROM categories");
        $maxOrder = $stmt->fetch()['max_order'] ?? 0;

        $stmt = $pdo->prepare("
            INSERT INTO categories (name, color, icon, sort_order)
            VALUES (?, ?, ?, ?)
        ");
        return $stmt->execute([$name, $color, $icon, $maxOrder + 1]);
    } catch (PDOException $e) {
        return false;
    }
}

/**
 * Update category
 * @param int $id
 * @param string $name
 * @param string $color
 * @param string|null $icon
 * @return bool
 */
function updateCategory($id, $name, $color, $icon = null) {
    try {
        $pdo = getDBConnection();
        $stmt = $pdo->prepare("
            UPDATE categories
            SET name = ?, color = ?, icon = ?
            WHERE id = ?
        ");
        return $stmt->execute([$name, $color, $icon, $id]);
    } catch (PDOException $e) {
        return false;
    }
}

/**
 * Delete category
 * @param int $id
 * @return bool
 */
function deleteCategory($id) {
    try {
        $pdo = getDBConnection();

        // Start transaction
        $pdo->beginTransaction();

        // First, update all expenses with this category to 'Інше'
        $stmt = $pdo->prepare("
            UPDATE expenses e
            JOIN categories c ON e.category = c.name
            SET e.category = 'Інше'
            WHERE c.id = ?
        ");
        $stmt->execute([$id]);

        // Then delete the category
        $stmt = $pdo->prepare("DELETE FROM categories WHERE id = ?");
        $stmt->execute([$id]);

        // Commit transaction
        $pdo->commit();
        return true;
    } catch (PDOException $e) {
        // Rollback on error
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        error_log("Delete category error: " . $e->getMessage());
        return false;
    }
}

/**
 * Get default categories (fallback)
 * @return array
 */
function getDefaultCategories() {
    return [
        ['id' => 1, 'name' => 'Food', 'color' => '#667eea', 'icon' => 'utensils', 'sort_order' => 1],
        ['id' => 2, 'name' => 'Transport', 'color' => '#764ba2', 'icon' => 'car', 'sort_order' => 2],
        ['id' => 3, 'name' => 'Utilities', 'color' => '#f093fb', 'icon' => 'house', 'sort_order' => 3],
        ['id' => 4, 'name' => 'Entertainment', 'color' => '#4facfe', 'icon' => 'gamepad', 'sort_order' => 4],
        ['id' => 5, 'name' => 'Clothing', 'color' => '#43e97b', 'icon' => 'shirt', 'sort_order' => 5],
        ['id' => 6, 'name' => 'Healthcare', 'color' => '#fa709a', 'icon' => 'heart-pulse', 'sort_order' => 6],
        ['id' => 7, 'name' => 'Education', 'color' => '#fee140', 'icon' => 'book', 'sort_order' => 7],
        ['id' => 8, 'name' => 'Other', 'color' => '#30cfd0', 'icon' => 'ellipsis', 'sort_order' => 8]
    ];
}

/**
 * Get category names only
 * @return array
 */
function getCategoryNames() {
    $categories = getCategories();
    return array_column($categories, 'name');
}
?>
