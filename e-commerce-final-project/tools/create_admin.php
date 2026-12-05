<?php
/*
 * Creates an admin account, or makes an existing account an admin.
 * Command line only (this folder is closed to the web):
 *
 *     php tools/create_admin.php "Full Name" admin@example.com
 *
 * You are asked for the password (at least 8 characters, with upper and lower
 * case letters, a number and a symbol). If the email already has an account,
 * it is turned into an admin and its password is replaced.
 *
 * No shell? Register on the site instead, then in phpMyAdmin set that row's
 * user_role to 1 in the hm_customer table.
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require_once __DIR__ . '/../core/db_class.php';

[$name, $email] = [trim($argv[1] ?? ''), strtolower(trim($argv[2] ?? ''))];
if ($name === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    fwrite(STDERR, "Usage: php tools/create_admin.php \"Full Name\" admin@example.com\n");
    exit(1);
}

echo 'Password for ' . $email . ': ';
$password = trim((string) fgets(STDIN));
$strong = strlen($password) >= 8 && preg_match('/[a-z]/', $password) && preg_match('/[A-Z]/', $password)
    && preg_match('/\d/', $password) && preg_match('/[^A-Za-z\d]/', $password);
if (!$strong) {
    fwrite(STDERR, "Password too weak: use 8+ characters with upper and lower case letters, a number and a symbol.\n");
    exit(1);
}

/** Database keeps its connection private; this small subclass exposes it here. */
class AdminSetup extends Database
{
    public function save($name, $email, $password)
    {
        $hash = password_hash($password, PASSWORD_BCRYPT);
        $stmt = $this->conn->prepare("SELECT customer_id FROM hm_customer WHERE customer_email = ?");
        $stmt->bind_param('s', $email);
        $stmt->execute();
        $existing = $stmt->get_result()->fetch_row();
        $stmt->close();

        if ($existing) {
            $stmt = $this->conn->prepare("UPDATE hm_customer SET customer_pass = ?, user_role = 1 WHERE customer_id = ?");
            $stmt->bind_param('si', $hash, $existing[0]);
            $stmt->execute();
            return 'updated';
        }

        $stmt = $this->conn->prepare(
            "INSERT INTO hm_customer (customer_name, customer_email, customer_pass, customer_country, customer_city, customer_contact, user_role)
             VALUES (?, ?, ?, 'Ghana', 'Obuasi', '', 1)"
        );
        $stmt->bind_param('sss', $name, $email, $hash);
        $stmt->execute();
        return 'created';
    }
}

$result = (new AdminSetup())->save($name, $email, $password);
echo 'Admin account ' . $result . ' for ' . $email . ". Sign in at views/login.php.\n";
