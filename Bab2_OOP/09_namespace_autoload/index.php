<?php

declare(strict_types=1);

require __DIR__ . "/vendor/autoload.php"; // Baris ini akan memuat semua class

use App\Model\Todo; // import satu class
use App\Exception\{TodoException,TodoNotFoundException}; // Import group
use App\Repository\TodoRepository;
use App\Repository\TodoRepositoryInMemory as RepoMemory; // alias

function showAll(RepoMemory $repo) : void {
    foreach ($repo->getList() as $todo) {
        echo $todo->show() . PHP_EOL;
    }
}

$repo = new RepoMemory();
$repo->save(new Todo(1, "Belajar Autoload"));
$repo->save(new Todo(2, "Belajar Namespace"));

$repo->getDetail(1)->markDone();
showAll($repo);

try {
    $repo->getDetail(99);
} catch(TodoNotFoundException $e) {
    echo $e->getMessage() . PHP_EOL;
}

try{
    $repo->delete(991);
}catch(TodoException $e){
    echo $e->getMessage() . PHP_EOL;
}

try {
    new Todo(3, "   ");
}catch(InvalidArgumentException $e) {
    echo $e->getMessage() . PHP_EOL;
}

// Nama lengkap class 
echo Todo::class . PHP_EOL;
$repo2 = new RepoMemory();
echo $repo2::class . PHP_EOL;