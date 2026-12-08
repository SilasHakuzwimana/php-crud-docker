<?php
declare(strict_types=1);

/*
 * Request handling. All state changes are POST + CSRF protected and end
 * in a redirect (Post/Redirect/Get). Returns the data the page view needs.
 */

function handle_request(mysqli $conn): array
{
    $isPost = $_SERVER['REQUEST_METHOD'] === 'POST';
    $pager  = read_pagination($isPost ? $_POST : $_GET);
    $errors = [];
    $old    = ['name' => '', 'email' => ''];
    $editId = null;

    if ($isPost) {
        verify_csrf();

        switch ($_POST['action'] ?? '') {
            case 'create':
                [$old, $errors] = validate_user($_POST);
                if (!$errors && email_taken($conn, $old['email'])) {
                    $errors['email'] = 'That email is already registered.';
                }
                if (!$errors) {
                    user_create($conn, $old['name'], $old['email']);
                    flash('success', 'User added.');
                    redirect(list_query($pager, ['page' => 1])); // newest first
                }
                break;

            case 'update':
                $editId = parse_id($_POST['id'] ?? null);
                if ($editId === null) {
                    flash('error', 'Invalid user.');
                    redirect(list_query($pager));
                }
                [$old, $errors] = validate_user($_POST);
                if (!$errors && email_taken($conn, $old['email'], $editId)) {
                    $errors['email'] = 'That email is already registered.';
                }
                if (!$errors) {
                    user_update($conn, $editId, $old['name'], $old['email']);
                    flash('success', 'User updated.');
                    redirect(list_query($pager));
                }
                break;

            case 'delete':
                $id = parse_id($_POST['id'] ?? null);
                if ($id === null) {
                    flash('error', 'Invalid user.');
                } elseif (user_delete($conn, $id)) {
                    flash('success', 'User deleted.');
                } else {
                    flash('error', 'User not found.');
                }
                redirect(list_query($pager)); // page is clamped if it became empty

            default:
                http_response_code(400);
                exit('Unknown action.');
        }

        http_response_code(422); // Validation failed; re-render the form with errors.
    } elseif (isset($_GET['edit'])) {
        $editId = parse_id($_GET['edit']);
        if ($editId !== null) {
            $row = user_find($conn, $editId);
            if ($row === null) {
                flash('error', 'User not found.');
                redirect(list_query($pager));
            }
            $old = $row;
        }
    }

    $pager = paginate($pager, users_count($conn));
    $users = users_page($conn, $pager['per_page'], $pager['offset']);

    return [
        'pager'  => $pager,
        'users'  => $users,
        'errors' => $errors,
        'old'    => $old,
        'editId' => $editId,
        'isEdit' => $editId !== null,
        'flash'  => take_flash(),
    ];
}
