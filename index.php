<?php

class Task {
    public $id;
    public $title;
    public $done = false;
    public $priority = "normal";

    function __construct($id, $title) {
      $this->id = $id;
        $this->title = $title;
    }

    function toggle() {
        $this->done = !$this->done;
    }

    function toArray() {
        return [
            "id" => $this->id,
            "title" => $this->title,
            "done" => $this->done,
      "priority" => $this->priority
        ];
    }

    static function fromArray($a) {
        $task = new Task($a["id"], $a["title"]);
        $task->done = $a["done"];
    if (isset($a["priority"])) {
            $task->priority = $a["priority"];
        }
        return $task;
    }
}

class TaskList {
    private $tasks = [];
    private $file = "tasks.json";

    function add(Task $t) {
      $this->tasks[] = $t;
    }

    function all() {
        return $this->tasks;
    }

    function nextId() {
        $max = 0;
      foreach ($this->tasks as $t) {
            if ($t->id > $max) $max = $t->id;
        }
        return $max + 1;
    }

    function find($id) {
        foreach ($this->tasks as $t) {
            if ($t->id == $id) return $t;
        }
        return null;
    }

    function remove($id) {
        $this->tasks = array_values(array_filter(
            $this->tasks,
            fn($t) => $t->id != $id
        ));
    }

    function save() {
        $data = [];
        foreach ($this->tasks as $t) {
            $data[] = $t->toArray();
        }
        file_put_contents(
            $this->file,
            json_encode($data, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT)
        );
    }

    function load() {
        if (!file_exists($this->file)) return;
        $data = json_decode(file_get_contents($this->file), true);
        foreach ($data ?? [] as $a) {
            $this->tasks[] = Task::fromArray($a);
        }
    }

    // счётчик выполненных
    function countDone() {
      $count = 0;
        foreach ($this->tasks as $t) {
            if ($t->done) $count++;
        }
        return $count;
    }
}

$list = new TaskList();
$list->load();

// добавление задачи
if (isset($_POST["title"]) && trim($_POST["title"]) != "") {
    $t = new Task($list->nextId(), trim($_POST["title"]));
    if (isset($_POST["priority"]) && $_POST["priority"] == "important") {
        $t->priority = "important";
    }
    $list->add($t);
    $list->save();
    header("Location: index.php");
    exit;
}

// переключение статуса
if (isset($_GET["toggle"])) {
    $task = $list->find((int)$_GET["toggle"]);
    if ($task) {
        $task->toggle();
        $list->save();
    }
    header("Location: index.php");
    exit;
}

// удаление
if (isset($_GET["delete"])) {
    $list->remove((int)$_GET["delete"]);
    $list->save();
    header("Location: index.php");
    exit;
}

?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <title>Мой список задач</title>
    <style>
        body { font-family: sans-serif; max-width: 600px; margin: 30px auto; }
        .done { text-decoration: line-through; color: gray; }
        li { margin: 6px 0; }
        a { color: #047857; text-decoration: none; margin-left: 8px; }
        .important { color: red; }
    </style>
</head>
<body>
    <h1>Мой список задач</h1>

    <?php
    $total = count($list->all());
    $done = $list->countDone();
    $left = $total - $done;
    echo "<p>Всего задач: $total, выполнено: $done, осталось: $left</p>";
    ?>

    <form method="post">
        <input type="text" name="title" placeholder="Новая задача..." required>
        <select name="priority">
            <option value="normal">Обычная</option>
            <option value="important">Важная</option>
        </select>
        <button type="submit">Добавить</button>
    </form>

    <ul>
    <?php foreach ($list->all() as $t): ?>
        <li class="<?= $t->done ? 'done' : '' ?>">
            <?php if ($t->priority == "important") echo "🔥 "; ?>
            <?= htmlspecialchars($t->title) ?>
            <a href="?toggle=<?= $t->id ?>">✓</a>
            <a href="?delete=<?= $t->id ?>">✕</a>
        </li>
    <?php endforeach; ?>
    </ul>

    <?php if (count($list->all()) === 0): ?>
        <p>Пока задач нет. Добавьте первую!</p>
    <?php endif; ?>

</body>
</html>