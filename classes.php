<?php
require_once __DIR__ . '/config.php';

/**
 * Escape a value for safe output inside HTML.
 */
function e($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/**
 * Validate and store an uploaded image. Returns the stored path or null.
 * - checks the upload succeeded and is under 2 MB
 * - checks the content is a real image (not just a file extension)
 * - ignores the user-supplied file name and generates a random one
 */
function save_uploaded_image(array $file, string $targetDir): ?string
{
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
        return null;
    }
    if ($file['size'] > 2 * 1024 * 1024) {
        return null;
    }
    $info = @getimagesize($file['tmp_name']);
    $allowed = [
        IMAGETYPE_JPEG => 'jpg',
        IMAGETYPE_PNG  => 'png',
        IMAGETYPE_GIF  => 'gif',
        IMAGETYPE_WEBP => 'webp',
    ];
    if ($info === false || !isset($allowed[$info[2]])) {
        return null;
    }
    $name = bin2hex(random_bytes(16)) . '.' . $allowed[$info[2]];
    $path = rtrim($targetDir, '/') . '/' . $name;
    return move_uploaded_file($file['tmp_name'], $path) ? $path : null;
}

/**
 * Read the logged-in user from the session (null if nobody is logged in).
 */
function current_user()
{
    if (empty($_SESSION["user"])) {
        return null;
    }
    $user = @unserialize($_SESSION["user"], ['allowed_classes' => ['Hire', 'Job_seeker', 'hire', 'job_seeker']]);
    return ($user instanceof user) ? $user : null;
}

abstract class user
{
    public $user_id;
    public $first_name;
    public $last_name;
    public $email;
    protected $password;
    public $img;
    public $phone;
    public $status;
    public $information;
    public $created_at;
    public $updated_at;

    function __construct($user_id, $first_name, $last_name, $email, $password, $img, $phone, $status, $information, $created_at, $updated_at)
    {
        $this->user_id = $user_id;
        $this->first_name = $first_name;
        $this->last_name = $last_name;
        $this->email = $email;
        $this->password = $password;
        $this->img = $img;
        $this->phone = $phone;
        $this->status = $status;
        $this->information = $information;
        $this->created_at = $created_at;
        $this->updated_at = $updated_at;
    }

    /**
     * Run a prepared statement. User input is always bound as a parameter,
     * never concatenated into the SQL string.
     * Returns rows (array) for SELECT, or true/false for writes.
     */
    protected static function query(string $sql, string $types = '', array $params = [])
    {
        $cn = mysqli_connect(DB_host_name, DB_user_name, DB_password, DB_name);
        mysqli_set_charset($cn, 'utf8mb4');
        $stmt = mysqli_prepare($cn, $sql);
        if ($types !== '') {
            mysqli_stmt_bind_param($stmt, $types, ...$params);
        }
        $ok = mysqli_stmt_execute($stmt);
        $res = mysqli_stmt_get_result($stmt);
        $out = ($res instanceof mysqli_result) ? mysqli_fetch_all($res, MYSQLI_ASSOC) : $ok;
        mysqli_stmt_close($stmt);
        mysqli_close($cn);
        return $out;
    }

    /** Build the right user object from a database row. */
    protected static function from_row(array $arr)
    {
        $args = [
            $arr["user_id"],
            $arr["first_name"],
            $arr["last_name"],
            $arr["Email"] ?? $arr["email"] ?? null,
            $arr["password"],
            $arr["img"],
            $arr["phone"],
            $arr["status"],
            $arr["information"],
            $arr["created_at"],
            $arr["updated_at"],
        ];
        switch ($arr["role"]) {
            case 'hire':
                return new Hire(...$args);
            case 'job_seeker':
                return new Job_seeker(...$args);
        }
        return null;
    }

    /**
     * $password is the plain password typed by the user.
     * Accounts created before the fix store an unsalted MD5 hash; they can
     * still log in once and are silently upgraded to password_hash().
     */
    public static function login($email, $password)
    {
        $rows = self::query("SELECT * FROM users WHERE email = ?", 's', [$email]);
        $arr = $rows[0] ?? null;
        if (!$arr) {
            return null;
        }

        $stored = $arr["password"];
        $valid = false;
        $upgrade = false;
        if (password_verify($password, $stored)) {
            $valid = true;
            $upgrade = password_needs_rehash($stored, PASSWORD_DEFAULT);
        } elseif (preg_match('/^[a-f0-9]{32}$/i', $stored) && hash_equals(strtolower($stored), md5($password))) {
            $valid = true;
            $upgrade = true;
        }
        if (!$valid) {
            return null;
        }
        if ($upgrade) {
            $arr["password"] = password_hash($password, PASSWORD_DEFAULT);
            self::query("UPDATE users SET password = ? WHERE user_id = ?", 'si', [$arr["password"], (int) $arr["user_id"]]);
        }
        return self::from_row($arr);
    }

