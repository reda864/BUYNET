<?php
session_start();

// Add error reporting after session_start
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

require_once '../config/db.php';

if (!isset($_SESSION['admin_id'])) {
    header('Location: index.php');
    exit();
}

// Handle category actions
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['action'])) {
        if ($_POST['action'] == 'add') {
            $name = $_POST['name'];
            $parent_id = !empty($_POST['parent_id']) ? $_POST['parent_id'] : null;
            
            $stmt = $pdo->prepare("INSERT INTO categories (name, parent_id) VALUES (?, ?)");
            $stmt->execute([$name, $parent_id]);
        } elseif ($_POST['action'] == 'edit') {
            $id = $_POST['id'];
            $name = $_POST['name'];
            $parent_id = !empty($_POST['parent_id']) ? $_POST['parent_id'] : null;
            
            $stmt = $pdo->prepare("UPDATE categories SET name = ?, parent_id = ? WHERE id = ?");
            $stmt->execute([$name, $parent_id, $id]);
        } elseif ($_POST['action'] == 'delete') {
            $id = $_POST['id'];
            
            $stmt = $pdo->prepare("DELETE FROM categories WHERE id = ?");
            $stmt->execute([$id]);
        }
    }
    header('Location: categories.php');
    exit();
}

// Debug output for edit action
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['action']) && $_POST['action'] == 'edit') {
    echo '<pre>POST data: ';
    var_dump($_POST);
    echo '</pre>';
    exit;
}

// Get all categories
$categories = $pdo->query("
    SELECT c.*, p.name as parent_name 
    FROM categories c 
    LEFT JOIN categories p ON c.parent_id = p.id 
    ORDER BY c.id ASC
")->fetchAll();

// Get parent categories for dropdown
$parent_categories = $pdo->query("
    SELECT id, name 
    FROM categories 
    WHERE parent_id IS NULL 
    ORDER BY name ASC
")->fetchAll();

include 's.php';
$modals = '';
?>

<div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
    <h1 class="h2">Gestion des Catégories</h1>
    <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addCategoryModal">
        <i class="fas fa-plus"></i> Ajouter une Catégorie
    </button>
</div>

<div class="card">
    <div class="card-body">
        <div class="table-responsive">
            <table class="table">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Nom</th>
                        <th>Catégorie Parente</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($categories as $category): ?>
                    <tr>
                        <td><?= $category['id'] ?></td>
                        <td><?= htmlspecialchars($category['name']) ?></td>
                        <td><?= htmlspecialchars($category['parent_name'] ?? 'Aucune') ?></td>
                        <td>
                            <div class="btn-group" role="group">
                                <button type="button" class="btn btn-sm btn-primary" 
                                        data-bs-toggle="modal" 
                                        data-bs-target="#editCategoryModal<?= $category['id'] ?>">
                                    <i class="fas fa-edit"></i>
                                </button>
                                <form method="POST" class="d-inline">
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="id" value="<?= $category['id'] ?>">
                                    <button type="submit" class="btn btn-sm btn-danger" 
                                            onclick="return confirm('Êtes-vous sûr de vouloir supprimer cette catégorie ?')">
                                        <i class="fas fa-trash"></i>
                                    </button>
                                </form>
                            </div>
                        </td>
                    </tr>
                    <?php
                    // Collect edit modals in a variable
                    $modals .= '<div class="modal fade" id="editCategoryModal'.$category['id'].'" tabindex="-1">';
                    $modals .= '<div class="modal-dialog"><div class="modal-content">';
                    $modals .= '<div class="modal-header">';
                    $modals .= '<h5 class="modal-title">Modifier la Catégorie</h5>';
                    $modals .= '<button type="button" class="btn-close" data-bs-dismiss="modal"></button>';
                    $modals .= '</div><form method="POST"><div class="modal-body">';
                    $modals .= '<input type="hidden" name="action" value="edit">';
                    $modals .= '<input type="hidden" name="id" value="'.$category['id'].'">';
                    $modals .= '<div class="mb-3">';
                    $modals .= '<label for="name'.$category['id'].'" class="form-label">Nom</label>';
                    $modals .= '<input type="text" class="form-control" id="name'.$category['id'].'" name="name" value="'.htmlspecialchars($category['name']).'" required>';
                    $modals .= '</div><div class="mb-3">';
                    $modals .= '<label for="parent_id'.$category['id'].'" class="form-label">Catégorie Parente</label>';
                    $modals .= '<select class="form-select" id="parent_id'.$category['id'].'" name="parent_id">';
                    $modals .= '<option value="">Aucune</option>';
                    foreach ($parent_categories as $parent) {
                        if ($parent['id'] != $category['id']) {
                            $selected = ($category['parent_id'] == $parent['id']) ? 'selected' : '';
                            $modals .= '<option value="'.$parent['id'].'" '.$selected.'>'.htmlspecialchars($parent['name']).'</option>';
                        }
                    }
                    $modals .= '</select></div></div><div class="modal-footer">';
                    $modals .= '<button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Fermer</button>';
                    $modals .= '<button type="submit" class="btn btn-primary">Enregistrer</button>';
                    $modals .= '</div></form></div></div></div>';
                    ?>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Add Category Modal -->
<div class="modal fade" id="addCategoryModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Ajouter une Catégorie</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST">
                <div class="modal-body">
                    <input type="hidden" name="action" value="add">
                    <div class="mb-3">
                        <label for="name" class="form-label">Nom</label>
                        <input type="text" class="form-control" id="name" name="name" required>
                    </div>
                    <div class="mb-3">
                        <label for="parent_id" class="form-label">Catégorie Parente</label>
                        <select class="form-select" id="parent_id" name="parent_id">
                            <option value="">Aucune</option>
                            <?php foreach ($parent_categories as $parent): ?>
                            <option value="<?= $parent['id'] ?>">
                                <?= htmlspecialchars($parent['name']) ?>
                            </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Fermer</button>
                    <button type="submit" class="btn btn-primary">Ajouter</button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php if (!empty($modals)) echo $modals; ?>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script> 