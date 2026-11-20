<?php

declare(strict_types = 1);

// 1. throw + try-catch dasar
function divide(int $a, int $b) : float {
    if ($b === 0) {
        throw new InvalidArgumentException("Pembagi tidak boleh bernilai nol (0).");
    }
    return $a/$b;
}

try {
    echo divide(1,1) . PHP_EOL;
    echo divide(10,0) . PHP_EOL;
    echo "Ga keprint" . PHP_EOL;
}catch(InvalidArgumentException $e) {
    echo "Error: " . $e->getMessage() . PHP_EOL;
}

// 2. Informasi dari object exception
try{
    divide(1,0);
} catch (InvalidArgumentException $e) {
    echo $e->getMessage() . PHP_EOL;
    echo $e->getCode() . PHP_EOL; // default 0
    echo basename($e->getFile()) . ":" . $e->getLine() . PHP_EOL; // lokasi error 
    echo $e->getTraceAsString() . PHP_EOL; // jejak pemanggilan, berguna untuk debugging
}

// 3. Finally: selalu jalan baik error atau tidak
function bacaFile(string $path) : string {
    $handle = null;
    try {
        if (!file_exists($path)) {
            throw new RuntimeException("File $path tidak ditemukan");
        }
        $handle  = fopen($path,"r");
        return (string) fgets($handle);
    }finally {
        if (is_resource($handle)) {
            fclose($handle);
        }
        echo "Finally jalan." . PHP_EOL;
    }
}

try {
    bacaFile(__DIR__ . "/nothing.txt");
} catch(RuntimeException $e) {
    echo $e->getMessage() . PHP_EOL;
}

// 4. Custom exception: nama class menjelaskan jenis masalahnya
class TodoException extends Exception{}
class InvalidTitleException extends TodoException{}
class NotFounTodoException extends TodoException{
    public function __construct(
        public readonly int $id,
    ) {
        parent::__construct("Todo dengan id $id tidak ditemukan");
    }
}

// 5. Penerapan di Todo
class Todo {
    public const MAKS_TITLE = 50;

    public function __construct(
        public readonly int $id,
        private string $title,
    ){
        $title = trim($title);

        if ($title === "") {
            throw new InvalidTitleException("Judul tidak boleh kosong");
        }

        if (mb_strlen($title) > self::MAKS_TITLE){
            throw new InvalidTitleException("Judul maksimal ". self::MAKS_TITLE . " karakter.");
        }

        $this->title = $title;
    }

    public function getTitle() : string {
        return $this->title;
    }
}


class TodoRepository {
    /** @var Todo[] */
    private array $todos = [];

    public function save(Todo $todo) : void {
        $this->todos[$todo->id] = $todo;  
    }

    public function search(int $id) : Todo{
        return $this->todos[$id] ?? throw new NotFounTodoException($id); 
    }
}

$repo = new TodoRepository();

try {
    $repo->save(new Todo(1,"Test 1"));
    $repo->save(new Todo(2, "          "));
} catch (InvalidTitleException $e) {
    echo "Validasi error: ".$e->getMessage() . PHP_EOL;
}

try {
    echo $repo->search(1)->getTitle() . PHP_EOL;
    echo $repo->search(12)->getTitle() . PHP_EOL;
}catch(NotFounTodoException $e){
    echo $e->getMessage() . " (id: {$e->id})". PHP_EOL;
}

// 6. Banyak catch: exception yang paling spesifik ditaruh paling atas, karena dibaca dari atas
try{
    $repo->search(99);
}catch(InvalidTitleException $e){
    echo "Validation Error: ". $e->getMessage() . PHP_EOL;
}catch(TodoException $e){ // Induk dari kedua exception
    echo "Other todo error: ". $e->getMessage() . PHP_EOL;
}catch(Exception $e){
    echo "General error: " . $e->getMessage() . PHP_EOL;
}

try {
    $repo->search(14);
}catch(InvalidTitleException | NotFounTodoException $e) {
    echo "Salah satu dari dua exception: " . $e::class . PHP_EOL;
}

// 7. Wrapping previous error agar penyebab aslinya tidak hilang
function loadJson(string $value) : array {
    try {
        return json_decode($value, true,512,JSON_THROW_ON_ERROR);
    }catch(JsonException $e) {
        throw new RuntimeException("Data todo rusak", 0,$e);
    }
}

try{
    loadJson("Rusak");
}catch(RuntimeException $e){
    echo $e->getMessage() . PHP_EOL;
    echo "Penyebab: ". $e->getPrevious()->getMessage() . PHP_EOL;
}

// 8. Throwable: Exception vs Error
try {
    divide("das",0); // salah tipe (strict_types) -> TypeError bukan Exception
}catch(Exception $e){
    echo "Tidak tertangkap disini" . PHP_EOL;
}catch(Error $e) {
    echo "Error bawaan PHP: ". $e::class . PHP_EOL; // Type error
}

// Throwable = induk dari exception dan error menangkap semuanya
try {
    intdiv(1,0);
}catch(Throwable $e) {
    echo "Throwable menangkap: ". $e::class . PHP_EOL;
}

// 9. Exception yang tidak ditangkap menghentikan program (Fatal error)
divide(1,0);