    /** $password is the plain password; it is hashed here with password_hash(). */
    public static function register($first_name, $last_name, $email, $phone, $password)
    {
        return self::query(
            "INSERT INTO users (first_name,last_name,Email,phone,password) VALUES (?,?,?,?,?)",
            'sssss', [$first_name, $last_name, $email, (string) $phone, password_hash($password, PASSWORD_DEFAULT)]
        );
    }

    public function store_projects($depart, $title, $describe, $experince, $price, $user_id)
    {
        return self::query(
            "INSERT INTO projects (depart,title,descripe,experince,price,user_id) VALUES (?,?,?,?,?,?)",
            'sssssi', [$depart, $title, $describe, $experince, $price, (int) $user_id]
        );
    }
    public static function home_projects()
    {
        return self::query("SELECT projects.*, users.first_name AS owner_first_name, users.last_name AS owner_last_name, users.img AS owner_img FROM projects JOIN users ON projects.user_id = users.user_id ORDER BY projects.created_at DESC LIMIT 15");
    }
    public function my_projects($user_id)
    {
        return self::query(
            "SELECT projects.*, users.first_name AS owner_first_name, users.last_name AS owner_last_name, users.img AS owner_img FROM projects JOIN users ON projects.user_id = users.user_id WHERE projects.user_id = ? ORDER BY projects.created_at DESC",
            'i', [(int) $user_id]
        );
    }
    public static function edit($imgname, $first_name, $last_name, $status, $information, $password, $user_id)
    {
        if (!empty($password)) {
            return self::query(
                "UPDATE users SET img = ?, first_name = ?, last_name = ?, status = ?, information = ?, password = ? WHERE user_id = ?",
                'ssssssi', [$imgname, $first_name, $last_name, $status, $information, password_hash($password, PASSWORD_DEFAULT), (int) $user_id]
            );
        }
        return self::query(
            "UPDATE users SET img = ?, first_name = ?, last_name = ?, status = ?, information = ? WHERE user_id = ?",
            'sssssi', [$imgname, $first_name, $last_name, $status, $information, (int) $user_id]
        );
    }

    public static function get_by_id($user_id)
    {
        $rows = self::query("SELECT * FROM users WHERE user_id = ?", 'i', [(int) $user_id]);
        return isset($rows[0]) ? self::from_row($rows[0]) : null;
    }
    public static function depart($depart)
    {
        return self::query("SELECT * FROM projects WHERE depart = ? ORDER BY created_at DESC", 's', [$depart]);
    }
    public static function store_comment($comment, $project_id, $user_id)
    {
        return self::query(
            "INSERT INTO comments (content,project_id,user_id) VALUES (?,?,?)",
            'sii', [$comment, (int) $project_id, (int) $user_id]
        );
    }
    public static function get_comments($project_id)
    {
        return self::query(
            "SELECT comments.*, users.first_name, users.last_name, users.img FROM comments JOIN users ON comments.user_id = users.user_id WHERE project_id = ? ORDER BY comments.created_at DESC",
            'i', [(int) $project_id]
        );
    }
    public static function search($keyword)
    {
        $search = "%$keyword%";
        $projects = self::query(
            "SELECT *, 'project' AS result_type FROM projects WHERE depart LIKE ? OR descripe LIKE ? OR title LIKE ? ORDER BY created_at DESC",
            'sss', [$search, $search, $search]
        );
        // Only public columns: never return password hashes in search results.
        $users = self::query(
            "SELECT user_id, first_name, last_name, img, 'user' AS result_type FROM users WHERE first_name LIKE ? OR last_name LIKE ?",
            'ss', [$search, $search]
        );
        return array_merge($projects, $users);
    }
}

class Job_seeker extends user
{
    public $role = "job_seeker";
}

class Hire extends user
{
    public $role = "hire";
}
