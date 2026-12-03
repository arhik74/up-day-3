<?php

// трейт для даты создания
trait Timestamplable {
    public $createdAt;

    function initTimestamp() {
      $this->createdAt = date("d.m.Y H:i");
    }
}

// интерфейс для вывода
interface Renderable {
    function render();
}

// обычный пользователь
class User {
    public $name;

    function __construct($name) {
        $this->name = trim($name) !== "" ? trim($name) : "Гость";
    }

    function getRole() { return "Автор"; }
    function canDelete() { return false; }
}

// админ
class Admin extends User {
    function getRole() { return "Администратор"; }
  function canDelete() { return true; }
}

// комментарий
class Comment implements Renderable {
    use Timestamplable;

    public $author;
  public $text;

    function __construct($author, $text) {
        $this->author = $author;
        $this->text = $text;
      $this->initTimestamp();
    }

    function render() {
        return "<div class='comment'><b>" . htmlspecialchars($this->author)
      . "</b> (" . $this->createdAt . "): " . htmlspecialchars($this->text) . "</div>";
    }
}

// пост
class Post implements Renderable {
    use Timestamplable;

    public $id;
    public $author;
    public $title;
    public $text;
  public $likes = 0;
    private $comments = [];

    function __construct($id, $author, $title, $text) {
        $this->id = $id;
        $this->author = $author;
      $this->title = $title;
        $this->text = $text;
        $this->initTimestamp();
    }

    function addComment(Comment $c) {
        $this->comments[] = $c;
    }

    function getComments() {
        return $this->comments;
    }

    function like() {
        $this->likes++;
    }

    function render() {
        $html = "<div class='post'>";
        $html .= "<h3>" . htmlspecialchars($this->title) . "</h3>";
        $html .= "<p>Автор: " . htmlspecialchars($this->author) . " | " . $this->createdAt . "</p>";
      $html .= "<p>" . htmlspecialchars($this->text) . "</p>";
        $html .= "<p>❤️ {$this->likes} <a href='?like={$this->id}'>лайк</a></p>";
        $html .= "</div>";
        return $html;
    }
}

// блог — коллекция постов
class Blog {
    private $posts = [];
  private $file = "blog.json";

    function addPost(Post $p) {
        array_unshift($this->posts, $p);
    }

    function all() { return $this->posts; }

    function nextId() {
        $max = 0;
        foreach ($this->posts as $p) {
      if ($p->id > $max) $max = $p->id;
        }
        return $max + 1;
    }

    function findPost($id) {
        foreach ($this->posts as $p) {
      if ($p->id == $id) return $p;
        }
        return null;
    }

    function removePost($id) {
        $this->posts = array_values(array_filter(
      $this->posts, fn($p) => $p->id != $id
        ));
    }

    function save() {
        $data = [];
        foreach ($this->posts as $p) {
      $comments = [];
            foreach ($p->getComments() as $c) {
                $comments[] = [
          "author" => $c->author,
                    "text" => $c->text,
                    "createdAt" => $c->createdAt
                ];
            }
            $data[] = [
        "id" => $p->id,
                "author" => $p->author,
                "title" => $p->title,
                "text" => $p->text,
                "createdAt" => $p->createdAt,
                "likes" => $p->likes,
                "comments" => $comments
            ];
        }
        file_put_contents($this->file,
      json_encode($data, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT));
    }

    function load() {
        if (!file_exists($this->file)) return;
        $data = json_decode(file_get_contents($this->file), true);
        foreach ($data ?? [] as $a) {
      $p = new Post($a["id"], $a["author"], $a["title"], $a["text"]);
            $p->createdAt = $a["createdAt"];
            $p->likes = $a["likes"] ?? 0;
            foreach ($a["comments"] ?? [] as $ca) {
                $c = new Comment($ca["author"], $ca["text"]);
                $c->createdAt = $ca["createdAt"];
        $p->addComment($c);
            }
            $this->posts[] = $p;
        }
    }
}

$blog = new Blog();
$blog->load();

// выбор роли
$user = ($_GET["role"] ?? "") === "admin"
    ? new Admin("Админ")
  : new User("Автор");

// новый пост
if (isset($_POST["title"], $_POST["text"])) {
    if (trim($_POST["title"]) !== "" && trim($_POST["text"]) !== "") {
        $authorName = $_POST["author_name"] ?? "";
        $currentUser = new User($authorName);
        $blog->addPost(new Post(
      $blog->nextId(),
            $currentUser->name,
            trim($_POST["title"]),
      trim($_POST["text"])
        ));
        $blog->save();
    }
    header("Location: index.php"); exit;
}

// новый комментарий
if (isset($_POST["comment_text"], $_POST["post_id"])) {
    $post = $blog->findPost((int)$_POST["post_id"]);
    if ($post && trim($_POST["comment_text"]) !== "") {
        $commentAuthor = $_POST["comment_author"] ?? "";
        $commentUser = new User($commentAuthor);
        $post->addComment(new Comment(
      $commentUser->name,
            trim($_POST["comment_text"])
        ));
        $blog->save();
    }
    header("Location: index.php"); exit;
}

// лайк
// ОШИБКА: забыл $blog->save() — лайки не сохраняются после перезагрузки
if (isset($_GET["like"])) {
    $post = $blog->findPost((int)$_GET["like"]);
    if ($post) {
        $post->like();
    }
    header("Location: index.php"); exit;
}

// удаление поста — только админ
if (isset($_GET["delete"]) && $user->canDelete()) {
    $blog->removePost((int)$_GET["delete"]);
    $blog->save();
    header("Location: index.php?role=admin"); exit;
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <title>Мини-блог</title>
    <style>
        body { font-family: sans-serif; max-width: 700px; margin: 30px auto; }
        .post { border: 1px solid #ddd; border-radius: 10px; padding: 12px 18px; margin: 14px 0; }
      .comment { background: #f6f0e7; border-radius: 8px; padding: 8px 12px; margin: 6px 0; }
        form { background: #fbeee0; padding: 12px; border-radius: 8px; margin: 10px 0; }
        textarea, input[type=text] { width: 95%; margin: 4px 0; }
    </style>
</head>
<body>
    <h1>Мини-блог</h1>

    <p>Вы вошли как: <b><?= $user->name ?></b> (<?= $user->getRole() ?>)
      | <a href="?role=admin">войти как админ</a>
        | <a href="./">войти как автор</a></p>

    <form method="post">
        <b>Новый пост</b><br>
        <input type="text" name="author_name" placeholder="Ваше имя"><br>
        <input type="text" name="title" placeholder="Заголовок" required><br>
        <textarea name="text" rows="3" placeholder="Текст поста" required></textarea><br>
        <button>Опубликовать</button>
    </form>

    <?php foreach ($blog->all() as $post): ?>
        <?= $post->render() ?>

        <?php foreach ($post->getComments() as $c): ?>
      <?= $c->render() ?>
        <?php endforeach; ?>

        <form method="post">
            <input type="hidden" name="post_id" value="<?= $post->id ?>">
      <input type="text" name="comment_author" placeholder="Ваше имя">
            <input type="text" name="comment_text" placeholder="Ваш комментарий..." required>
            <button>Отправить</button>
        </form>

        <?php if ($user->canDelete()): ?>
            <a href="?role=admin&delete=<?= $post->id ?>">🗑 Удалить пост</a>
        <?php endif; ?>

    <?php endforeach; ?>

</body>
</html>