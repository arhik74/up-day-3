<?php

// интерфейс для отрисовки карточки
interface Renderable {
    public function render();
}

// абстрактный класс для всех изданий
abstract class MediaItem {
    public $title;
  public $year;
    public $isBorrowed = false;

    function __construct($title, $year) {
        $this->title = $title;
      $this->year = (int)$year;
    }

    abstract public function getType();

    function matches($query) {
        return $query === ""
      || mb_stripos($this->title, $query) !== false;
    }

    function getAge() {
        return (int)date("Y") - $this->year;
    }

    function toggleBorrow() {
        $this->isBorrowed = !$this->isBorrowed;
    }
}

// книга
class Book extends MediaItem implements Renderable {
    public $author;

    function __construct($title, $year, $author) {
      parent::__construct($title, $year);
        $this->author = $author;
    }

    function getType() { return "Книга"; }

    function matches($query) {
        return parent::matches($query)
      || mb_stripos($this->author, $query) !== false;
    }

    function render() {
        $t = htmlspecialchars($this->title);
        $a = htmlspecialchars($this->author);
      $status = $this->isBorrowed ? " (на руках)" : "";
        return "<div class='card-item'><b>📕 $t</b><br>"
            . "{$this->getType()} • $a • {$this->year} г."
      . "<br><small>Возраст издания: {$this->getAge()} лет</small>$status</div>";
    }
}

// журнал
class Magazine extends MediaItem implements Renderable {
    public $number;

    function __construct($title, $year, $number) {
        parent::__construct($title, $year);
      $this->number = (int)$number;
    }

    function getType() { return "Журнал"; }

    function render() {
        $t = htmlspecialchars($this->title);
        $status = $this->isBorrowed ? " (на руках)" : "";
        return "<div class='card-item'><b>📰 $t</b><br>"
      . "{$this->getType()} • №{$this->number} • {$this->year} г.$status</div>";
    }
}

// DVD — новый тип издания
class Dvd extends MediaItem implements Renderable {
    public $duration;

    function __construct($title, $year, $duration) {
        parent::__construct($title, $year);
      $this->duration = (int)$duration;
    }

    function getType() { return "DVD"; }

    // ОШИБКА: забыл эмодзи 🎬 в карточке
    function render() {
        $t = htmlspecialchars($this->title);
        $status = $this->isBorrowed ? " (на руках)" : "";
        return "<div class='card-item'><b>$t</b><br>"
      . "{$this->getType()} • {$this->duration} мин • {$this->year} г.$status</div>";
    }
}

// библиотека — коллекция изданий
class Library {
    private $items = [];
    private $file = "library.json";

    function add(MediaItem $item) {
        $this->items[] = $item;
    }

    function search($query) {
        $result = [];
        foreach ($this->items as $item) {
      if ($item->matches(trim($query))) $result[] = $item;
        }
        return $result;
    }

    function count() {
        return count($this->items);
    }

    function getByIndex($i) {
        return $this->items[$i] ?? null;
    }

    function save() {
        $data = [];
        foreach ($this->items as $item) {
      $data[] = $this->itemToArray($item);
        }
        file_put_contents($this->file,
            json_encode($data, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT));
    }

    function load() {
        if (!file_exists($this->file)) return;
        $data = json_decode(file_get_contents($this->file), true);
        foreach ($data ?? [] as $a) {
      if ($a["type"] === "book") {
                $this->items[] = new Book($a["title"], $a["year"], $a["author"]);
            } elseif ($a["type"] === "magazine") {
                $this->items[] = new Magazine($a["title"], $a["year"], $a["number"]);
      } elseif ($a["type"] === "dvd") {
                $d = new Dvd($a["title"], $a["year"], $a["duration"]);
                $d->isBorrowed = $a["isBorrowed"] ?? false;
                $this->items[] = $d;
            }
        }
    }

    private function itemToArray(MediaItem $item) {
        if ($item instanceof Book) {
      return ["type" => "book", "title" => $item->title,
                "year" => $item->year, "author" => $item->author,
                "isBorrowed" => $item->isBorrowed];
        }
        if ($item instanceof Magazine) {
            return ["type" => "magazine", "title" => $item->title,
      "year" => $item->year, "number" => $item->number,
                "isBorrowed" => $item->isBorrowed];
        }
        return ["type" => "dvd", "title" => $item->title,
      "year" => $item->year, "duration" => $item->duration,
            "isBorrowed" => $item->isBorrowed];
    }
}

$lib = new Library();
$lib->load();

// добавление издания
if (isset($_POST["title"], $_POST["year"], $_POST["kind"])) {
    $title = trim($_POST["title"]);
  $year = (int)$_POST["year"];

    if ($title !== "" && $year > 1400 && $year <= (int)date("Y")) {
        if ($_POST["kind"] === "book") {
      $lib->add(new Book($title, $year, trim($_POST["author"] ?? "")));
        } elseif ($_POST["kind"] === "magazine") {
            $lib->add(new Magazine($title, $year, (int)($_POST["number"] ?? 0)));
        } elseif ($_POST["kind"] === "dvd") {
            $lib->add(new Dvd($title, $year, (int)($_POST["duration"] ?? 0)));
        }
        $lib->save();
      header("Location: index.php");
        exit;
    }
}

// выдача / возврат
if (isset($_GET["borrow"])) {
    $idx = (int)$_GET["borrow"];
    $item = $lib->getByIndex($idx);
    if ($item) {
        $item->toggleBorrow();
      // ОШИБКА: забыл $lib->save() — после перезагрузки статус сбросится
    }
    header("Location: index.php");
    exit;
}

$query = $_GET["q"] ?? "";
$found = $lib->search($query);
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <title>Библиотека</title>
    <style>
        body { font-family: sans-serif; max-width: 700px; margin: 30px auto; }
      .card-item { border: 1px solid #ccc; border-radius: 8px;
            padding: 10px 14px; margin: 8px 0; }
        .borrowed { background: #eee; }
        form { margin: 14px 0; padding: 12px; background: #eef2fb; border-radius: 8px; }
    </style>
</head>
<body>
    <h1>Электронная библиотека</h1>

    <form method="get">
        <input type="text" name="q" placeholder="Поиск по названию или автору..."
      value="<?= htmlspecialchars($query) ?>">
        <button>Найти</button>
    </form>

    <form method="post">
        <b>Добавить издание:</b><br>
      <select name="kind">
            <option value="book">Книга</option>
            <option value="magazine">Журнал</option>
        <option value="dvd">DVD</option>
        </select>
        <input type="text" name="title" placeholder="Название" required>
        <input type="number" name="year" placeholder="Год" required>
        <input type="text" name="author" placeholder="Автор (для книги)">
        <input type="number" name="number" placeholder="Номер (для журнала)">
      <input type="number" name="duration" placeholder="Длительность мин (для DVD)">
        <button>Добавить</button>
    </form>

    <p>Найдено изданий: <b><?= count($found) ?></b>
        (всего в библиотеке: <?= $lib->count() ?>)</p>

    <?php foreach ($found as $i => $item): ?>
      <div class="<?= $item->isBorrowed ? 'borrowed' : '' ?>">
            <?= $item->render() ?>
            <a href="?borrow=<?= $i ?>">
      <?= $item->isBorrowed ? "Вернуть" : "Выдать" ?>
            </a>
        </div>
    <?php endforeach; ?>

</body>
</html>